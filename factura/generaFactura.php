<?php
session_start();
require_once('../modelo/conexion.php');

define('FPDF_FONTPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'fpdf' . DIRECTORY_SEPARATOR . 'font' . DIRECTORY_SEPARATOR);
require_once('../fpdf/fpdf.php');

if (!isset($_SESSION['user_email'])) {
    die('Acceso no autorizado');
}

if (!isset($_GET['id_factura'])) {
    die('ID de factura no proporcionado');
}

$id_factura = $_GET['id_factura'];

try {
    $query = "SELECT f.*, u.nombres, u.apellidos, u.documento_identidad, u.direccion_completa, s.nombre_servicio, sol.direccion_obra 
              FROM factura f 
              INNER JOIN usuario u ON f.documento_identidad = u.documento_identidad 
              INNER JOIN servicios s ON f.id_servicio = s.id_servicio 
              INNER JOIN solicitud sol ON f.id_solicitud = sol.id_solicitud 
              WHERE f.id_factura = ?";
    $stmt = $bd->prepare($query);
    $stmt->execute([$id_factura]);
    $factura = $stmt->fetch(PDO::FETCH_ASSOC);

    $materiales = [];
    if (!empty($factura['materiales'])) {
        
        $materiales_data = json_decode($factura['materiales'], true);
        
        
        if (is_array($materiales_data) && isset($materiales_data[0]) && is_array($materiales_data[0])) {
            foreach ($materiales_data as $material_data) {
                if (isset($material_data['nombre']) && isset($material_data['cantidad']) && isset($material_data['precio_unitario'])) {
                    $materiales[] = [
                        'nombre_material' => trim($material_data['nombre']),
                        'cantidad' => floatval($material_data['cantidad']),
                        'precio_unitario' => floatval($material_data['precio_unitario'])
                    ];
                }
            }
        } 
        
        else {
            
            $nombres_materiales = is_array($materiales_data) ? $materiales_data : explode(',', $factura['materiales']);
            
            $cantidades = [];
            if (!empty($factura['cantidad'])) {
                $cantidades_decoded = json_decode($factura['cantidad'], true);
                if (is_array($cantidades_decoded)) {
                    $cantidades = $cantidades_decoded;
                } elseif (is_numeric($factura['cantidad'])) {
                    
                    $cantidades = array_fill(0, count($nombres_materiales), floatval($factura['cantidad']));
                } else {
                    
                    $cantidades = array_map('trim', explode(',', $factura['cantidad']));
                }
            }
            
            $precios = [];
            if (!empty($factura['precio_unitario'])) {
                $precios_decoded = json_decode($factura['precio_unitario'], true);
                if (is_array($precios_decoded)) {
                    $precios = $precios_decoded;
                } elseif (is_numeric($factura['precio_unitario'])) {
                    
                    $precios = array_fill(0, count($nombres_materiales), floatval($factura['precio_unitario']));
                } else {
                    
                    $precios = array_map('trim', explode(',', $factura['precio_unitario']));
                }
            }
            
            if (is_array($nombres_materiales)) {
                foreach ($nombres_materiales as $i => $nombre) {
                    $nombre_limpio = trim($nombre);
                    
                    if (!empty($nombre_limpio)) {
                        
                        $cantidad_material = 0;
                        if (isset($cantidades[$i])) {
                            $cantidad_material = is_numeric($cantidades[$i]) ? floatval($cantidades[$i]) : 0;
                        } elseif (count($cantidades) == 1 && isset($cantidades[0])) {
                            
                            $cantidad_material = is_numeric($cantidades[0]) ? floatval($cantidades[0]) : 0;
                        }
                        
                        $precio_material = 0;
                        if (isset($precios[$i])) {
                            $precio_material = is_numeric($precios[$i]) ? floatval($precios[$i]) : 0;
                        } elseif (count($precios) == 1 && isset($precios[0])) {
                            
                            $precio_material = is_numeric($precios[0]) ? floatval($precios[0]) : 0;
                        }
                        
                        $materiales[] = [
                            'nombre_material' => $nombre_limpio,
                            'cantidad' => $cantidad_material,
                            'precio_unitario' => $precio_material
                        ];
                    }
                }
            }
        }
    }

    if (!$factura) {
        die('Factura no encontrada');
    }

    // Función para descargar la imagen de fondo desde internet
    function descargarImagenFondo($url) {
        $temp_file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fondo_factura_' . uniqid() . '.jpg';
        
        // Intentar descargar la imagen
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept: image/jpeg,image/png,image/*,*/*'
                ],
                'timeout' => 10,
                'follow_location' => true
            ]
        ]);
        
        $image_data = @file_get_contents($url, false, $context);
        
        if ($image_data !== false) {
            file_put_contents($temp_file, $image_data);
            return $temp_file;
        }
        
        return null;
    }

    class PDF extends FPDF {
        private $logo_path;
        private $fondo_path;
        private $temp_fondo_path;
        
        function __construct($orientation = 'P', $unit = 'mm', $size = 'A4') {
            parent::__construct($orientation, $unit, $size);
            
            $this->logo_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'EAC-logo.jpg';
            
            $url_imagen = 'https://i.imgur.com/MugedkY.jpeg';
            $this->temp_fondo_path = descargarImagenFondo($url_imagen);
            
            if ($this->temp_fondo_path && file_exists($this->temp_fondo_path)) {
                $this->fondo_path = $this->temp_fondo_path;
            } else {
                $this->fondo_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'fondo_factura.jpg';
            }
        }
        
        function __destruct() {
            
            if ($this->temp_fondo_path && file_exists($this->temp_fondo_path)) {
                @unlink($this->temp_fondo_path);
            }
        }
        
        function Header() {
            
            if (file_exists($this->fondo_path)) {
                $pageWidth = $this->GetPageWidth();
                $pageHeight = $this->GetPageHeight();
                
                list($imgWidth, $imgHeight) = getimagesize($this->fondo_path);
                
                $scaleX = $pageWidth / $imgWidth;
                $scaleY = $pageHeight / $imgHeight;
                $scale = min($scaleX, $scaleY); 
                
                $newWidth = $imgWidth * $scale;
                $newHeight = $imgHeight * $scale;
                
                $xPos = ($pageWidth - $newWidth) / 2;
                $yPos = ($pageHeight - $newHeight) / 2;
                
                $x = $this->GetX();
                $y = $this->GetY();
                
                $this->Image($this->fondo_path, $xPos, $yPos, $newWidth, $newHeight);
                
                $this->SetXY($x, $y);
            }
            
            $this->SetFont('Courier','B',20);
            $this->Cell(0, 10, 'EAC Construcciones', 0, 1, 'C');
            $this->SetFont('Courier','B',15);
            $this->Cell(0, 10, 'ORDEN DE COMPRA', 0, 1, 'C');
            $this->Ln(10);
        }

        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Courier','',8);
            $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
        }
    }

    $pdf = new PDF('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(true, 25);
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetFont('Courier','',12);

    function convertirCaracteres($texto) {
        $caracteres = array(
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'ñ' => 'n', 'Ñ' => 'N', 'ü' => 'u', 'Ü' => 'U',
            'è' => 'e', 'È' => 'E', 'ì' => 'i', 'Ì' => 'I',
            'ò' => 'o', 'Ò' => 'O', 'ù' => 'u', 'Ù' => 'U'
        );
        return strtr($texto, $caracteres);
    }

    $pdf->SetFont('Courier','',10);
    $pdf->Cell(0, 5, 'RIF: V18613767-8.', 0, 1);
    $pdf->Cell(0, 5, 'Direccion: Urb. El Trigal, Calle Libra entre Av.87 y C.86 - Valencia - Carabobo, Venezuela.', 0, 1);
    $pdf->Cell(0, 5, 'Telefono: +58 414 - 498 7063 | +58 422 - 450 8737 | +58 414 - 496 2349', 0, 1);
    $pdf->Cell(0, 5, 'Correo: espaciosarquitectonicos.cc@gmail.com', 0, 1);
    $pdf->Cell(0, 5, '        mercadeoroblegrande@gmail.com', 0, 1);
    $pdf->Cell(0, 5, '        jessmckrojas48@yahoo.com', 0, 1);
    $pdf->Ln(10);

    $pdf->SetFont('Courier','B',12);
    $pdf->Cell(0, 10, 'Datos del Cliente:', 0, 1);
    $pdf->SetFont('Courier','',10);
    $pdf->Cell(0, 5, 'Nombre: ' . convertirCaracteres($factura['nombres']) . ' ' . convertirCaracteres($factura['apellidos']), 0, 1);
    $pdf->Cell(0, 5, 'Documento: ' . $factura['documento_identidad'], 0, 1);
    $pdf->Cell(0, 5, 'Direccion: ' . convertirCaracteres($factura['direccion_obra']), 0, 1);
    $pdf->Ln(10);

    $pdf->SetFont('Courier','B',12);
    $pdf->Cell(0, 10, 'Detalles de la Factura:', 0, 1);
    $pdf->SetFont('Courier','',10);
    $pdf->Cell(0, 5, 'Numero de Factura: ' . $factura['id_factura'], 0, 1);
    $pdf->Cell(0, 5, 'Fecha: ' . date('d/m/Y', strtotime($factura['fecha'])), 0, 1);
    $pdf->Cell(0, 5, 'Servicio: ' . convertirCaracteres($factura['nombre_servicio']), 0, 1);
    $pdf->Cell(0, 5, 'Metodo de Pago: ' . convertirCaracteres($factura['medio_de_pago']), 0, 1);
    $pdf->Ln(10);

    $pdf->SetFont('Courier','B',10);
    $pdf->Cell(90, 7, 'Materiales', 1);
    $pdf->Cell(30, 7, 'Cantidad', 1);
    $pdf->Cell(35, 7, 'Precio Unit.', 1);
    $pdf->Cell(35, 7, 'Total', 1);
    $pdf->Ln();

    $pdf->SetFont('Courier','',10);
    $subtotal_materiales = 0;
    
    foreach ($materiales as $material) {
        $total_material = $material['cantidad'] * $material['precio_unitario'];
        $subtotal_materiales += $total_material;
        
        $pdf->Cell(90, 7, convertirCaracteres($material['nombre_material']), 1);
        $pdf->Cell(30, 7, $material['cantidad'], 1, 0, 'C');
        $pdf->Cell(35, 7, '$ ' . number_format($material['precio_unitario'], 2), 1, 0, 'R');
        $pdf->Cell(35, 7, '$ ' . number_format($total_material, 2), 1, 1, 'R');
    }

    $pdf->Cell(90, 7, 'Mano de Obra', 1);
    $pdf->Cell(30, 7, '1', 1, 0, 'C');
    $pdf->Cell(35, 7, '$ ' . number_format($factura['mano_de_obra'], 2), 1, 0, 'R');
    $pdf->Cell(35, 7, '$ ' . number_format($factura['mano_de_obra'], 2), 1, 1, 'R');

    $subtotal = $subtotal_materiales + $factura['mano_de_obra'];
    $iva = $subtotal * 0.16;
    $total = $subtotal + $iva;
    
    $pdf->Ln();
    $pdf->SetFont('Courier','B',10);
    $pdf->Cell(155, 7, 'Subtotal:', 0, 0, 'R');
    $pdf->Cell(35, 7, '$ ' . number_format($subtotal, 2), 1, 1, 'R');
    $pdf->Cell(155, 7, 'IVA (16%):', 0, 0, 'R');
    $pdf->Cell(35, 7, '$ ' . number_format($iva, 2), 1, 1, 'R');
    $pdf->Cell(155, 7, 'Total:', 0, 0, 'R');
    $pdf->Cell(35, 7, '$ ' . number_format($total, 2), 1, 1, 'R');
    
    // Sección de Aceptación del Cliente
    $pdf->Ln(15);
    $pdf->SetFont('Courier','B',12);
    $pdf->Cell(0, 10, 'ACEPTACION DEL CLIENTE:', 0, 1);
    $pdf->Ln(20);
    
    // Línea para Nombre - Cargo (izquierda) y Firma (derecha) - ambas a la misma altura
    $ancho_linea = 80;
    $espacio_entre = 20;
    $x_inicio = $pdf->GetX();
    $y_linea = $pdf->GetY(); // Posición Y para ambas líneas (misma altura)
    
    // Dibujar primera línea (Nombre - Cargo)
    $pdf->Line($x_inicio, $y_linea, $x_inicio + $ancho_linea, $y_linea);
    // Texto debajo de la primera línea
    $pdf->SetFont('Courier','B',10);
    $pdf->SetXY($x_inicio, $y_linea + 2);
    $pdf->Cell($ancho_linea, 5, 'Nombre - Cargo', 0, 0, 'C');
    
    // Dibujar segunda línea (Firma) - emparejada a la misma altura
    $x_firma = $x_inicio + $ancho_linea + $espacio_entre;
    $pdf->Line($x_firma, $y_linea, $x_firma + $ancho_linea, $y_linea);
    // Texto debajo de la segunda línea
    $pdf->SetXY($x_firma, $y_linea + 2);
    $pdf->Cell($ancho_linea, 5, 'Firma', 0, 0, 'C');
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="factura_' . $id_factura . '.pdf"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    $pdf->Output('I', 'factura_' . $id_factura . '.pdf');

} catch (PDOException $e) {
    die('Error al generar la factura: ' . $e->getMessage());
}
?>