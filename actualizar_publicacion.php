<?php
session_name("session_usuario");
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Recibir los datos del formulario
$id_componente = $_POST['id_componente'];
$nombre = $_POST['nombre'];
$tipo = $_POST['tipo'];
$descripcion = $_POST['descripcion'];
$estado = $_POST['estado'];
$precio_diario = $_POST['precio_diario'];
$cantidad = $_POST['cantidad']; 
$fecha_inicio = $_POST['fecha_inicio'];
$fecha_fin = $_POST['fecha_fin'];

// Verificar si se subió una nueva imagen
if ($_FILES['imagen']['name']) {
    $imagen = addslashes(file_get_contents($_FILES['imagen']['tmp_name']));
    $sql_imagen = ", imagen = '$imagen'";
} else {
    $sql_imagen = "";
}

// Actualizar el componente
$sql = "UPDATE componente 
        SET nombre = '$nombre', tipo = '$tipo', descripcion = '$descripcion', estado = '$estado', 
            precio_diario = '$precio_diario',  cantidad = '$cantidad' $sql_imagen
        WHERE id = '$id_componente'";

if ($conn->query($sql) === TRUE) {
    // Actualizar la tabla de alquiler si las fechas son diferentes
    $sql_alquiler = "UPDATE alquiler
                     SET fecha_inicio = '$fecha_inicio', fecha_fin = '$fecha_fin'
                     WHERE id_componente = '$id_componente'";
    $conn->query($sql_alquiler);
    // Agregar una notificación al usuario
    $id_usuario = $_SESSION['id']; // Obtener el id del usuario
    $mensaje = "El componente '$nombre' ha sido actualizado correctamente."; 
    $fecha = date("Y-m-d H:i:s"); // Fecha de la notificación
    
    // Escapar los caracteres especiales para evitar errores de sintaxis en SQL
    $mensaje_escapado = $conn->real_escape_string($mensaje);
    $sql_notificacion = "INSERT INTO notificaciones (id_usuario, mensaje, fecha) 
                         VALUES ('$id_usuario', '$mensaje_escapado', '$fecha')";

    if ($conn->query($sql_notificacion) === TRUE) {
        echo "<script>alert('Componente actualizado correctamente.');</script>";
    } else {
        echo "<script>alert('Error en la notificacion.');</script>" . $conn->error;
    }
} else {
    echo "<script>alert('Error al actualizar el componente correctamente.');</script>" . $conn->error;
}

if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
    // Directorio donde se guardarán las imágenes
    $uploadDir = 'uploads/';
    $fileName = basename($_FILES['imagen']['name']);
    $filePath = $uploadDir . $fileName;

    // Mover el archivo al directorio de destino
    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $filePath)) {
        // Actualizar la base de datos con la nueva ruta de la imagen
        $sql = "UPDATE componente SET imagen = '$filePath' WHERE id = '$id_componente'";
        if ($conn->query($sql) === TRUE) {
            header("Location: mis_publicaciones.php");  
            exit();
        } else {
            echo "<script>alert('Error al actualizar la imagen: ');</script>";
        }
    } else {
        echo "<script>alert('Error al cargar la imagen.');</script>";
    }
}

$allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
if (in_array($_FILES['imagen']['type'], $allowedTypes)) {
    // Código para guardar la imagen
} else {
    echo "<script>alert('Solo se permiten imágenes JPEG, PNG o GIF.');</script>";
}

$conn->close();
?>
