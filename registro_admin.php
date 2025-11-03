<?php
// filepath: c:\xampp\htdocs\Circuitus\registro_admin.php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $correo = $_POST['correo'];
    $contraseña = password_hash($_POST['contraseña'], PASSWORD_DEFAULT);

    $conn = new mysqli("localhost", "root", "", "circuitus");
    $sql = "INSERT INTO administrador (nombre, correo, contraseña) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $nombre, $correo, $contraseña);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    echo "<script>alert('Administrador registrado');window.location='login_admin.php';</script>";
    exit();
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
    <title>Registro de Usuario</title>
    <link href="css/css_login_registro.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Carisma+Gothic:wght@500&display=swap">
    <link rel="shortcut icon" href="IMAGENES/" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/js/all.min.js" crossorigin="anonymous"></script>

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
    <h2>Registrar Administrador</h2>
    <form method="POST" action="" onsubmit="return validateForm()">
        <input class="input_field" type="text" name="nombre" placeholder="Nombre" required><br>
        <input class="input_field" type="text" name="apellido" placeholder="Apellido" required><br>
        <input class="input_field" type="email" name="correo" placeholder="Correo" required><br>
        <input class="input_field" type="password" name="contraseña" placeholder="Contraseña" required><br>
        <input class="submit_button" type="submit" value="Registrarse">
    </form>
</div>
<br><br>
<?php include('footer_1.php'); ?>
<?php include('menu_desplegable_1.php'); ?>

<script>
function validateForm() {
    // Obtener los valores de los campos
    var nombre = document.getElementsByName('nombre')[0].value;
    var apellido = document.getElementsByName('apellido')[0].value;
    var correo = document.getElementsByName('correo')[0].value;
    var contraseña = document.getElementsByName('contraseña')[0].value;
    var ubicacion = document.getElementsByName('ubicacion')[0].value;
    var semestre = document.getElementsByName('semestre')[0].value;
    var escuela = document.getElementsByName('escuela')[0].value;

    // Agregar logs para verificar los valores de los campos en el navegador
    console.log('Validando formulario: nombre=' + nombre + ', apellido=' + apellido + ', correo=' + correo + ', contraseña=' + contraseña + ', ubicación=' + ubicacion + ', semestre=' + semestre + ', escuela=' + escuela);

    // Validar nombre (entre 5 y 25 caracteres)
    if (nombre.length < 5 || nombre.length > 25) {
        alert("El nombre debe tener entre 5 y 25 caracteres.");
        return false;
    }

    // Validar apellido (entre 5 y 25 caracteres)
    if (apellido.length < 5 || apellido.length > 25) {
        alert("El apellido debe tener entre 5 y 25 caracteres.");
        return false;
    }

    // Validar correo (al menos 6 caracteres)
    if (correo.length < 6) {
        alert("El correo debe tener al menos 6 caracteres.");
        return false;
    }

    // Validar contraseña (entre 8 y 30 caracteres)
    if (contraseña.length < 8 || contraseña.length > 30) {
        alert("La contraseña debe tener entre 8 y 30 caracteres.");
        return false;
    }

    // Si todas las validaciones son exitosas, permite el envío del formulario
    return true;
}
</script>
</body>
</html>