<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $correo = $conn->real_escape_string($_POST['correo']);
    $contraseña = password_hash($_POST['contraseña'], PASSWORD_BCRYPT);

    // Verificar si ya existe correo o nombre
    $check = $conn->query("SELECT * FROM administrador WHERE correo = '$correo' OR nombre = '$nombre'");
    if ($check->num_rows > 0) {
        echo "<script>alert('⚠️ Error: El correo o nombre ya están registrados.'); window.history.back();</script>";
        exit();
    }

    // Insertar nuevo admin
    $sql = "INSERT INTO administrador (nombre, correo, contraseña) 
            VALUES ('$nombre', '$correo', '$contraseña')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('✅ Administrador registrado con éxito'); window.location.href='panel_admin.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
$conn->close();
?>