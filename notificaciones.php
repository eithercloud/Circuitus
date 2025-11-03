<?php
session_name("session_usuario");
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['id'])) {
    header('Location: login.php');  
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "circuitus";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener el id del usuario
$id_usuario = $_SESSION['id'];

// Verificar si el usuario ha solicitado borrar las notificaciones
if (isset($_POST['borrar_notificaciones'])) {
    // Eliminar todas las notificaciones del usuario
    $sql_borrar = "DELETE FROM notificaciones WHERE id_usuario = '$id_usuario'";

    if ($conn->query($sql_borrar) === TRUE) {
        // Si se elimina correctamente, redirigir al mismo archivo para recargar la página
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } else {
        echo "Error al eliminar las notificaciones: " . $conn->error;
    }
}

// Obtener las notificaciones del usuario
$sql = "SELECT * FROM notificaciones WHERE id_usuario = '$id_usuario' ORDER BY fecha DESC";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script></style>
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_mensajes.css">
    <style>
body {
            /* Si el fondo es blanco */
            background-color: <?php echo ($fondo == 'negro') ? 'black' : 'white'; ?>;
            color: <?php echo ($fondo == 'negro') ? 'white' : 'black'; ?>;
        }
     
/* Animación para el deslizamiento */
@keyframes slideIn {
    0% {
        opacity: 0;
        transform: translateX(-20px);
    }
    100% {
        opacity: 1;
        transform: translateX(0);
    }
}
.txt_noti{
  font-size: 24px;
        }
        #modalPerfil h1, #modalEditarPerfil h1 {
    color: black !important;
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

<div class="notificaciones-container">
    <h1>Notificaciones</h1>

    <?php if ($result->num_rows > 0): ?>
        <ul>
            <?php while ($row = $result->fetch_assoc()): ?>
                <li>
                    <p><strong>Notificación:</strong> <?php echo $row['mensaje']; ?></p>
                    <p><small>Fecha: <?php echo $row['fecha']; ?></small></p>
                    <hr>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p class="txt_noti">No tienes notificaciones en este momento.</p>
    <?php endif; ?>

    <!-- Botón para borrar todas las notificaciones -->
    <form method="POST" action="">
        <button type="submit" name="borrar_notificaciones" class="notificaciones-btn">Borrar todas las Notificaciones</button>
    </form>
    <button onclick="window.location.href='panel_usuario.php';" class="notificaciones-btn">Volver a Panel de Usuario</button>
</div>
<script>
window.addEventListener('load', () => {
    const fondo = localStorage.getItem('fondo'); 

    if (fondo) {
        const h1Elements = document.querySelectorAll('h1');
        const strongElements = document.querySelectorAll('strong');
        const closeBtnElements = document.querySelectorAll('.close-btn'); 
        const notificacionesContainer = document.querySelector('.notificaciones-container');
        
        if (fondo === 'blanco') {
            document.body.style.backgroundColor = 'white'; 
            document.body.style.color = 'black'; 

            const publicaciones = document.querySelectorAll('.txt_publi_1, .txt_publi_5');
            publicaciones.forEach(pub => {
                pub.style.color = 'black';
            });

            h1Elements.forEach(h1 => {
                h1.style.color = 'black'; 
            });

            strongElements.forEach(strong => {
                strong.style.color = 'black'; 
            });

            closeBtnElements.forEach(closeBtn => {
                closeBtn.style.color = 'black'; 
            });

            if (notificacionesContainer) {
                notificacionesContainer.style.backgroundColor = 'white'; 
                notificacionesContainer.style.color = 'black';
            }

        } else {
            document.body.style.backgroundColor = 'black'; 
            document.body.style.color = 'white'; 

            const publicaciones = document.querySelectorAll('.txt_publi_1, .txt_publi_5');
            publicaciones.forEach(pub => {
                pub.style.color = 'white';
            });

            h1Elements.forEach(h1 => {
                h1.style.color = 'white'; 
            });

            strongElements.forEach(strong => {
                strong.style.color = 'black'; 
            });

            // Cambiar el color de los botones de cierre a blanco en fondo negro
            closeBtnElements.forEach(closeBtn => {
                closeBtn.style.color = 'white'; 
            });

            if (notificacionesContainer) {
                notificacionesContainer.style.backgroundColor = 'black'; 
                notificacionesContainer.style.color = 'white';
            }
        }
    }
});
</script>
<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>
<?php
$conn->close();
?>