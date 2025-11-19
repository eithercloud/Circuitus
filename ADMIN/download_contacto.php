<?php
session_name("session_admin");
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    die('Solicitud inválida.');
}

$id = (int)$_GET['id'];

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    die('Error de conexión a la base de datos.');
}

// Obtener nombre de archivo desde la BD
$stmt = $conn->prepare("SELECT archivo FROM contacto WHERE id = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    die('Error en la consulta preparada.');
}

$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(404);
    die('Registro no encontrado.');
}

$row = $res->fetch_assoc();
$archivo = $row['archivo'];
$stmt->close();
$conn->close();

if (empty($archivo)) {
    http_response_code(404);
    die('No hay archivo adjunto.');
}

// Construir ruta segura (carpeta dentro del proyecto)
$baseDir = realpath(__DIR__ . '/../contacto_archivos');
if ($baseDir === false) {
    http_response_code(500);
    die('Directorio de archivos no existe.');
}

$filePath = realpath($baseDir . DIRECTORY_SEPARATOR . $archivo);

// Asegurar que el archivo esté dentro de la carpeta esperada
if ($filePath === false || strpos($filePath, $baseDir) !== 0 || !is_file($filePath)) {
    http_response_code(404);
    die('Archivo no encontrado.');
}

// Forzar descarga si se pasa dl=1
$forceDownload = isset($_GET['dl']) && $_GET['dl'] == '1';

// Detectar tipo MIME seguro
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $filePath) : 'application/octet-stream';
if ($finfo) finfo_close($finfo);

// Cabeceras
if ($forceDownload) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath));
} else {
    // Para visualizar inline (si el navegador lo soporta)
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($filePath));
    
    // permitir inline para imágenes/pdf
    $inlineExt = ['jpg','jpeg','png','gif','webp','svg','pdf'];
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
    if (in_array($ext, $inlineExt)) {
        header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
    } else {
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
    }
}

// Enviar el archivo
readfile($filePath);
exit();
?>