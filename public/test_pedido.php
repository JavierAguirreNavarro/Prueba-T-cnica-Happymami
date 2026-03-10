<?php
// Este archivo es un conjunto de tests automáticos para validar que el sistema funciona
// NO es parte de la aplicación en producción, es solo para desarrollo y demostración

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/Pedido.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Creación de Pedidos - Happymami</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 0;
        }
        .result-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        pre {
            background-color: #2d3748;
            color: #48bb78;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center mb-4">
            <h1 class="text-white">
                <i class="bi bi-cart-check-fill"></i>
                Test de Creación de Pedidos
            </h1>
            <p class="text-white">Demostrando transacciones SQL y precio histórico</p>
        </div>

        <?php
        // ============================================
        // TEST 1: PEDIDO EXITOSO
        // ============================================
        // Verifico que el flujo normal funcione: cliente válido + stock suficiente
        echo '<div class="card result-card mb-4">';
        echo '<div class="card-header bg-primary text-white">';
        echo '<h4 class="mb-0"><i class="bi bi-check-circle"></i> TEST 1: Pedido Exitoso</h4>';
        echo '</div>';
        echo '<div class="card-body">';

        try {
            $servicioVentas = new Pedido();
            $idCliente = 1;
            
            $lineasPedido = [
                ['producto_id' => 1, 'cantidad' => 2],
                ['producto_id' => 2, 'cantidad' => 3]
            ];

            echo '<p><strong>Cliente ID:</strong> ' . $idCliente . '</p>';
            echo '<p><strong>Productos:</strong> 2 Biberones + 3 Tetinas</p>';
            echo '<p><strong>Notas:</strong> Envío urgente</p>';

            $notasCliente = "Envío urgente - Cliente prefiere entrega en horario de mañana";
            $resultado = $servicioVentas->registrarVenta($idCliente, $lineasPedido, $notasCliente);

            if ($resultado['success']) {
                echo '<div class="alert alert-success">';
                echo '<h5><i class="bi bi-check-circle-fill"></i> ¡Pedido Creado Exitosamente!</h5>';
                echo '<p><strong>ID del Pedido:</strong> ' . $resultado['data']['pedido_id'] . '</p>';
                echo '<p><strong>Total:</strong> €' . number_format($resultado['data']['total'], 2) . '</p>';
                echo '<p><strong>Productos:</strong> ' . $resultado['data']['productos'] . '</p>';
                echo '<p><strong>Fecha:</strong> ' . $resultado['data']['fecha'] . '</p>';
                echo '</div>';

                $pedidoCompleto = $servicioVentas->consultarPedido($resultado['data']['pedido_id']);
                if ($pedidoCompleto) {
                    echo '<h5 class="mt-3">Detalles Completos del Pedido:</h5>';
                    echo '<pre>' . json_encode($pedidoCompleto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
                }
            } else {
                echo '<div class="alert alert-danger">';
                echo '<h5>Error al Crear el Pedido</h5>';
                echo '<p>' . $resultado['message'] . '</p>';
                echo '</div>';
            }

        } catch (Exception $e) {
            echo '<div class="alert alert-danger">';
            echo '<strong>Excepción:</strong> ' . $e->getMessage();
            echo '</div>';
        }

        echo '</div></div>';

        // ============================================
        // TEST 2: STOCK INSUFICIENTE
        // ============================================
        // Verifico que el sistema detecte cuando no hay suficiente stock
        // y que NO cree el pedido (debe hacer rollback)
        echo '<div class="card result-card mb-4">';
        echo '<div class="card-header bg-warning text-dark">';
        echo '<h4 class="mb-0"><i class="bi bi-exclamation-triangle"></i> TEST 2: Stock Insuficiente</h4>';
        echo '</div>';
        echo '<div class="card-body">';

        try {
            $servicioVentas = new Pedido();
            
            $idCliente = 1;
            
            $lineasPedido = [
                ['producto_id' => 1, 'cantidad' => 1000]
            ];

            echo '<p><strong>Intentando:</strong> Pedir 1000 Biberones (stock insuficiente)</p>';

            $resultado = $servicioVentas->registrarVenta($idCliente, $lineasPedido);

            if ($resultado['success']) {
                echo '<div class="alert alert-success">Pedido creado (no esperado)</div>';
            } else {
                echo '<div class="alert alert-danger">';
                echo '<h5><i class="bi bi-shield-check"></i> Validación Funcionando Correctamente</h5>';
                echo '<p><strong>Error esperado:</strong> ' . htmlspecialchars($resultado['error']) . '</p>';
                echo '<p class="mb-0"><small>La transacción se revirtió automáticamente (ROLLBACK)</small></p>';
                echo '</div>';
            }

        } catch (Exception $e) {
            echo '<div class="alert alert-danger">';
            echo '<strong>Excepción:</strong> ' . $e->getMessage();
            echo '</div>';
        }

        echo '</div></div>';

        // ============================================
        // TEST 3: INTENTAR PEDIDO CON CLIENTE INEXISTENTE
        // ============================================
        // Verifico que el sistema valide que el cliente existe antes de crear el pedido
        echo '<div class="card result-card mb-4">';
        echo '<div class="card-header bg-danger text-white">';
        echo '<h4 class="mb-0"><i class="bi bi-x-circle"></i> TEST 3: Cliente Inexistente</h4>';
        echo '</div>';
        echo '<div class="card-body">';

        try {
            $servicioVentas = new Pedido();
            
            $idClienteInexistente = 9999;
            
            $lineasPedido = [
                ['producto_id' => 1, 'cantidad' => 1]
            ];

            echo '<p><strong>Intentando:</strong> Crear pedido para cliente ID 9999 (inexistente)</p>';

            $resultado = $servicioVentas->registrarVenta($idClienteInexistente, $lineasPedido);

            if ($resultado['success']) {
                echo '<div class="alert alert-success">Pedido creado (no esperado)</div>';
            } else {
                echo '<div class="alert alert-danger">';
                echo '<h5><i class="bi bi-shield-check"></i> Validación Funcionando Correctamente</h5>';
                echo '<p><strong>Error esperado:</strong> ' . htmlspecialchars($resultado['error']) . '</p>';
                echo '<p class="mb-0"><small>La transacción se revirtió automáticamente (ROLLBACK)</small></p>';
                echo '</div>';
            }

        } catch (Exception $e) {
            echo '<div class="alert alert-danger">';
            echo '<strong>Excepción:</strong> ' . $e->getMessage();
            echo '</div>';
        }

        echo '</div></div>';

        // ============================================
        // VERIFICAR PRECIO HISTÓRICO
        // ============================================
        // Este test demuestra que el precio guardado en pedido_detalles
        // es el precio al momento de la compra, NO el precio actual del catálogo
        echo '</div>';
        echo '<div class="card-body">';

        try {
            $conexionDB = ConexionDB::obtenerInstancia();
            $pdo = $conexionDB->obtenerConexion();

            echo '<p>Esta consulta muestra cómo el <strong>precio_unitario</strong> en pedido_detalles preserva el precio histórico:</p>';

            // Esta query compara el precio ACTUAL del producto vs el precio que se pagó en el pedido
            // Si cambiamos el precio en la tabla productos, los pedidos viejos mantienen su precio original
            $stmt = $pdo->query("
                SELECT 
                    pd.id,
                    pd.pedido_id,
                    pr.nombre AS producto,
                    pd.cantidad,
                    pr.precio AS precio_actual_catalogo,
                    pd.precio_unitario AS precio_en_momento_compra,
                    pd.subtotal,
                    p.fecha_pedido
                FROM pedido_detalles pd
                INNER JOIN productos pr ON pd.producto_id = pr.id
                INNER JOIN pedidos p ON pd.pedido_id = p.id
                ORDER BY pd.id DESC
                LIMIT 5
            ");

            $registros = $stmt->fetchAll();

            if (count($registros) > 0) {
                echo '<div class="table-responsive">';
                echo '<table class="table table-striped">';
                echo '<thead>';
                echo '<tr>';
                echo '<th>Pedido ID</th>';
                echo '<th>Producto</th>';
                echo '<th>Cantidad</th>';
                echo '<th>Precio Catálogo Actual</th>';
                echo '<th>Precio en Compra (Histórico)</th>';
                echo '<th>Subtotal</th>';
                echo '<th>Fecha</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';

                foreach ($registros as $reg) {
                    echo '<tr>';
                    echo '<td>' . $reg['pedido_id'] . '</td>';
                    echo '<td>' . htmlspecialchars($reg['producto']) . '</td>';
                    echo '<td>' . $reg['cantidad'] . '</td>';
                    echo '<td>€' . number_format($reg['precio_actual_catalogo'], 2) . '</td>';
                    echo '<td><strong>€' . number_format($reg['precio_en_momento_compra'], 2) . '</strong></td>';
                    echo '<td>€' . number_format($reg['subtotal'], 2) . '</td>';
                    echo '<td>' . date('d/m/Y H:i', strtotime($reg['fecha_pedido'])) . '</td>';
                    echo '</tr>';
                }

                echo '</tbody>';
                echo '</table>';
                echo '</div>';

                echo '<div class="alert alert-info mt-3">';
                echo '<i class="bi bi-lightbulb-fill"></i> ';
                echo '<strong>Explicación:</strong> Aunque el precio actual del producto en el catálogo cambie, ';
                echo 'los pedidos anteriores mantienen el precio histórico que se pagó en ese momento.';
                echo '</div>';
            } else {
                echo '<div class="alert alert-warning">No hay pedidos en la base de datos todavía.</div>';
            }

        } catch (Exception $e) {
            echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }

        echo '</div></div>';
        ?>

        <!-- Botón de regreso -->
        <div class="text-center">
            <a href="index.php" class="btn btn-light btn-lg">
                <i class="bi bi-arrow-left"></i> Volver al Inicio
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
   - Tests: `http://localhost/Prueba%20Tecnica%20Trainee%20Happymami/public/test_pedido.php`