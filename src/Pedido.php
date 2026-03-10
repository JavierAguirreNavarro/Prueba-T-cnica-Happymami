<?php

require_once __DIR__ . '/../config/db.php';

/**
 * Clase principal para gestionar pedidos de clientes
 * Maneja toda la lógica de negocio: validaciones, transacciones, stock y precios históricos
 */
class Pedido
{
    private PDO $conexion;

    public function __construct()
    {
        // Obtengo la conexión del Singleton
        $this->conexion = ConexionDB::obtenerInstancia()->obtenerConexion();
    }

    /**
     * Método principal para crear un pedido completo
     * Uso transacciones para asegurar que TODO se ejecute o NADA (atomicidad)
     * Si falla cualquier paso, se hace rollback automático
     */
    public function registrarVenta(int $idCliente, array $lineasPedido, ?string $notas = null): array
    {
        try {
            // Inicio transacción: a partir de aquí nada se guarda hasta el commit
            $this->conexion->beginTransaction();

            // Validación 1: Verifico que el cliente exista
            if (!$this->clienteExiste($idCliente)) {
                throw new Exception("Cliente ID {$idCliente} no existe");
            }

            // Validación 2: Verifico stock y capturo precios actuales (precio histórico)
            $lineasValidadas = $this->validarLineasYCapturarPrecios($lineasPedido);
            $importeTotal = $this->calcularImporteTotal($lineasValidadas);
            
            // Ahora sí guardo todo en la base de datos
            $idPedido = $this->registrarPedido($idCliente, $importeTotal, $notas);
            $this->guardarLineasPedido($idPedido, $lineasValidadas);
            $this->descontarExistencias($lineasValidadas);

            // Si llegamos aquí sin errores, confirmamos todos los cambios
            $this->conexion->commit();

            // Devuelvo respuesta estandarizada con toda la info del pedido creado
            return [
                'success' => true,
                'message' => 'Pedido creado exitosamente',
                'data' => [
                    'pedido_id' => $idPedido,
                    'cliente_id' => $idCliente,
                    'total' => $importeTotal,
                    'productos' => count($lineasValidadas),
                    'fecha' => date('Y-m-d H:i:s')
                ]
            ];

        } catch (Exception $e) {
            // Si algo falló, deshago TODOS los cambios (rollback)
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            return [
                'success' => false,
                'message' => 'Error al crear el pedido',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Verifico que el cliente exista antes de crear el pedido
     * Esto evita foreign key errors más adelante
     */
    private function clienteExiste(int $idCliente): bool
    {
        $consulta = $this->conexion->prepare("SELECT id FROM clientes WHERE id = ?");
        $consulta->execute([$idCliente]);
        return $consulta->fetch() !== false;
    }

    /**
     * Este método es el corazón de la validación del pedido
     * Valido stock Y capturo el precio actual (precio histórico)
     * 
     * ¿Por qué FOR UPDATE? Si dos personas compran el mismo producto al mismo tiempo,
     * FOR UPDATE bloquea la fila hasta que termine esta transacción, evitando ventas duplicadas
     */
    private function validarLineasYCapturarPrecios(array $lineasPedido): array
    {
        if (empty($lineasPedido)) {
            throw new Exception("El pedido debe contener al menos un producto");
        }

        $lineasValidadas = [];

        foreach ($lineasPedido as $lineaPedido) {
            // Verifico que la línea tenga los campos obligatorios
            if (!isset($lineaPedido['producto_id'], $lineaPedido['cantidad'])) {
                throw new Exception("Línea de pedido inválida: requiere producto_id y cantidad");
            }

            $idProducto = (int)$lineaPedido['producto_id'];
            $cantidadSolicitada = (int)$lineaPedido['cantidad'];

            if ($cantidadSolicitada <= 0) {
                throw new Exception("La cantidad debe ser mayor a 0");
            }

            // FOR UPDATE es CRÍTICO: bloquea la fila para evitar race conditions
            // Si otro usuario está comprando lo mismo, tendrá que esperar a que yo termine
            $consulta = $this->conexion->prepare(
                "SELECT id, nombre, precio, stock FROM productos WHERE id = ? FOR UPDATE"
            );
            $consulta->execute([$idProducto]);
            $producto = $consulta->fetch();

            if (!$producto) {
                throw new Exception("Producto ID {$idProducto} no existe");
            }

            // Verifico si hay suficiente stock ANTES de crear el pedido
            $stockDisponible = (int)$producto['stock'];
            if ($stockDisponible < $cantidadSolicitada) {
                throw new Exception(
                    "Stock insuficiente para '{$producto['nombre']}'. " .
                    "Disponible: {$stockDisponible}, Solicitado: {$cantidadSolicitada}"
                );
            }

            // PRECIO HISTÓRICO: Capturo el precio AHORA y lo guardo en pedido_detalles
            // Así, aunque mañana el producto suba a 50€, este pedido quedará con el precio de hoy
            // Esto es fundamental para auditorías y legislación comercial
            $precioActual = (float)$producto['precio'];
            $subtotal = $precioActual * $cantidadSolicitada;

            $lineasValidadas[] = [
                'producto_id' => $idProducto,
                'cantidad' => $cantidadSolicitada,
                'precio_unitario' => $precioActual,  // Este es el precio histórico
                'subtotal' => $subtotal,
                'nombre' => $producto['nombre']
            ];
        }

        return $lineasValidadas;
    }

    /**
     * Sumo todos los subtotales para obtener el total del pedido
     * Uso array_reduce con arrow function (sintaxis moderna de PHP 7.4+)
     */
    private function calcularImporteTotal(array $lineasValidadas): float
    {
        $total = array_reduce(
            $lineasValidadas, 
            fn($acumulado, $linea) => $acumulado + $linea['subtotal'], 
            0
        );
        return round($total, 2);  // Redondeo a 2 decimales por si acaso
    }

    private function registrarPedido(int $idCliente, float $importeTotal, ?string $notas): int
    {
        $consulta = $this->conexion->prepare(
            "INSERT INTO pedidos (cliente_id, total, estado, notas) 
            VALUES (?, ?, 'pendiente', ?)"
        );
        $consulta->execute([$idCliente, $importeTotal, $notas]);
        return (int)$this->conexion->lastInsertId();
    }

    private function guardarLineasPedido(int $idPedido, array $lineasValidadas): void
    {
        $consulta = $this->conexion->prepare(
            "INSERT INTO pedido_detalles 
            (pedido_id, producto_id, cantidad, precio_unitario, subtotal) 
            VALUES (?, ?, ?, ?, ?)"
        );

        foreach ($lineasValidadas as $linea) {
            $consulta->execute([
                $idPedido,
                $linea['producto_id'],
                $linea['cantidad'],
                $linea['precio_unitario'],
                $linea['subtotal']
            ]);
        }
    }

    /**
     * Descuento el stock de los productos vendidos
     * Esto se ejecuta AL FINAL, después de validar todo
     * Si algo falla después, el rollback revertirá estos cambios también
     */
    private function descontarExistencias(array $lineasValidadas): void
    {
        $consulta = $this->conexion->prepare(
            "UPDATE productos SET stock = stock - ? WHERE id = ?"
        );

        foreach ($lineasValidadas as $linea) {
            $consulta->execute([$linea['cantidad'], $linea['producto_id']]);
        }
    }

    /**
     * Consulto un pedido completo con todos sus detalles
     * Hago dos queries: una para el pedido y otra para las líneas
     * Podría hacerse con un solo JOIN pero así es más legible
     */
    public function consultarPedido(int $idPedido): ?array
    {
        // Primera query: obtengo info del pedido + datos del cliente
        $consulta = $this->conexion->prepare(
            "SELECT p.*, c.nombre as cliente_nombre, c.email as cliente_email 
            FROM pedidos p 
            INNER JOIN clientes c ON p.cliente_id = c.id 
            WHERE p.id = ?"
        );
        $consulta->execute([$idPedido]);
        $pedido = $consulta->fetch();

        if (!$pedido) return null;

        // Segunda query: obtengo las líneas del pedido con nombres de productos
        $consulta = $this->conexion->prepare(
            "SELECT pd.*, pr.nombre as producto_nombre 
            FROM pedido_detalles pd 
            INNER JOIN productos pr ON pd.producto_id = pr.id 
            WHERE pd.pedido_id = ?"
        );
        $consulta->execute([$idPedido]);
        $pedido['detalles'] = $consulta->fetchAll();

        return $pedido;
    }
}
