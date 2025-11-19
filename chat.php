<?php
session_name("session_usuario");
session_start();
if (!isset($_SESSION['id'])) {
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

$usuario_id = isset($_GET['usuario_id']) ? $_GET['usuario_id'] : 0;
$usuario_nombre = "";

// Obtener el nombre del usuario con el que se está chateando
$sql = "SELECT nombre FROM usuario WHERE id = $usuario_id";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $usuario_nombre = $row['nombre'];
} else {
    echo "Usuario no encontrado.";
    exit();
}

// Verificar si ya existe un chat entre los dos usuarios
$sql_chat_check = "SELECT id FROM chats WHERE (id_usuario_1 = ? AND id_usuario_2 = ?) OR (id_usuario_1 = ? AND id_usuario_2 = ?)";
$stmt_check = $conn->prepare($sql_chat_check);
$stmt_check->bind_param("iiii", $_SESSION['id'], $usuario_id, $usuario_id, $_SESSION['id']);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

// Si no existe un chat, crear uno
if ($result_check->num_rows == 0) {
    $sql_create_chat = "INSERT INTO chats (id_usuario_1, id_usuario_2) VALUES (?, ?)";
    $stmt_create_chat = $conn->prepare($sql_create_chat);
    $stmt_create_chat->bind_param("ii", $_SESSION['id'], $usuario_id);
    $stmt_create_chat->execute();
}

// Guardar el mensaje cuando se envíe el formulario
// Lógica para editar un mensaje
if (isset($_POST['accion']) && $_POST['accion'] == 'editar' && isset($_POST['mensaje_id']) && isset($_POST['mensaje'])) {
    $mensaje_id = $_POST['mensaje_id'];
    $nuevo_mensaje = $_POST['mensaje'];

    // Verificar que el mensaje existe y pertenece al usuario actual
    $sql_check_message = "SELECT id FROM mensaje WHERE id = ? AND id_emisor = ?";
    $stmt_check = $conn->prepare($sql_check_message);
    $stmt_check->bind_param("ii", $mensaje_id, $_SESSION['id']);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        // Si el mensaje existe y pertenece al usuario, actualizarlo
        $update_sql = "UPDATE mensaje SET mensaje = ? WHERE id = ? AND id_emisor = ?";
        $stmt_update = $conn->prepare($update_sql);
        $stmt_update->bind_param("sii", $nuevo_mensaje, $mensaje_id, $_SESSION['id']);
        if ($stmt_update->execute()) {
            // Redirigir después de la actualización
            header("Location: chat.php?usuario_id=" . $usuario_id);
            exit();
        } else {
            echo "<p>Error al editar el mensaje: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>Este mensaje no existe o no pertenece a tu cuenta.</p>";
    }
}

// Verificar si es una solicitud POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mensaje'])) {
    $mensaje = $_POST['mensaje'];
    $id_emisor = $_SESSION['id'];
    $id_receptor = $_GET['usuario_id']; // Obtener el usuario_id desde la URL
 // Validar longitud máxima (ejemplo: 200 caracteres)
    if (strlen($mensaje) > 200) {
        echo "<script>alert('El mensaje no puede exceder 500 caracteres. Actual: " . strlen($mensaje) . "');</script>";
        exit();
    }
    
    // Validar que no esté vacío
    if (trim($mensaje) === '') {
        echo "<script>alert('El mensaje no puede estar vacío.');</script>";
        exit();
    }
    // Insertar el mensaje en la base de datos
    $insert_sql = "INSERT INTO mensaje (id_emisor, id_receptor, mensaje) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("iis", $id_emisor, $id_receptor, $mensaje);
    if ($stmt->execute()) {
        // Redirigir después de insertar el mensaje
        header("Location: chat.php?usuario_id=" . $id_receptor);
        exit(); // Asegurarse de que el script se detenga después de la redirección
    } else {
        echo "Error al enviar el mensaje: " . $conn->error;
    }
}

// Lógica para editar un mensaje
if (isset($_POST['accion']) && isset($_POST['mensaje_id']) && $_POST['accion'] == 'editar') {
    $mensaje_id = $_POST['mensaje_id'];
    $nuevo_mensaje = $_POST['mensaje'];

    // Actualizar el mensaje en la base de datos
    $update_sql = "UPDATE mensaje SET mensaje = ? WHERE id = ? AND id_emisor = ?";
    $stmt_update = $conn->prepare($update_sql);
    $stmt_update->bind_param("sii", $nuevo_mensaje, $mensaje_id, $_SESSION['id']);
    if ($stmt_update->execute()) {
        // Redirigir para recargar la página y mostrar el mensaje actualizado
        header("Location: chat.php?usuario_id=" . $usuario_id);
        exit();
    } else {
        echo "<p>Error al editar el mensaje: " . $conn->error . "</p>";
    }
}

// --- PAGINACIÓN DE MENSAJES ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Contar total de mensajes entre los dos usuarios
$sql_count = "SELECT COUNT(*) AS total FROM mensaje 
              WHERE (id_emisor = ? AND id_receptor = ?) 
                 OR (id_emisor = ? AND id_receptor = ?)";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("iiii", $_SESSION['id'], $usuario_id, $usuario_id, $_SESSION['id']);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_rows = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Obtener los mensajes paginados entre el usuario actual y el receptor
$sql_messages = "SELECT m.id, m.mensaje, m.fecha, u.nombre AS emisor_nombre 
                 FROM mensaje m 
                 JOIN usuario u ON m.id_emisor = u.id 
                 WHERE (m.id_emisor = ? AND m.id_receptor = ?) 
                    OR (m.id_emisor = ? AND m.id_receptor = ?) 
                 ORDER BY m.fecha DESC
                 LIMIT ? OFFSET ?";
$stmt_messages = $conn->prepare($sql_messages);
$stmt_messages->bind_param("iiiiii", $_SESSION['id'], $usuario_id, $usuario_id, $_SESSION['id'], $limit, $offset);
$stmt_messages->execute();
$messages_result = $stmt_messages->get_result();

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat con <?php echo $usuario_nombre; ?></title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script></style>
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_mensajes.css">
    <style>
     

/* Estilos Generales */
body {
    font-family: 'Arial', sans-serif;
    background-color: #f1f1f1;
    margin: 0;
    padding: 0;
}


.edit-form {
    margin-top: 10px;
    display: flex;
    flex-direction: column;
}

/* Formulario del mensaje */
textarea {
    width: 100%;
    height: 100px;
    padding: 10px;
    font-size: 14px;
    border-radius: 5px;
    border: 1px solid #ccc;
    margin-bottom: 15px;
    resize: none;
}

select {
    padding: 8px;
    margin: 5px 0;
    font-size: 14px;
    border-radius: 5px;
    border: 1px solid #ccc;
}

textarea[name="nuevo_mensaje"] {
    font-size: 14px;
}
.page-link {
    margin: 0 5px;
    text-decoration: none;
    color: #007bff;
}
.page-link[style*="font-weight:bold;"] {
    color: #000;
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
<br><br>
<div class="chat-container">
   <div class="messages">
        <?php
        if ($messages_result->num_rows > 0) {
            while ($message = $messages_result->fetch_assoc()) {
                echo "<div class='message'>";
                // Solo mostrar el botón de editar si el mensaje fue enviado por el usuario actual
                if ($message['emisor_nombre'] == $_SESSION['nombre']) {
                    echo "<div class='message-header'>
                            <button type='button' class='btn-edit-msg' data-message-id='" . $message['id'] . "' data-message-content='" . addslashes($message['mensaje']) . "'>
                                <i class='fas fa-pencil-alt'></i>
                            </button>
                            <strong>" . $message['emisor_nombre'] . ":</strong>
                          </div>";
                } else {
                    echo "<div class='message-header'>
                            <strong>" . $message['emisor_nombre'] . ":</strong>
                          </div>";
                }
                echo "<p>" . $message['mensaje'] . "</p>";
                echo "<p><em>" . $message['fecha'] . "</em></p>";
                echo "</div>";
            }
        } else {
            echo "<p>No hay mensajes aún.</p>";
        }
        ?>
    <!-- PAGINACIÓN DE MENSAJES -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination" style="text-align:center; margin:20px;">
        <?php if ($page > 1): ?>
            <a href="chat.php?usuario_id=<?php echo $usuario_id; ?>&page=<?php echo $page - 1; ?>" class="page-link">&laquo; Anterior</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="chat.php?usuario_id=<?php echo $usuario_id; ?>&page=<?php echo $i; ?>" class="page-link" style="<?php if ($i == $page) echo 'font-weight:bold;'; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
            <a href="chat.php?usuario_id=<?php echo $usuario_id; ?>&page=<?php echo $page + 1; ?>" class="page-link">Siguiente &raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

 <!-- Modal para enviar mensaje -->
 <button id="openSendMessageModalBtn" class="btn-msg">Enviar Mensaje</button>

<div id="sendMessageModal" class="modal_message">
    <div class="modal-content">
        <span class="close-btn" id="closeSendMessageModalBtn">&times;</span>
        <h3>Enviar Mensaje</h3>
        <form id="sendMessageForm" method="POST"  required action="chat.php?usuario_id=<?php echo $usuario_id; ?>">
            <textarea name="mensaje"  maxlength="200" id="sendMensaje" required placeholder="Escribe tu mensaje aquí..."></textarea><br>
            <button type="submit" class="btn-send-msg">Enviar</button>
        </form>
    </div>
</div>

<!-- Modal para editar mensaje -->
<div id="editMessageModal" class="modal_message">
    <div class="modal-content">
        <span class="close-btn" id="closeEditMessageModalBtn">&times;</span>
        <h3 id="editModalTitle">Editar Mensaje</h3>
        <form id="editMessageForm" method="POST" action="chat.php?usuario_id=<?php echo $usuario_id; ?>">
    <textarea name="mensaje" id="editMensaje" maxlength="200" required placeholder="Escribe tu mensaje aquí..."></textarea><br>
    <input type="hidden" name="mensaje_id" id="editMensajeId" /> 
    <input type="hidden" name="accion" value="editar" /> 
    <button type="submit" class="button-edit-msg">Actualizar</button>
</form>

    </div>
</div>

</div>
<script>
document.getElementById("openSendMessageModalBtn").onclick = function() {
    document.getElementById("sendMessageModal").style.display = "flex";  
}

// Asegurarse de que el modal no se abra automáticamente al cargar la página.
document.getElementById("sendMessageModal").style.display = "none";  
document.getElementById("editMessageModal").style.display = "none"; 
document.getElementById("closeSendMessageModalBtn").onclick = function() {
    document.getElementById("sendMessageModal").style.display = "none";
}
// Asegúrate de que el modal solo se muestra si no es una recarga de página.
window.onload = function() {
    // Verificar si una condición específica es verdadera para abrir el modal
    var modal = document.getElementById("sendMessageModal");

    // Si la página se recarga, el modal no se debe abrir automáticamente
    if (window.location.search.indexOf("messageSent=true") === -1) {
        modal.style.display = "none";
    }
};


// Botón para abrir el modal de edición
document.querySelectorAll('.btn-edit-msg').forEach(button => {
    button.addEventListener('click', function(event) {
        event.preventDefault();
        
        // Obtener el id del mensaje y el contenido del mensaje (solo el texto, sin nombre ni fecha)
        var mensajeId = this.getAttribute('data-message-id');
        var mensajeContenido = this.getAttribute('data-message-content'); 

        // Abrir el modal de edición
        var modal = document.getElementById("editMessageModal");
        var mensajeInput = document.getElementById("editMensaje");
        var mensajeIdInput = document.getElementById("editMensajeId");
        var modalTitle = document.getElementById("editModalTitle");

        // Mostrar el modal y preparar para la edición
        modal.style.display = "flex";
        modalTitle.textContent = "Editar Mensaje";  
        mensajeInput.value = mensajeContenido;  
        mensajeIdInput.value = mensajeId;  
    });
});

// Cerrar el modal de edición
document.getElementById("closeEditMessageModalBtn").onclick = function() {
    document.getElementById("editMessageModal").style.display = "none"; 
}

// Cerrar el modal si se hace clic fuera del contenido del modal
window.onclick = function(event) {
    if (event.target == document.getElementById("sendMessageModal")) {
        document.getElementById("sendMessageModal").style.display = "none";  
    }
    if (event.target == document.getElementById("editMessageModal")) {
        document.getElementById("editMessageModal").style.display = "none"; 
    }
}

// Asegurarse de que el formulario de enviar mensaje no se envíe dos veces
document.getElementById("sendMessageForm").onsubmit = function() {
    this.querySelector('button-edit-msg').disabled = true;
    document.getElementById("sendMessageModal").style.display = "none";  
};

// Asegurarse de que el formulario de editar mensaje no se envíe dos veces
document.getElementById("editMessageForm").onsubmit = function() {
    this.querySelector('button-edit-msg').disabled = true;
    document.getElementById("editMessageModal").style.display = "none"; 
};

// Script para manejar los modales y las acciones de editar
// Botón para abrir el modal de edición
document.querySelectorAll('.btn-edit-msg').forEach(button => {
    button.addEventListener('click', function(event) {
        event.preventDefault();
        
        var mensajeId = this.getAttribute('data-message-id');
        var mensajeContenido = this.getAttribute('data-message-content'); 

        // Abrir el modal de edición
        var modal = document.getElementById("editMessageModal");
        var mensajeInput = document.getElementById("editMensaje");
        var mensajeIdInput = document.getElementById("editMensajeId");
        var modalTitle = document.getElementById("editModalTitle");

        modal.style.display = "flex";
        modalTitle.textContent = "Editar Mensaje"; 
        mensajeInput.value = mensajeContenido; 
        mensajeIdInput.value = mensajeId;
    });
});



document.getElementById("closeEditMessageModalBtn").onclick = function() {
    document.getElementById("editMessageModal").style.display = "none";
};
</script>
<script>
    // Verificar el color de fondo al cargar la página
    window.addEventListener('load', () => {
        const fondo = localStorage.getItem('fondo'); // Obtener la preferencia guardada
        if (fondo) {
            document.body.style.backgroundColor = fondo === 'blanco' ? 'white' : 'black'; 
        }
    });
</script>
<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>