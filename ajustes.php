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

// Crear la conexión
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajustes - Circuitus</title>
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
/* Estilo general para los botones */
.color-btn {
    background-color: #fff;
    border: 2px solid #ccc;
    color: #333;
    font-size: 24px;
    padding: 30px 40px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease; 
    font-weight: bold;
    outline: none;
}

/* Efecto de hover para los botones */
.color-btn:hover {
    background-color: #007bff; 
    color: white; 
    transform: translateY(-4px); 
    box-shadow: 0 4px 10px rgba(0, 123, 255, 0.4);
}

/* Efecto de foco (cuando el botón es clickeado) */
.color-btn:focus {
    outline: none;
    background-color: #0056b3;
    box-shadow: 0 0 10px rgba(0, 86, 179, 0.6);
}

/* Animación para la aparición de los botones */
.color-btn {
    display: inline-block;
    animation: slideIn 0.5s ease-out; 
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

/* Efectos de color para los botones específicos */
#btnWhite {
    background-color: #f8f9fa;
    border-color: #ddd;
}

#btnBlack {
    background-color: #343a40;
    color: white;
    border-color: #222;
}

#btnWhite:hover {
    background-color: #e2e6ea;
    color: #333;
}

#btnBlack:hover {
    background-color: #495057;
    color: #fff;
}

#btnWhite:active {
    background-color: #e2e6ea;
    transform: scale(0.98);
}

#btnBlack:active {
    background-color: #495057;
    transform: scale(0.98);
}

.txt_2{
    font-size: 20px;
    color:rgb(17, 95, 173);
    text-align: justify; 
}
h1 {
    font-size: 40px;
        color:rgb(0, 0, 0);
    }
/* Estilos para h1 en modales */
.modal-header h1 {
    color: rgb(0, 0, 0); 
}

.conteiner {
        display: flex;
        justify-content: center;
        align-items: center;
        text-align: justify;
    }

    .content-ajustes {
        display: flex;
        flex-direction: column;
        justify-content: center; 
        align-items: center; 
        width: 40%; 
        text-align: center; 
        margin: 0 auto; 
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
<div class="conteiner">
    <div class="content-ajustes">
    <h1 style="color: blue;">Ajustes de Apariencia</h1>
        <br>
        <p class="txt_2">Selecciona el fondo que prefieras para personalizar la apariencia de la página según tu gusto. Puedes elegir entre un fondo blanco para un diseño claro o un fondo negro para una experiencia más oscura y relajante para tus ojos.</p>
        <br><br>
        <button id="btnWhite" class="color-btn">Fondo Blanco</button>
        <button id="btnBlack" class="color-btn">Fondo Negro</button>
    </div>
</div>
    <script>
    // Obtener los botones
    const btnWhite = document.getElementById('btnWhite');
    const btnBlack = document.getElementById('btnBlack');

    // Función para cambiar el fondo a blanco
    btnWhite.addEventListener('click', () => {
        localStorage.setItem('fondo', 'blanco'); 
        document.body.style.backgroundColor = 'white'; 
    });

    // Función para cambiar el fondo a negro
    btnBlack.addEventListener('click', () => {
        localStorage.setItem('fondo', 'negro'); 
        document.body.style.backgroundColor = 'black'; 
    });

    // Verificar el color de fondo al cargar la página
    window.addEventListener('load', () => {
        const fondo = localStorage.getItem('fondo'); 
        if (fondo) {
            document.body.style.backgroundColor = fondo === 'blanco' ? 'white' : 'black'; 
        }
    });
</script>
<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>
