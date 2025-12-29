<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: ../login.php");
    exit();
}

require_once('../modelo/conexion.php');

$email = $_SESSION['user_email'];
$query_usuario = "SELECT documento_identidad FROM usuarios WHERE correo = ?";
$stmt = $bd->prepare($query_usuario);
$stmt->execute([$email]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header("Location: ../login.php");
    exit();
}

$documento_identidad = $usuario['documento_identidad'];

// Obtener todas las facturas del cliente
$query_facturas = "SELECT f.*, s.descripcion as servicio_descripcion, s.fecha as fecha_solicitud 
                   FROM factura f 
                   INNER JOIN solicitud s ON f.id_solicitud = s.id_solicitud 
                   WHERE s.documento_identidad = ? 
                   ORDER BY f.fecha_emision DESC";
$stmt = $bd->prepare($query_facturas);
$stmt->execute([$documento_identidad]);
$facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Comprobantes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .content-header {
            margin-bottom: 30px;
        }
        .facturas-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .factura-card {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .factura-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .factura-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        .detail-group {
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            color: #666;
            margin-bottom: 5px;
        }
        .detail-value {
            color: #333;
        }
        .no-facturas {
            text-align: center;
            padding: 40px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-descargar {
            background-color: #4CAF50;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-descargar:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <div class="content-header">
        <h2><i class="fas fa-file-invoice"></i> Mis Comprobantes</h2>
        <p>Historial de servicios solicitados</p>
    </div>

    <div class="facturas-container">
        <?php if (count($facturas) > 0): ?>
            <?php foreach ($facturas as $factura): ?>
                <div class="factura-card">
                    <div class="factura-header">
                        <h3>Comprobante #<?php echo $factura['numero_factura']; ?></h3>
                        <a href="../facturas/<?php echo $factura['archivo_pdf']; ?>" 
                           class="btn-descargar" 
                           target="_blank">
                            <i class="fas fa-download"></i> Descargar PDF
                        </a>
                    </div>
                    <div class="factura-details">
                        <div class="detail-group">
                            <div class="detail-label">Servicio</div>
                            <div class="detail-value"><?php echo htmlspecialchars($factura['servicio_descripcion']); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Fecha de Emisión</div>
                            <div class="detail-value"><?php echo date('d/m/Y', strtotime($factura['fecha_emision'])); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Fecha del Servicio</div>
                            <div class="detail-value"><?php echo date('d/m/Y', strtotime($factura['fecha_solicitud'])); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Monto Total</div>
                            <div class="detail-value">$<?php echo number_format($factura['monto_total'], 2); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-facturas">
                <i class="fas fa-receipt" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <p>No tienes facturas emitidas todavía.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>