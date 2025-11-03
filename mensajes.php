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

// --- PAGINACIÓN DE MENSAJES ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 1;
$offset = ($page - 1) * $limit;

// Contar total de chats para paginación
$sql_count = "SELECT COUNT(*) AS total FROM chats WHERE id_usuario_1 = ? OR id_usuario_2 = ?";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("ii", $_SESSION['id'], $_SESSION['id']);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_rows = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Consulta para obtener los chats en los que el usuario está involucrado y los datos adicionales del contacto
$sql = "SELECT DISTINCT 
                CASE 
                    WHEN id_usuario_1 = ? THEN id_usuario_2
                    ELSE id_usuario_1
                END AS id_contacto,
                u.nombre AS contacto_nombre,
                u.apellido AS contacto_apellido,
                u.correo AS contacto_correo,
                u.fecha_registro AS contacto_fecha_registro,
                u.ubicacion AS contacto_ubicacion,
                u.escuela AS contacto_escuela,
                u.semestre AS contacto_semestre,
                u.telefono AS contacto_telefono
        FROM chats c
        JOIN usuario u ON u.id = 
            CASE 
                WHEN c.id_usuario_1 = ? THEN c.id_usuario_2
                ELSE c.id_usuario_1
            END
        WHERE c.id_usuario_1 = ? OR c.id_usuario_2 = ?
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiiii", $_SESSION['id'], $_SESSION['id'], $_SESSION['id'], $_SESSION['id'], $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$chats = [];
while ($row = $result->fetch_assoc()) {
    $chats[] = $row;
}
if (isset($_GET['buscar_usuario']) && strlen(trim($_GET['buscar_usuario'])) > 0) {
    $busqueda = '%' . trim($_GET['buscar_usuario']) . '%';
    $sql_buscar = "SELECT id, nombre, apellido, correo FROM usuario WHERE (nombre LIKE ? OR correo LIKE ?) AND id != ?";
    $stmt_buscar = $conn->prepare($sql_buscar);
    $stmt_buscar->bind_param("ssi", $busqueda, $busqueda, $_SESSION['id']);
    $stmt_buscar->execute();
    $result_buscar = $stmt_buscar->get_result();

    echo '<div class="container_chats"><h3>Resultados de búsqueda:</h3>';
    if ($result_buscar->num_rows > 0) {
        echo '<ul class="chat-list">';
        while ($user = $result_buscar->fetch_assoc()) {
            echo '<li class="chat-item">';
            echo '<a href="chat.php?usuario_id=' . $user['id'] . '" class="chat-link">';
            echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) . ' (' . htmlspecialchars($user['correo']) . ')';
            echo '</a>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="no-chats">No se encontraron usuarios.</p>';
    }
    echo '</div>';
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes - Circuitus</title>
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
        .modal-content-ver-chat {
    margin: 0 auto; 
    top: 50%; 
    transform: translateY(-50%); 
    overflow-y: auto; 
    background-color: white;
    width: 80%;
    max-width: 70%;
    padding: 20px;
    border-radius: 10px;
    position: relative;
    overflow-y: auto; 
    max-height: 100vh;
}
.page-link {
    margin: 0 5px;
    text-decoration: none;
    color: #007bff;
}
.page-link[style*="font-weight:bold;"] {
    color: #000;
}
/* Formulario de búsqueda de usuario */
.form-buscar-usuario {
    margin: 20px auto;
    text-align: center;
}

.form-buscar-usuario input[type="text"] {
    width: 300px;
    padding: 8px 12px;
    border: 1px solid #ccc;
    border-radius: 20px;
    font-size: 16px;
    margin-right: 10px;
    transition: border-color 0.2s;
}

.form-buscar-usuario input[type="text"]:focus {
    border-color: #007bff;
    outline: none;
}

.form-buscar-usuario button {
    padding: 8px 20px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 20px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.2s;
}

.form-buscar-usuario button:hover {
    background-color: #0056b3;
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


<!-- Modal de Ver Usuario -->

<div id="modalVerChat" style="display: none;">
    <div class="modal-content-ver-chat">
        <span class="close-btn" id="closeModalVerChat">&times;</span>
        <div class="modal-header">
                <h1>Perfil del Usuario</h1>
        </div>
        <div class="modal-body">
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Nombre:</strong>
                    <p id="contactoNombre"></p>
                </div>
                <div class="profile-info-item">
                    <strong>Apellidos:</strong>
                    <p id="contactoApellido"></p>
                </div>
            </div>
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Correo:</strong>
                    <p id="contactoCorreo"></p>
                </div>
                <div class="profile-info-item">
                    <strong>Fecha de Registro:</strong>
                    <p id="contactoFechaRegistro"></p>
                </div>
            </div>
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Ubicación:</strong>
                    <p id="contactoUbicacion"></p>
                </div>
                <div class="profile-info-item">
                    <strong>Escuela:</strong>
                    <p id="contactoEscuela"></p>
                </div>
            </div>
            <div class="profile-info-row">
                <div class="profile-info-item">
                    <strong>Semestre:</strong>
                    <p id="contactoSemestre"></p>
                </div>
                <div class="profile-info-item">
                    <strong>Teléfono:</strong>
                    <p id="contactoTelefono"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chats -->
<div class="container_chats">
    <h2>Mis Chats</h2>
    <?php if (count($chats) > 0): ?>
        <ul class="chat-list">
            <?php foreach ($chats as $chat): ?>
                <li class="chat-item">
                    <a href="chat.php?usuario_id=<?php echo $chat['id_contacto']; ?>" class="chat-link"><?php echo $chat['contacto_nombre']; ?></a>
                    <!-- Botón WhatsApp -->
                    <?php if (!empty($chat['contacto_telefono'])): ?>
                        <a href="https://wa.me/<?php echo preg_replace('/\D/', '', $chat['contacto_telefono']); ?>" 
                           target="_blank" 
                           class="whatsapp-btn" 
                           title="Contactar por WhatsApp">
                            <i class="fab fa-whatsapp"></i> Whatsapp
                        </a>
                        <a href="#" class="VerUsuarioChat" 
    data-id="<?php echo $chat['id_contacto']; ?>" 
    data-nombre="<?php echo $chat['contacto_nombre']; ?>" 
    data-apellido="<?php echo $chat['contacto_apellido']; ?>" 
    data-correo="<?php echo $chat['contacto_correo']; ?>" 
    data-fecha_registro="<?php echo $chat['contacto_fecha_registro']; ?>" 
    data-ubicacion="<?php echo $chat['contacto_ubicacion']; ?>" 
    data-escuela="<?php echo $chat['contacto_escuela']; ?>" 
    data-semestre="<?php echo $chat['contacto_semestre']; ?>" 
    data-telefono="<?php echo $chat['contacto_telefono']; ?>">
    <i class="fas fa-eye"></i> Ver
</a>

                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="no-chats">No tienes chats iniciados.</p>
    <?php endif; ?>
    
    <!-- PAGINACIÓN DE MENSAJES -->
  <?php if ($total_pages > 1): ?>
<div class="pagination" style="text-align:center; margin:20px;">
    <?php if ($page > 1): ?>
        <a href="mensajes.php?page=<?php echo $page - 1; ?>" class="page-link">&laquo; Anterior</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="mensajes.php?page=<?php echo $i; ?>" class="page-link" style="<?php if ($i == $page) echo 'font-weight:bold;'; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
    <?php if ($page < $total_pages): ?>
        <a href="mensajes.php?page=<?php echo $page + 1; ?>" class="page-link">Siguiente &raquo;</a>
    <?php endif; ?>
</div>
<?php endif; ?>
<form method="GET" action="mensajes.php" class="form-buscar-usuario">
    <input type="text" name="buscar_usuario" placeholder="Buscar usuario por nombre o correo" value="<?php echo isset($_GET['buscar_usuario']) ? htmlspecialchars($_GET['buscar_usuario']) : ''; ?>">
    <button type="submit">Buscar</button>
</form>

</div>

<script>
    // Verificar el color de fondo al cargar la página
    window.addEventListener('load', () => {
        const fondo = localStorage.getItem('fondo'); // Obtener la preferencia guardada
        if (fondo) {
            document.body.style.backgroundColor = fondo === 'blanco' ? 'white' : 'black'; 
        }
    });
</script>
<script>
    // Verificar el color de fondo al cargar la página
    window.addEventListener('load', () => {
        const fondo = localStorage.getItem('fondo'); 
        if (fondo) {
            document.body.style.backgroundColor = fondo === 'blanco' ? 'white' : 'black'; 
        }
    });
</script>
<script>
 const modalVerChat = document.getElementById('modalVerChat');
const closeModalVerChat = document.getElementById('closeModalVerChat');
const btnVerUsuarioChat = document.querySelectorAll('.VerUsuarioChat');  

// Función para abrir un modal
function openModal(modal) {
    modal.style.display = 'block';
}

// Función para cerrar un modal
function closeModal(modal) {
    modal.style.display = 'none';
}

// Evento para abrir el modal al hacer clic en "Ver"
btnVerUsuarioChat.forEach(btn => {
    btn.addEventListener('click', (event) => {
        const contactoId = event.target.getAttribute('data-id');
        const contactoNombre = event.target.getAttribute('data-nombre');
        const contactoApellido = event.target.getAttribute('data-apellido');
        const contactoCorreo = event.target.getAttribute('data-correo');
        const contactoFechaRegistro = event.target.getAttribute('data-fecha_registro');
        const contactoUbicacion = event.target.getAttribute('data-ubicacion');
        const contactoEscuela = event.target.getAttribute('data-escuela');
        const contactoSemestre = event.target.getAttribute('data-semestre');
        const contactoTelefono = event.target.getAttribute('data-telefono');

        // Asignar los valores al modal
        document.getElementById('contactoNombre').innerText = contactoNombre;
        document.getElementById('contactoApellido').innerText = contactoApellido;
        document.getElementById('contactoCorreo').innerText = contactoCorreo;
        document.getElementById('contactoFechaRegistro').innerText = contactoFechaRegistro;
        document.getElementById('contactoUbicacion').innerText = contactoUbicacion;
        document.getElementById('contactoEscuela').innerText = contactoEscuela;
        document.getElementById('contactoSemestre').innerText = contactoSemestre;
        document.getElementById('contactoTelefono').innerText = contactoTelefono;

        openModal(modalVerChat);
    });
});

// Evento para cerrar el modal al hacer clic en el botón de cierre "X"
closeModalVerChat.addEventListener('click', () => {
    closeModal(modalVerChat);
});

// Cerrar el modal si el usuario hace clic fuera de él
window.addEventListener('click', (event) => {
    if (event.target === modalVerChat) {
        closeModal(modalVerChat);
    }
});


</script>
<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>

