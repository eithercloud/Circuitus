<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if (isset($_POST['accion'])) {
    $accion = $_POST['accion'];
    $id_componente = $_POST['id_componente'];

    if (strpos($accion, 'ver') !== false) {
        // Acción "Ver", por ahora no hace nada
        echo "Ver publicación: ID " . $id_componente;
    } elseif (strpos($accion, 'editar') !== false) {
        // Acción "Editar", redirigir al formulario de edición
        header("Location: editar_publicacion.php?id=$id_componente");
        exit();
    } 
    if (strpos($accion, 'borrar_') === 0) {
        // Primero eliminar el alquiler relacionado con el componente
        $sql_borrar_alquiler = "DELETE FROM alquiler WHERE id_componente = '$id_componente'";
        if ($conn->query($sql_borrar_alquiler) === TRUE) {
            // Luego eliminar el componente
            $sql_borrar_componente = "DELETE FROM componente WHERE id = '$id_componente'";
            if ($conn->query($sql_borrar_componente) === TRUE) {
                // Redirigir después de borrar
                header("Location: mis_publicaciones.php?mensaje=Eliminado con éxito");
                exit();
            } else {
                // Redirigir en caso de error
                header("Location: mis_publicaciones.php?mensaje=Error al eliminar el componente");
                exit();
            }
        } else {
            // Redirigir en caso de error
            header("Location: mis_publicaciones.php?mensaje=Error al eliminar el alquiler");
            exit();
        }
    }
}
$conn->close();
?>
