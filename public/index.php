<?php

// Activo todos los errores para desarrollo (en producción esto debería estar desactivado)
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Pedido.php';

// Obtengo mensajes flash de la sesión (patrón POST-Redirect-GET)
// Esto evita que se vuelva a enviar el formulario si el usuario recarga la página
$mensaje = $_SESSION['mensaje'] ?? '';
$tipoMensaje = $_SESSION['tipoMensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipoMensaje']);

// Procesar formulario de compra cuando se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'realizar_compra') {
    try {
        $idCliente = (int)($_POST['cliente_id'] ?? 0);
        
        if ($idCliente <= 0) {
            throw new Exception("Debe seleccionar un cliente.");
        }

        // Construyo el array de productos desde el formulario
        // Solo agrego productos con cantidad > 0
        $lineasCarrito = [];
        if (isset($_POST['productos']) && is_array($_POST['productos'])) {
            foreach ($_POST['productos'] as $idProducto => $cantidadSolicitada) {
                $cantidadSolicitada = (int)$cantidadSolicitada;
                if ($cantidadSolicitada > 0) {
                    $lineasCarrito[] = [
                        'producto_id' => (int)$idProducto,
                        'cantidad' => $cantidadSolicitada
                    ];
                }
            }
        }

        if (empty($lineasCarrito)) {
            throw new Exception("Debe seleccionar al menos un producto con cantidad mayor a 0.");
        }

        $notasCliente = trim($_POST['notas'] ?? '');
        $notasCliente = !empty($notasCliente) ? $notasCliente : null;

        // Llamo a la clase Pedido que maneja toda la lógica de negocio
        $servicioVentas = new Pedido();
        $resultado = $servicioVentas->registrarVenta($idCliente, $lineasCarrito, $notasCliente);

        if ($resultado['success']) {
            $_SESSION['mensaje'] = "¡Compra realizada con éxito! Pedido #" . $resultado['data']['pedido_id'] . 
                                   " - Total: €" . number_format($resultado['data']['total'], 2);
            $_SESSION['tipoMensaje'] = 'success';
        } else {
            $_SESSION['mensaje'] = "Error en la compra: " . $resultado['error'];
            $_SESSION['tipoMensaje'] = 'danger';
        }
        
        // Redirijo a la misma página (patrón PRG: Post-Redirect-Get)
        // Esto evita el problema del "¿Reenviar formulario?" del navegador
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;

    } catch (Exception $e) {
        $_SESSION['mensaje'] = "Error: " . $e->getMessage();
        $_SESSION['tipoMensaje'] = 'danger';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Registrar nuevo cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_cliente') {
    try {
        $conexionDB = ConexionDB::obtenerInstancia();
        $pdo = $conexionDB->obtenerConexion();

        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');

        if (empty($nombre) || empty($email)) {
            throw new Exception("El nombre y el email son obligatorios.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El email no es válido.");
        }

        $stmt = $pdo->prepare(
            "INSERT INTO clientes (nombre, email, telefono, direccion) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$nombre, $email, $telefono, $direccion]);

        $clienteId = $pdo->lastInsertId();
        $_SESSION['mensaje'] = "Cliente registrado exitosamente con ID: {$clienteId}";
        $_SESSION['tipoMensaje'] = 'success';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $_SESSION['mensaje'] = "El email ya está registrado.";
        } else {
            $_SESSION['mensaje'] = "Error al registrar el cliente: " . $e->getMessage();
        }
        $_SESSION['tipoMensaje'] = 'danger';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        $_SESSION['mensaje'] = $e->getMessage();
        $_SESSION['tipoMensaje'] = 'danger';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Obtener estadísticas
$stats = [];
try {
    $conexionDB = ConexionDB::obtenerInstancia();
    $pdo = $conexionDB->obtenerConexion();

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $stats['clientes'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos");
    $stats['productos'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pedidos");
    $stats['pedidos'] = $stmt->fetch()['total'];

} catch (Exception $e) {
    $stats = ['clientes' => 0, 'productos' => 0, 'pedidos' => 0];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Happymami - Gestión de Pedidos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        body {
            background-color: #f8f9fa;
            padding: 20px 0;
        }
        .navbar {
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            padding: 1rem 0;
            margin-bottom: 30px;
        }
        .brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            text-decoration: none;
        }
        .brand span {
            color: #ff6b6b;
        }
        .stats-row {
            margin-bottom: 25px;
        }
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            text-align: center;
        }
        .stat-box h3 {
            margin: 0;
            font-size: 2rem;
            color: #333;
            font-weight: 600;
        }
        .stat-box p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 0.875rem;
        }
        .card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .card-header {
            background: white;
            border-bottom: 1px solid #e0e0e0;
            padding: 16px 20px;
            font-weight: 600;
            color: #333;
        }
        .table {
            margin-bottom: 0;
        }
        .table thead th {
            border-top: none;
            font-size: 0.875rem;
            font-weight: 600;
            color: #666;
        }
        .btn-primary {
            background-color: #007bff;
            border: none;
            padding: 10px 20px;
            font-weight: 500;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }
        .alert {
            border-radius: 6px;
            border: none;
        }
    </style>
</head>
<body>
    
    <nav class="navbar">
        <div class="container">
            <a href="#" class="brand">Happy<span>mami</span></a>
            <small class="text-muted">Sistema de Gestión</small>
        </div>
    </nav>

    <div class="container" style="max-width: 1100px;">

        <!-- Estadísticas -->
        <div class="row stats-row">
            <div class="col-md-4">
                <div class="stat-box">
                    <h3><?php echo $stats['clientes']; ?></h3>
                    <p>Clientes registrados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box">
                    <h3><?php echo $stats['productos']; ?></h3>
                    <p>Productos</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box">
                    <h3><?php echo $stats['pedidos']; ?></h3>
                    <p>Pedidos realizados</p>
                </div>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($mensaje); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                Registrar Cliente
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="registrar_cliente">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="nombre" 
                                name="nombre" 
                                required
                            >
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input 
                                type="email" 
                                class="form-control" 
                                id="email" 
                                name="email" 
                                required
                            >
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input 
                                type="tel" 
                                class="form-control" 
                                id="telefono" 
                                name="telefono"
                            >
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="direccion" 
                                name="direccion"
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Registrar Cliente</button>
                </form>
            </div>
        </div>

        <!-- Productos -->
        <div class="card">
            <div class="card-header">
                Catálogo de Productos
            </div>
            <div class="card-body p-0">
                <?php
                try {
                    $conexionDB = ConexionDB::obtenerInstancia();
                    $pdo = $conexionDB->obtenerConexion();
                    
                    $stmt = $pdo->query("SELECT * FROM productos ORDER BY id");
                    $productos = $stmt->fetchAll();
                    
                    if (count($productos) > 0) {
                        echo '<div class="table-responsive">';
                        echo '<table class="table table-hover">';
                        echo '<thead>';
                        echo '<tr>';
                        echo '<th>Código</th>';
                        echo '<th>Producto</th>';
                        echo '<th>Descripción</th>';
                        echo '<th>Precio</th>';
                        echo '<th>Stock</th>';
                        echo '<th>Estado</th>';
                        echo '</tr>';
                        echo '</thead>';
                        echo '<tbody>';
                        
                        foreach ($productos as $producto) {
                            $estadoBadge = '';
                            if ($producto['stock'] == 0) {
                                $estadoBadge = '<span class="badge bg-danger">Agotado</span>';
                            } elseif ($producto['stock'] < 10) {
                                $estadoBadge = '<span class="badge bg-warning text-dark">Bajo stock</span>';
                            } else {
                                $estadoBadge = '<span class="badge bg-success">Disponible</span>';
                            }
                            
                            echo '<tr>';
                            echo '<td>#' . $producto['id'] . '</td>';
                            echo '<td><strong>' . htmlspecialchars($producto['nombre']) . '</strong></td>';
                            echo '<td><small>' . htmlspecialchars($producto['descripcion']) . '</small></td>';
                            echo '<td>€' . number_format($producto['precio'], 2) . '</td>';
                            echo '<td>' . $producto['stock'] . ' uds.</td>';
                            echo '<td>' . $estadoBadge . '</td>';
                            echo '</tr>';
                        }
                        
                        echo '</tbody>';
                        echo '</table>';
                        echo '</div>';
                    } else {
                        echo '<div class="alert alert-info m-3">No hay productos disponibles.</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger m-3">Error: ' . $e->getMessage() . '</div>';
                }
                ?>
            </div>
        </div>

        <!-- Formulario de Compra -->
        <div class="card">
            <div class="card-header">
                Nuevo Pedido
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="realizar_compra">
                    
                    <div class="mb-3">
                        <label for="cliente_id" class="form-label">Cliente</label>
                        <select class="form-select" id="cliente_id" name="cliente_id" required>
                            <option value="">Seleccione un cliente</option>
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT id, nombre, email FROM clientes ORDER BY nombre");
                                $clientes = $stmt->fetchAll();
                                foreach ($clientes as $cliente) {
                                    echo '<option value="' . $cliente['id'] . '">';
                                    echo htmlspecialchars($cliente['nombre']) . ' - ' . htmlspecialchars($cliente['email']);
                                    echo '</option>';
                                }
                            } catch (Exception $e) {
                                echo '<option value="">Error al cargar clientes</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Productos</label>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Precio</th>
                                        <th>Disponible</th>
                                        <th style="width: 120px;">Cantidad</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT * FROM productos WHERE stock > 0 ORDER BY nombre");
                                        $productosDisponibles = $stmt->fetchAll();
                                        
                                        if (count($productosDisponibles) > 0) {
                                            foreach ($productosDisponibles as $prod) {
                                                echo '<tr>';
                                                echo '<td>' . htmlspecialchars($prod['nombre']) . '</td>';
                                                echo '<td>€' . number_format($prod['precio'], 2) . '</td>';
                                                echo '<td>' . $prod['stock'] . '</td>';
                                                echo '<td>';
                                                echo '<input type="number" class="form-control form-control-sm" name="productos[' . $prod['id'] . ']" ';
                                                echo 'min="0" max="' . $prod['stock'] . '" value="0">';
                                                echo '</td>';
                                                echo '</tr>';
                                            }
                                        } else {
                                            echo '<tr><td colspan="4" class="text-center">Sin stock disponible</td></tr>';
                                        }
                                    } catch (Exception $e) {
                                        echo '<tr><td colspan="4" class="text-center text-danger">Error</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notas" class="form-label">Observaciones (opcional)</label>
                        <textarea 
                            class="form-control" 
                            id="notas" 
                            name="notas" 
                            rows="2" 
                            placeholder="Instrucciones de envío, observaciones..."
                            maxlength="500"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Crear Pedido</button>
                </form>
            </div>
        </div>

        <!-- Registro de Cliente -->
        

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
