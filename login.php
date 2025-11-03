<?php
session_name("session_usuario");
session_start();
include('config.php');  

// Cargar PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Obtener datos del formulario
    $correo = mysqli_real_escape_string($conn, $_POST['correo']);
    $contraseña = mysqli_real_escape_string($conn, $_POST['contraseña']);
 
    // Verificar si el correo existe
    $sql = "SELECT * FROM usuario WHERE correo = '$correo'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        // Obtener los datos del usuario
        $row = $result->fetch_assoc();
        
        // Verificar la contraseña
        if (password_verify($contraseña, $row['contraseña'])) {
             // Inicio de sesión exitoso
        $_SESSION['id'] = $row['id'];
        $_SESSION['nombre'] = $row['nombre'];
        $_SESSION['apellido'] = $row['apellido'];
        $_SESSION['correo'] = $row['correo'];
        $_SESSION['ubicacion'] = $row['ubicacion'];
        $_SESSION['semestre'] = $row['semestre'];
        $_SESSION['escuela'] = $row['escuela'];
        $_SESSION['fecha_registro'] = $row['fecha_registro'];
        $_SESSION['telefono'] = $row['telefono'];

        // REGISTRO DE SESIÓN
        $id_usuario = $row['id'];
        $ip = $_SERVER['REMOTE_ADDR'];
        $dispositivo = $_SERVER['HTTP_USER_AGENT'];
        $fecha_inicio = date('Y-m-d H:i:s');
        $conn_ses = new mysqli("localhost", "root", "", "circuitus");
        $sql_ses = "INSERT INTO sesiones (id_usuario, fecha_inicio, ip, dispositivo) VALUES (?, ?, ?, ?)";
        $stmt_ses = $conn_ses->prepare($sql_ses);
        $stmt_ses->bind_param("isss", $id_usuario, $fecha_inicio, $ip, $dispositivo);
        $stmt_ses->execute();
        $conn_ses->close();
            
            // Configuración de PHPMailer para enviar el correo de confirmación
            $mail = new PHPMailer(true);
            
            try {
                // Configuración del servidor SMTP
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'eithercloud2003@gmail.com'; 
                $mail->Password = 'umzwsmehjcecvjtm';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                
                // Remitente y destinatarios
                $mail->setFrom('eithercloud2003@gmail.com', 'Usuario');
                $mail->addAddress($row['correo'], $row['nombre']); // Enviar correo al usuario
                
                // Contenido del correo de confirmación
                $mail->isHTML(true);  
                $mail->CharSet = 'UTF-8';  
                $mail->Subject = 'Confirmación de inicio de sesión';  
                $bodyContent = "
                <h2>¡Has iniciado sesión!</h2>
                <p>Hola " . htmlspecialchars($row['nombre']) . ",</p>
                <p>Has iniciado sesión correctamente en tu cuenta. Si no fuiste tú, por favor contacta con soporte inmediatamente.</p>
                <p>Gracias por usar nuestro sistema.</p>
                <p>-El equipo de soporte.</p>";
                
                $mail->Body = $bodyContent; 
                
                // Enviar el correo
                $mail->send();
                
                // Si el correo se envió correctamente, redirigir al panel de usuario
                echo "<script>console.log('Correo enviado correctamente.');</script>";
                header('Location: panel_usuario.php');
                exit();
            } catch (Exception $e) {
                // Si ocurre un error al enviar el correo
                echo "<script>console.log('Error al enviar el correo: " . $mail->ErrorInfo . "');</script>";
            }
        } else {
            echo "<script>alert('Contraseña incorrecta.');</script>";
        }
    } else {
        echo "<script>alert('Correo no registrado.');</script>";
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Principal</title>
    <link href="css/css_login_registro.css" rel="stylesheet"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Carisma+Gothic:wght@500&display=swap" rel="stylesheet">

    <link rel="shortcut icon" href="IMAGENES/" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/js/all.min.js" crossorigin="anonymous" defer></script>


    <style>
      body {
            font-family: 'Carisma Gothic', sans-serif;
            background-color: #f4f4f4;
            margin: 0;
        }

        .container_1 {
            background-color: #fff;
            padding: 30px 40px 30px 40px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
            margin: 0 auto; 
        }

        .container_1 h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: bold;
        }

        .input_field {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 16px;
        }

        .submit_button {
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            border: none;
            border-radius: 5px;
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .submit_button:hover {
            background-color: #0056b3;
        }

        .submit_button:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
<br><br>
    <div class="container_1">
        <h2>Iniciar sesión</h2>
        <form method="POST" action="">
            <input class="input_field" type="email" name="correo" placeholder="Correo" required><br>
            <input class="input_field" type="password" name="contraseña" placeholder="Contraseña" required><br>
            <input class="submit_button" type="submit" value="Iniciar sesión">
        </form>
    </div>
    <br><br>
    <?php include('footer_1.php'); ?>
    <?php include('menu_desplegable_1.php'); ?>
</body>
</html>
