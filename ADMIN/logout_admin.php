<?php
session_name("session_admin");
session_start();

if (isset($_SESSION['id'])) {
    $id_usuario = $_SESSION['id'];

    $conn = new mysqli("localhost", "root", "", "circuitus");
    if (!$conn->connect_error) {
        // Actualiza la última sesión abierta para este usuario
        $sql = "UPDATE sesiones SET fecha_fin = NOW() WHERE id_usuario = ? AND fecha_fin IS NULL ORDER BY fecha_inicio DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $stmt->close();
        $conn->close();
    }
}

// Destruye la sesión
session_unset();
session_destroy();

// Redirige al login
header("Location: login_admin.php");
exit();
?>
