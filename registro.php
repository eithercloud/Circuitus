<?php
include('config.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Obtener datos del formulario
    $nombre = mysqli_real_escape_string($conn, $_POST['nombre']);
    $apellido = mysqli_real_escape_string($conn, $_POST['apellido']);
    $correo = mysqli_real_escape_string($conn, $_POST['correo']);
    $contraseña = mysqli_real_escape_string($conn, $_POST['contraseña']);
    $ubicacion = mysqli_real_escape_string($conn, $_POST['ubicacion']);
    $semestre = mysqli_real_escape_string($conn, $_POST['semestre']);
    $escuela = mysqli_real_escape_string($conn, $_POST['escuela']);
    $telefono = isset($_POST['telefono']) ? mysqli_real_escape_string($conn, $_POST['telefono']) : null; 

    // Agregar un log para ver los datos en la consola del navegador
    echo "<script>console.log('Datos del formulario: nombre=$nombre, apellido=$apellido, correo=$correo, ubicación=$ubicacion, semestre=$semestre, escuela=$escuela, teléfono=$telefono');</script>";

    // Validaciones para nombre y apellido
    if (strlen($nombre) < 5 || strlen($nombre) > 25) {
        echo "<script>alert('El nombre debe tener entre 5 y 25 caracteres.');</script>";
        return;
    }
    if (strlen($apellido) < 5 || strlen($apellido) > 25) {
        echo "<script>alert('El apellido debe tener entre 5 y 25 caracteres.');</script>";
        return;
    }

    // Validación para el correo (mínimo 6 caracteres)
    if (strlen($correo) < 6) {
        echo "<script>alert('El correo debe tener al menos 6 caracteres.');</script>";
        return;
    }

    // Validación para la contraseña (entre 8 y 30 caracteres)
    if (strlen($contraseña) < 8 || strlen($contraseña) > 30) {
        echo "<script>alert('La contraseña debe tener entre 8 y 30 caracteres.');</script>";
        return;
    }

    // Encriptar la contraseña
    $contraseña_hash = password_hash($contraseña, PASSWORD_DEFAULT);

    // Verificar si el correo ya existe
    $sql = "SELECT * FROM usuario WHERE correo = '$correo'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo "<script>alert('El correo ya está registrado.');</script>";
    } else {
        // Insertar nuevo usuario, incluyendo teléfono si es proporcionado
        if ($telefono) {
            $sql = "INSERT INTO usuario (nombre, apellido, correo, contraseña, ubicacion, semestre, escuela, telefono) 
                    VALUES ('$nombre', '$apellido', '$correo', '$contraseña_hash', '$ubicacion', '$semestre', '$escuela', '$telefono')";
        } else {
            $sql = "INSERT INTO usuario (nombre, apellido, correo, contraseña, ubicacion, semestre, escuela) 
                    VALUES ('$nombre', '$apellido', '$correo', '$contraseña_hash', '$ubicacion', '$semestre', '$escuela')";
        }

        // Log para ver si la consulta de inserción fue exitosa
        if ($conn->query($sql) === TRUE) {
            echo "<script>console.log('Usuario registrado correctamente.');</script>";
            echo "<script>alert('Registro exitoso.');</script>";
            // Redirigir a login.php después del registro exitoso
            header("Location: login.php");
            exit();
        } else {
            // Log de error de inserción
            echo "<script>console.log('Error al registrar: " . $conn->error . "');</script>";
        }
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
    <h2>Registrar Usuario</h2>
    <form method="POST" action="" onsubmit="return validateForm()">
        <input class="input_field" type="text" name="nombre" placeholder="Nombre" required><br>
        <input class="input_field" type="text" name="apellido" placeholder="Apellido" required><br>
        <input class="input_field" type="email" name="correo" placeholder="Correo" required><br>
        <input class="input_field" type="password" name="contraseña" placeholder="Contraseña" required><br>
        <input class="input_field" type="text" name="ubicacion" placeholder="Ubicación" required><br>
        <input class="input_field" type="text" name="semestre" placeholder="Semestre" required><br>
        <input class="input_field" type="text" name="escuela" placeholder="Escuela" required><br>
        <input class="input_field" type="text" name="telefono" placeholder="Teléfono (opcional)"><br>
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

    // Validar ubicación (solo letras, números y espacios, entre 8 y 30 caracteres)
    var ubicacionRegex = /^[a-zA-Z0-9\s]+$/;
    if (!ubicacionRegex.test(ubicacion) || ubicacion.length < 8 || ubicacion.length > 30) {
        alert("La ubicación debe tener entre 8 y 30 caracteres y solo debe contener letras, números y espacios.");
        return false;
    }

    // Validar semestre (solo números, entre 1 y 99)
    var semestreRegex = /^[1-9]$|^[1-9][0-9]$/;
    if (!semestreRegex.test(semestre)) {
        alert("El semestre debe ser un número entre 1 y 99.");
        return false;
    }

    // Validar escuela (solo letras, números y espacios, entre 8 y 30 caracteres)
    var escuelaRegex = /^[a-zA-Z0-9\s]+$/;
    if (!escuelaRegex.test(escuela) || escuela.length < 4 || escuela.length > 30) {
        alert("La escuela debe tener entre 8 y 30 caracteres y solo debe contener letras, números y espacios.");
        return false;
    }

    // Si todas las validaciones son exitosas, permite el envío del formulario
    return true;
}
</script>
</body>
</html>
