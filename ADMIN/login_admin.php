<?php
// filepath: c:\xampp\htdocs\Circuitus\login_admin.php
session_name("session_admin");
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = $_POST['correo'];
    $contraseña = $_POST['contraseña'];
    $conn = new mysqli("localhost", "root", "", "circuitus");
    $sql = "SELECT * FROM administrador WHERE correo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (password_verify($contraseña, $row['contraseña'])) {
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['admin_nombre'] = $row['nombre'];
            $_SESSION['admin_correo'] = $row['correo'];
            header("Location: panel_admin.php");
            exit();
        } else {
            echo "<script>alert('Contraseña incorrecta');</script>";
        }
    } else {
        echo "<script>alert('Correo no registrado');</script>";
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
        <h2>Iniciar Sesión Administrador</h2>
        <form method="POST" action="">
            <input class="input_field" type="email" name="correo" placeholder="Correo" required><br>
            <input class="input_field" type="password" name="contraseña" placeholder="Contraseña" required><br>
            <input class="submit_button" type="submit" value="Iniciar sesión">
        </form>
    </div>
    <br><br>
<?php include(__DIR__ . '/../footer_1.php'); ?>
</body>
</html>
