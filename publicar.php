<?php
session_name("session_usuario");
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';
// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['id'])) {
    // Si no ha iniciado sesión, redirigir a la página de login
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

// Verificar si se ha enviado el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoger los datos del formulario
    $nombre = $_POST['nombre'];
    $tipo = $_POST['tipo'];
    $descripcion = $_POST['descripcion'];
    $estado = $_POST['estado'];
    $precio_diario = $_POST['precio_diario'];
    $cantidad = intval($_POST['cantidad']); 

    $id_propietario = $_SESSION['id'];  

    // Escapar los valores antes de insertarlos
    $nombre = $conn->real_escape_string($nombre);
    $tipo = $conn->real_escape_string($tipo);
    $descripcion = $conn->real_escape_string($descripcion);
    $estado = $conn->real_escape_string($estado);

    // Procesar la imagen
    $imagen = NULL;  // Inicializar la variable imagen

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        // Validar el tipo de archivo y el tamaño
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024;  // 5MB máximo

        if (in_array($_FILES['imagen']['type'], $allowed_types) && $_FILES['imagen']['size'] <= $max_size) {
            // Mover el archivo a la carpeta de imágenes
            $imagen_nombre = time() . "_" . $_FILES['imagen']['name'];
            $target_directory = "uploads/"; 
            $target_file = $target_directory . basename($imagen_nombre);

            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $target_file)) {
                // Guardar la ruta de la imagen en la base de datos
                $imagen = $target_file;
            } else {
                echo "<script>alert('Error al subir la imagen.');</script>";
            }
        } else {
            echo "<script>alert('El archivo no es válido o es demasiado grande.');</script>";
        }
    }

    // Insertar los datos en la tabla componente
    $sql_componente = "INSERT INTO componente (nombre, tipo, descripcion, estado, precio_diario, cantidad, id_propietario, imagen)
    VALUES ('$nombre', '$tipo', '$descripcion', '$estado', '$precio_diario', '$cantidad', '$id_propietario', '$imagen')";


    if ($conn->query($sql_componente) === TRUE) {
        // Obtener el id del componente recién insertado
        $id_componente = $conn->insert_id;

        // Recoger las fechas del alquiler
        $fecha_inicio = $_POST['fecha_inicio'];
        $fecha_fin = $_POST['fecha_fin'];

        // Calcular la diferencia de días entre las fechas
        $fecha_inicio_obj = new DateTime($fecha_inicio);
        $fecha_fin_obj = new DateTime($fecha_fin);
        $dias_diferencia = $fecha_inicio_obj->diff($fecha_fin_obj)->days;

        // Calcular el costo total
        $costo_total = $precio_diario * $dias_diferencia;

        // Insertar los datos en la tabla alquiler con el costo total calculado
        $sql_alquiler = "INSERT INTO alquiler (id_componente, id_alquilador, fecha_inicio, fecha_fin, costo_total)
                         VALUES ('$id_componente', '$id_propietario', '" . $fecha_inicio_obj->format('Y-m-d H:i:s') . "', '" . $fecha_fin_obj->format('Y-m-d H:i:s') . "', '$costo_total')";

        if ($conn->query($sql_alquiler) === TRUE) {
            // Crear notificación para el propietario
            $mensaje = "Tu componente '$nombre' ha sido publicado exitosamente y está disponible para alquilar.";
            
            // Escapar el mensaje para evitar problemas con las comillas
            $mensaje = $conn->real_escape_string($mensaje);

            // Insertar la notificación en la base de datos
            $sql_notificacion = "INSERT INTO notificaciones (id_usuario, mensaje) VALUES ('$id_propietario', '$mensaje')";
            $conn->query($sql_notificacion);  

            // Enviar correo al usuario
            // Configuración de PHPMailer
          

            $mail = new PHPMailer(true);

            try {
                // Configuración del servidor SMTP
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';  // Servidor SMTP de Gmail
                $mail->SMTPAuth = true;
                $mail->Username = 'eithercloud2003@gmail.com';  
                $mail->Password = 'umzwsmehjcecvjtm'; 
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Remitente y destinatarios
                $mail->setFrom('eithercloud2003@gmail.com', 'Circuitus');
                $mail->addAddress($_SESSION['correo']);  // Dirección del usuario que realizó la publicación

                // Contenido del correo
                $mail->isHTML(true);
                $mail->Subject = 'Tu componente ha sido publicado';
                $mail->Body = "
                    <h2>¡Tu componente ha sido publicado!</h2>
                    <p>El componente '$nombre' ha sido publicado exitosamente en Circuitus y está disponible para alquilar.</p>
                    <p><strong>Tipo:</strong> $tipo</p>
                    <p><strong>Precio Diario:</strong> $precio_diario MXN</p>
                    <p><strong>Estado:</strong> $estado</p>
                    <p><strong>Descripción:</strong> $descripcion</p>
                    <p>Gracias por usar Circuitus. ¡Esperamos que encuentres muchos alquileres!</p>
                ";

                // Enviar el correo
                $mail->send();
                echo 'Correo enviado correctamente al propietario.';
            } catch (Exception $e) {
                echo 'No se pudo enviar el correo. Error: ' . $mail->ErrorInfo;
            }

            // Redirigir a la página de notificaciones
            echo "<script>alert('Componente publicado exitosamente.');</script>";
            header("Location: notificaciones.php");
            exit();
        } else {
            echo "<script>alert('Error al registrar el alquiler: " . $conn->error . "');</script>";
        }
    } else {
        echo "<script>alert('Error al publicar el componente: " . $conn->error . "');</script>";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publicar - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script></style>
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_mensajes.css">
    <style>
/* Contenedor del formulario */
.form-container {
    display: flex;
    flex-direction: column;
    gap: 15px; 
    width: 100%;
    max-width: 600px; 
    margin: 0 auto; 
    padding: 20px;
    border-radius: 8px;
    background-color: #f9f9f9;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

form label {
    padding-top: 3px;
    font-size: 18px;
    font-weight: bold;
   
}
input, textarea, select{

    margin-bottom: 10px;
}
form input, form select, form textarea {
    padding: 10px;
    font-size: 16px;
    
    border: 1px solid #ddd;
    border-radius: 5px;
    width: 100%;
    box-sizing: border-box;
}

/* Ajuste de estilo para el botón de envío */
form input[type="submit"] {
    background-color: #007bff;
    color: white;
    font-weight: bold;
    border: none;
    cursor: pointer;
    padding: 15px;
    font-size: 18px;
    border-radius: 5px;
    transition: background-color 0.3s ease;
}

form input[type="submit"]:hover {
    background-color: #0056b3;
}

/* Estilos responsivos */
@media (max-width: 768px) {
    .form-container {
        padding: 10px;
        gap: 10px;
    }

    form input, form select, form textarea {
        font-size: 14px;
    }

    form input[type="submit"] {
        font-size: 16px;
        padding: 12px;
    }
}
</style>
<body>
<div class="container_1">
    <header class="header">
    <div class="header-left">
        <a href="panel_usuario.php" style="text-decoration: none; color: inherit;">
    <p class="txt_1">Circuitus</p>
    </a>
        </div>

        <div class="header-right">
            <!-- Botón de Toggle para móviles -->
            <button class="toggle-btn" id="toggleBtn">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Menú de opciones principales -->
            <nav class="main-menu">
                <ul id="menuList">
                    <li><a href="mensajes.php">Mensajes</a></li>
                    <li><a href="publicar.php">Publicar</a></li>
                    <li><a href="mis_publicaciones.php">Mis Publicaciones</a></li>
                    
                    <!-- Dropdown para Configuraciones -->
                    <li class="dropdown" id="dropdownConfig">
                        <a href="#" class="dropbtn">Configuraciones <i class="fas fa-chevron-down"></i></a>
                        <div class="dropdown-content">
                        <a href="ajustes.php">Ajustes</a>
                        <a href="guia.php">Guia</a>
                        <a href="historial.php">Historial</a>
                        <a href="notificaciones.php">Notificaciones</a>
                        <a href="contacto.php">Contacto</a>
                          <a href="favoritos.php">Guardados</a>
                       <a href="logout.php">Cerrar sesión</a>
                        </div>
                    </li>
                    
                    <!-- Icono de perfil con opciones -->
                    <li>
                        <div class="profile-icon" id="profileIcon">
                            <i class="fas fa-user-shield"></i>
                            <span><?php echo $_SESSION['nombre']; ?></span>
                            <div class="profile-options">
                                <a href="#" id="verPerfil">Ver</a>
                                <a href="#" id="editarPerfil">Editar</a>
                            </div>
                        </div>
                    </li>
                </ul>
            </nav>
        </div>
    </header>
</div>

<!-- Modal de perfil -->
<div id="modalPerfil">
    <div class="modal-content">
        <span class="close-btn" id="closeModalPerfil">&times;</span>
        <div class="modal-header">
                <h1>Mi Perfil</h1>
        </div>
        <div class="modal-body">
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Nombre:</strong>
                    <p><?php echo $_SESSION['nombre']; ?></p>
                </div>
                <div class="profile-info-item">
                    <strong>Apellidos:</strong>
                    <p><?php echo $_SESSION['apellido']; ?></p>
                </div>
            </div>
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Correo:</strong>
                    <p><?php echo $_SESSION['correo']; ?></p>
                </div>
                <div class="profile-info-item">
                    <strong>Fecha de Registro:</strong>
                    <p><?php echo $_SESSION['fecha_registro']; ?></p>
                </div>
            </div>
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Ubicación:</strong>
                    <p><?php echo $_SESSION['ubicacion']; ?></p>
                </div>
                <div class="profile-info-item">
                    <strong>Escuela:</strong>
                    <p><?php echo $_SESSION['escuela']; ?></p>
                </div>
            </div>
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Semestre:</strong>
                    <p><?php echo $_SESSION['semestre']; ?></p>
                </div>
                <div class="profile-info-item">
                    <strong>Teléfono:</strong>
                    <p><?php echo isset($_SESSION['telefono']) ? $_SESSION['telefono'] : 'No disponible'; ?></p>
                </div>
            </div>
           
        </div>
    </div>
</div>

<!-- Modal Editar Perfil -->
<div id="modalEditarPerfil" style="display: none;">
    <div class="modal-content">
        <span class="close-btn" id="closeModalEditarPerfil">&times;</span>
        <div class="modal-header">
            <h1>Editar Perfil</h1>
        </div>
        <div class="modal-body">
            <form method="POST" action="editar_perfil.php">
                <div class="profile-info-row">
                    <div class="profile-info-item">
                        <strong>Nombre:</strong>
                        <input type="text" name="nombre" value="<?php echo $_SESSION['nombre']; ?>" required>
                    </div>
                    <div class="profile-info-item">
                        <strong>Apellidos:</strong>
                        <input type="text" name="apellido" value="<?php echo $_SESSION['apellido']; ?>" required>
                    </div>
                </div>
                <div class="profile-info-row">
                    <div class="profile-info-item">
                        <strong>Correo:</strong>
                        <input type="email" name="correo" value="<?php echo $_SESSION['correo']; ?>" required>
                    </div>
               
                    <div class="profile-info-item">
                        <strong>Ubicación:</strong>
                        <input type="text" name="ubicacion" value="<?php echo $_SESSION['ubicacion']; ?>" required>
                    </div>
                </div>
                <div class="profile-info-row">
                    <div class="profile-info-item">
                        <strong>Escuela:</strong>
                        <input type="text" name="escuela" value="<?php echo $_SESSION['escuela']; ?>" required>
                    </div>
                
                    <div class="profile-info-item">
                        <strong>Semestre:</strong>
                        <input type="text" name="semestre" value="<?php echo $_SESSION['semestre']; ?>" required>
                    </div>
                </div>
                <div class="profile-info-row">
                    <div class="profile-info-item">
                        <strong>Teléfono:</strong>
                        <input type="text" name="telefono" value="<?php echo isset($_SESSION['telefono']) ? $_SESSION['telefono'] : ''; ?>">
                    </div>
                </div>
                <div class="btn-container">
                <button type="submit" class="btn_modal_perfil"><p>Guardar Cambios</p></button>
                </div>
            </form>
        </div>
    </div>
</div>
<h2 id="titulo-publicar">Publicar un Componente Electrónico para Alquilar</h2>

<form id="formulario" action="publicar.php" method="POST" enctype="multipart/form-data" class="form-container">
    <label for="nombre">Nombre del Componente:</label>
    <input type="text" id="nombre" name="nombre" required maxlength="30">
    <small id="nombreError" class="error"></small>

    <label for="tipo">Tipo del Componente:</label>
    <input type="text" id="tipo" name="tipo" required maxlength="30">
    <small id="tipoError" class="error"></small>

    <label for="descripcion">Descripción:</label>
    <textarea id="descripcion" name="descripcion" rows="4" required maxlength="300"></textarea>
    <small id="descripcionError" class="error"></small>

    <label for="estado">Estado del Componente:</label>
    <select id="estado" name="estado" required>
        <option value="Nuevo">Nuevo</option>
        <option value="Usado">Usado</option>
        <option value="Defectuoso">Defectuoso</option>
    </select>

    <label for="precio_diario">Precio Diario de Alquiler (MXN):</label>
    <input type="number" id="precio_diario" name="precio_diario" required min="1" max="99999">
    <small id="precioError" class="error"></small>

    <label for="cantidad">Cantidad Disponible:</label>
<input type="number" id="cantidad" name="cantidad" required min="1" max="999">
<small id="cantidadError" class="error"></small>


    <label for="imagen">Subir Imagen:</label>
    <input type="file" id="imagen" name="imagen">

    <label for="fecha_inicio">Fecha de Inicio del Alquiler:</label>
    <input type="datetime-local" id="fecha_inicio" name="fecha_inicio" required>

    <label for="fecha_fin">Fecha de Fin del Alquiler:</label>
    <input type="datetime-local" id="fecha_fin" name="fecha_fin" required>

    <input type="submit" value="Publicar Componente">
</form>

<style>
    .error {
        color: red;
        font-size: 12px;
    }
</style>
<script>
// Verificar el color de fondo al cargar la página
window.addEventListener('load', () => {
    const fondo = localStorage.getItem('fondo'); 

    if (fondo) {
        const encabezado = document.getElementById('titulo-publicar'); 

        if (fondo === 'blanco') {
            document.body.style.backgroundColor = 'white'; 
            document.body.style.color = 'black'; 

            // Cambiar el color del encabezado a negro si el fondo es blanco
            if (encabezado) {
                encabezado.style.color = 'black';
            }
        } else {
            document.body.style.backgroundColor = 'black'; 
            document.body.style.color = 'black'; 

            // Cambiar el color del encabezado a blanco si el fondo es negro
            if (encabezado) {
                encabezado.style.color = 'white';
            }
        }
    }
});
</script>

<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>
