<?php
session_name("session_usuario");
session_start();
if (!isset($_SESSION['id']) || !isset($_POST['id_componente'])) exit("error");
$conn = new mysqli("localhost", "root", "", "circuitus");
$sql = "DELETE FROM favoritos WHERE id_usuario=? AND id_componente=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $_SESSION['id'], $_POST['id_componente']);
$stmt->execute();
echo "ok";
$conn->close();
?>