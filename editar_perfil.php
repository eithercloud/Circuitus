<?php
session_name("session_usuario");
session_start();
include('config.php'); 

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener los datos del formulario
$id_usuario = $_SESSION['id'];
$nombre = $_POST['nombre'];
$apellido = $_POST['apellido'];
$correo = $_POST['correo'];
$ubicacion = $_POST['ubicacion'];
$escuela = $_POST['escuela'];
$semestre = $_POST['semestre'];
$telefono = $_POST['telefono']; 

// Actualizar el perfil en la base de datos
$sql = "UPDATE usuario SET nombre = ?, apellido = ?, correo = ?, ubicacion = ?, escuela = ?, semestre = ?, telefono = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssssssi", $nombre, $apellido, $correo, $ubicacion, $escuela, $semestre, $telefono, $id_usuario);
$stmt->execute();

// Crear una notificación
$mensaje = "Tu perfil ha sido actualizado correctamente.";
$fecha = date('Y-m-d H:i:s');
$sql_notification = "INSERT INTO notificaciones (id_usuario, mensaje, fecha) VALUES (?, ?, ?)";
$stmt_notification = $conn->prepare($sql_notification);
$stmt_notification->bind_param("iss", $id_usuario, $mensaje, $fecha);
$stmt_notification->execute();

// Actualizar la sesión con los nuevos datos
$_SESSION['nombre'] = $nombre;
$_SESSION['apellido'] = $apellido;
$_SESSION['correo'] = $correo;
$_SESSION['ubicacion'] = $ubicacion;
$_SESSION['escuela'] = $escuela;
$_SESSION['semestre'] = $semestre;
$_SESSION['telefono'] = $telefono;  
$stmt->close();
$stmt_notification->close();
$conn->close();

// Redirigir a la página de mensajes sin salir de ella
header("Location: panel_usuario.php");
exit();
?>
