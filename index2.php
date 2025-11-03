<?php
session_name("session_usuario");
session_start();

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit();
}
  use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;
    use PHPMailer\PHPMailer\Exception;
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $_SESSION['id'];
    $nombre = $_SESSION['nombre'] . ' ' . $_SESSION['apellido'];
    $email = $_SESSION['correo'];
    $mensaje = $_POST['mensaje'];
    $archivo_nombre = "";

    // Guardar archivo si existe
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == UPLOAD_ERR_OK) {
        $carpeta = "contacto_archivos/";
        if (!is_dir($carpeta)) mkdir($carpeta, 0777, true);
        $archivo_nombre = uniqid() . "_" . basename($_FILES['imagen']['name']);
        $ruta = $carpeta . $archivo_nombre;
        move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta);
    }

    // Guardar en BD
    $sql = "INSERT INTO contacto (id_usuario, mensaje, archivo) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $id_usuario, $mensaje, $archivo_nombre);
    $stmt->execute();

    // Enviar correo
    require 'vendor/autoload.php';
  

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'eithercloud2003@gmail.com';
        $mail->Password = 'umzwsmehjcecvjtm';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('eithercloud2003@gmail.com', 'Usuario');
        $mail->addAddress('eithercloud2003@gmail.com', 'Info');
        $mail->addCC('concopia@gmail.com');

        // Adjuntar archivo si existe
        if ($archivo_nombre) {
            $mail->addAttachment($ruta, $_FILES['imagen']['name']);
        }

        $mail->isHTML(true);
        $mail->Subject = 'Contacto desde Circuitus';
        $fechaEnvio = date("d/m/Y H:i:s");
        $bodyContent = "
        <h2>Nuevo mensaje de contacto</h2>
        <p><strong>Nombre:</strong> " . htmlspecialchars($nombre) . "</p>
        <p><strong>Correo:</strong> " . htmlspecialchars($email) . "</p>
        <p><strong>Mensaje:</strong><br>" . nl2br(htmlspecialchars($mensaje)) . "</p>
        <p><strong>Fecha y Hora del Envío:</strong> " . $fechaEnvio . "</p>";
        $mail->Body = $bodyContent;

        $mail->send();
        echo "<script>alert('Mensaje enviado correctamente');window.location='contacto.php';</script>";
        exit();
    } catch (Exception $e) {
        echo "<script>alert('No se pudo enviar el correo.');window.location='contacto.php';</script>";
        exit();
    }
}
$conn->close();
?>