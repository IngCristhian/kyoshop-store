<?php
/**
 * MODELO PRODUCTO - KYOSHOP STORE
 *
 * ⚠️ READ-ONLY: Este modelo SOLO lee de la tabla productos
 * La tabla es compartida con el sistema admin (inventory)
 * NO se pueden modificar productos, stock o precios desde aquí
 */

class Producto {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Construir condiciones WHERE adicionales basadas en filtros
     *
     * @param array $filtros Array con filtros (tipo, en_stock)
     * @return array [condiciones SQL, parámetros]
     */
    private function construirFiltros($filtros = []) {
        $condiciones = [];
        $params = [];

        if (!empty($filtros['tipo'])) {
            $condiciones[] = "tipo = ?";
            $params[] = $filtros['tipo'];
        }

        if (!empty($filtros['en_stock'])) {
            $condiciones[] = "stock > 0";
        }

        return [$condiciones, $params];
    }

    /**
     * Obtener todos los productos activos (paginados)
     *
     * @param int $page Número de página
     * @param int $perPage Productos por página
     * @param array $filtros Filtros adicionales (tipo, en_stock)
     * @return array Lista de productos
     */
    public function obtenerTodos($page = 1, $perPage = ITEMS_PER_PAGE, $filtros = []) {
        $offset = ($page - 1) * $perPage;
        list($condiciones, $params) = $this->construirFiltros($filtros);

        $whereExtra = !empty($condiciones) ? ' AND ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT
                    id,
                    codigo_producto,
                    nombre,
                    descripcion,
                    precio,
                    stock,
                    imagen,
                    imagen_modelo,
                    categoria,
                    tipo,
                    talla,
                    color,
                    ubicacion,
                    activo,
                    fecha_creacion
                FROM productos
                WHERE activo = 1{$whereExtra}
                ORDER BY fecha_creacion DESC
                LIMIT ? OFFSET ?";

        try {
            $params[] = $perPage;
            $params[] = $offset;
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerTodos(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener un producto por ID
     *
     * @param int $id ID del producto
     * @return array|false Producto o false si no existe
     */
    public function obtenerPorId($id) {
        $sql = "SELECT
                    id,
                    codigo_producto,
                    nombre,
                    descripcion,
                    precio,
                    stock,
                    imagen,
                    imagen_modelo,
                    categoria,
                    tipo,
                    talla,
                    color,
                    ubicacion,
                    activo,
                    fecha_creacion
                FROM productos
                WHERE id = :id AND activo = 1";

        try {
            return $this->db->fetch($sql, ['id' => $id]);
        } catch (PDOException $e) {
            error_log("Error en obtenerPorId(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Buscar productos por nombre o descripción
     *
     * @param string $termino Término de búsqueda
     * @param int $page Número de página
     * @param int $perPage Productos por página
     * @param array $filtros Filtros adicionales (tipo, en_stock)
     * @return array Lista de productos
     */
    public function buscar($termino, $page = 1, $perPage = ITEMS_PER_PAGE, $filtros = []) {
        $offset = ($page - 1) * $perPage;
        $terminoBusqueda = "%{$termino}%";
        list($condiciones, $params) = $this->construirFiltros($filtros);

        $whereExtra = !empty($condiciones) ? ' AND ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT
                    id,
                    codigo_producto,
                    nombre,
                    descripcion,
                    precio,
                    stock,
                    imagen,
                    imagen_modelo,
                    categoria,
                    tipo,
                    talla,
                    color,
                    ubicacion,
                    activo,
                    fecha_creacion
                FROM productos
                WHERE activo = 1
                  AND (nombre LIKE ? OR descripcion LIKE ?){$whereExtra}
                ORDER BY fecha_creacion DESC
                LIMIT ? OFFSET ?";

        try {
            $allParams = array_merge([$terminoBusqueda, $terminoBusqueda], $params, [$perPage, $offset]);
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($allParams);

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en buscar(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener productos por categoría
     *
     * @param int $categoriaId ID de la categoría
     * @param int $page Número de página
     * @param int $perPage Productos por página
     * @param array $filtros Filtros adicionales (tipo, en_stock)
     * @return array Lista de productos
     */
    public function obtenerPorCategoria($categoriaId, $page = 1, $perPage = ITEMS_PER_PAGE, $filtros = []) {
        $offset = ($page - 1) * $perPage;
        list($condiciones, $params) = $this->construirFiltros($filtros);

        $whereExtra = !empty($condiciones) ? ' AND ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT
                    id,
                    codigo_producto,
                    nombre,
                    descripcion,
                    precio,
                    stock,
                    imagen,
                    imagen_modelo,
                    categoria,
                    tipo,
                    talla,
                    color,
                    ubicacion,
                    activo,
                    fecha_creacion
                FROM productos
                WHERE activo = 1
                  AND categoria = ?{$whereExtra}
                ORDER BY fecha_creacion DESC
                LIMIT ? OFFSET ?";

        try {
            $allParams = array_merge([$categoriaId], $params, [$perPage, $offset]);
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($allParams);

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerPorCategoria(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Contar total de productos activos
     *
     * @param array $filtros Filtros adicionales (tipo, en_stock)
     * @return int Total de productos
     */
    public function contarTotal($filtros = []) {
        list($condiciones, $params) = $this->construirFiltros($filtros);
        $whereExtra = !empty($condiciones) ? ' AND ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT COUNT(*) as total FROM productos WHERE activo = 1{$whereExtra}";

        try {
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            return (int)$result['total'];
        } catch (PDOException $e) {
            error_log("Error en contarTotal(): " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Contar total de productos en búsqueda
     *
     * @param string $termino Término de búsqueda
     * @param array $filtros Filtros adicionales (tipo, en_stock)
     * @return int Total de productos encontrados
     */
    public function contarTotalBusqueda($termino, $filtros = []) {
        $terminoBusqueda = "%{$termino}%";
        list($condiciones, $params) = $this->construirFiltros($filtros);
        $whereExtra = !empty($condiciones) ? ' AND ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT COUNT(*) as total
                FROM productos
                WHERE activo = 1
                  AND (nombre LIKE ? OR descripcion LIKE ?){$whereExtra}";

        try {
            $allParams = array_merge([$terminoBusqueda, $terminoBusqueda], $params);
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($allParams);
            $result = $stmt->fetch();
            return (int)$result['total'];
        } catch (PDOException $e) {
            error_log("Error en contarTotalBusqueda(): " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Contar total de productos por categoría
     *
     * @param int $categoriaId ID de la categoría
     * @param array $filtros Filtros adicionales (tipo, en_stock)
     * @return int Total de productos en la categoría
     */
    public function contarTotalCategoria($categoriaId, $filtros = []) {
        list($condiciones, $params) = $this->construirFiltros($filtros);
        $whereExtra = !empty($condiciones) ? ' AND ' . implode(' AND ', $condiciones) : '';

        $sql = "SELECT COUNT(*) as total
                FROM productos
                WHERE activo = 1 AND categoria = ?{$whereExtra}";

        try {
            $allParams = array_merge([$categoriaId], $params);
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute($allParams);
            $result = $stmt->fetch();
            return (int)$result['total'];
        } catch (PDOException $e) {
            error_log("Error en contarTotalCategoria(): " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Verificar si un producto tiene stock disponible
     *
     * @param int $id ID del producto
     * @param int $cantidad Cantidad solicitada
     * @return bool True si hay stock suficiente
     */
    public function tieneStock($id, $cantidad = 1) {
        $sql = "SELECT stock FROM productos WHERE id = :id AND activo = 1";

        try {
            $producto = $this->db->fetch($sql, ['id' => $id]);

            if (!$producto) {
                return false;
            }

            return (int)$producto['stock'] >= $cantidad;
        } catch (PDOException $e) {
            error_log("Error en tieneStock(): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener productos relacionados (misma categoría)
     *
     * @param int $productoId ID del producto actual
     * @param int $categoriaId ID de la categoría
     * @param int $limit Cantidad de productos a obtener
     * @return array Lista de productos relacionados
     */
    public function obtenerRelacionados($productoId, $categoria, $limit = 4) {
        $sql = "SELECT
                    id,
                    codigo_producto,
                    nombre,
                    descripcion,
                    precio,
                    stock,
                    imagen,
                    imagen_modelo,
                    categoria,
                    tipo,
                    talla,
                    color
                FROM productos
                WHERE activo = 1
                  AND categoria = :categoria
                  AND id != :producto_id
                ORDER BY RAND()
                LIMIT :limit";

        try {
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
            $stmt->bindValue(':producto_id', $productoId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerRelacionados(): " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener URL de la imagen del producto
     *
     * @param string|null $imagen Nombre de la imagen
     * @return string URL de la imagen o placeholder
     */
    public function obtenerUrlImagen($imagen) {
        if (empty($imagen)) {
            return APP_URL . '/assets/img/producto-placeholder.jpg';
        }

        // Las imágenes están en el servidor del inventario (compartido)
        // IMAGES_URL apunta a https://inventory.kyoshop.co/uploads (prod)
        // o https://dev.inventory.kyoshop.co/uploads (dev)
        $rutaImagen = IMAGES_URL . '/' . $imagen;

        return $rutaImagen;
    }
}
?>
