<?php
session_name("session_admin");
session_start();

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'No autorizado']));
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Parámetro inválido']));
}

$id = (int)$_GET['id'];

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Error de conexión a BD']));
}

$stmt = $conn->prepare("SELECT archivo FROM contacto WHERE id = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Error en consulta']));
}

$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(404);
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Registro no encontrado']));
}

$row = $res->fetch_assoc();
$archivo = $row['archivo'];
$stmt->close();
$conn->close();

if (empty($archivo)) {
    http_response_code(404);
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Sin archivo adjunto']));
}

header('Content-Type: application/json');
echo json_encode(['success' => true, 'archivo' => $archivo]);
?>