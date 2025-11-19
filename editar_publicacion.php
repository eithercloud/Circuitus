<?php
session_name("session_usuario");
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['id'])) {
    // Si no ha iniciado sesión, redirigir a la página de login
    header('Location: login.php');
    exit();
}

// Verificar si 'id_componente' está presente en la URL
if (isset($_GET['id_componente'])) {
    $id_componente = $_GET['id_componente'];  
} else {
    echo "<script>alert('Componente no encontrado.');</script>";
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

// Obtener los datos del componente para prellenar el formulario
$sql = "SELECT * FROM componente WHERE id = '$id_componente'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    // Solo permitir la edición si el componente pertenece al usuario logueado
    if ($row['id_propietario'] == $_SESSION['id']) {
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Publicacion - Circuitus</title>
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

/* Estilo de las etiquetas */
form label {
    padding-top: 3px;
    font-size: 18px;
    font-weight: bold;
}

/* Espaciado en los campos de entrada */
input, textarea, select {
    margin-bottom: 10px;
}

/* Estilo de los campos de entrada */
form input, form select, form textarea {
    padding: 10px;
    font-size: 16px;
    border: 1px solid #ddd;
    border-radius: 5px;
    width: 100%;
    box-sizing: border-box; 
}

/* Estilo para el botón de envío */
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
                <div class="btn-container">
                <button type="submit" class="btn_modal_perfil"><p>Guardar Cambios</p></button>
                </div>
            </form>
        </div>
    </div>
</div>
<h2 id="titulo-publicar">Editar Componente Electrónico</h2>

<form action="actualizar_publicacion.php" method="POST" enctype="multipart/form-data" class="form-container" id="publicacionForm">
    <input type="hidden" name="id_componente" value="<?php echo $row['id']; ?>">

    <label for="nombre">Nombre del Componente:</label>
    <input type="text" id="nombre" name="nombre" value="<?php echo $row['nombre']; ?>" required maxlength="30">

    <label for="tipo">Tipo del Componente:</label>
    <input type="text" id="tipo" name="tipo" value="<?php echo $row['tipo']; ?>" required maxlength="30">

    <label for="descripcion">Descripción:</label>
    <textarea id="descripcion" name="descripcion" rows="4" required maxlength="300"><?php echo $row['descripcion']; ?></textarea>

    <label for="estado">Estado del Componente:</label>
    <select id="estado" name="estado" required>
        <option value="Nuevo" <?php echo $row['estado'] == 'Nuevo' ? 'selected' : ''; ?>>Nuevo</option>
        <option value="Usado" <?php echo $row['estado'] == 'Usado' ? 'selected' : ''; ?>>Usado</option>
        <option value="Defectuoso" <?php echo $row['estado'] == 'Defectuoso' ? 'selected' : ''; ?>>Defectuoso</option>
    </select>

    <label for="precio_diario">Precio Diario de Alquiler:</label>
    <input type="number" id="precio_diario" name="precio_diario" value="<?php echo $row['precio_diario']; ?>" required min="1" max="99999">

    <label for="cantidad">Cantidad Disponible:</label>
<input type="number" id="cantidad" name="cantidad" min="1" value="<?php echo $row['cantidad']; ?>" required min="1" max="999">

    <label for="imagen">Imagen:</label>
    <input type="file" id="imagen" name="imagen" required>

    <label for="fecha_inicio">Fecha de Inicio:</label>
    <input type="datetime-local" id="fecha_inicio" name="fecha_inicio" value="<?php echo $row['fecha_inicio']; ?>" required>

    <label for="fecha_fin">Fecha de Fin:</label>
    <input type="datetime-local" id="fecha_fin" name="fecha_fin" value="<?php echo $row['fecha_fin']; ?>" required>

    <input type="submit" value="Actualizar Componente">
</form>

<?php
    } else {
        echo "<script>alert('No tienes permiso para editar este componente.');</script>";
    }
} else {
    echo "<script>alert('Componente no encontrado.');</script>";
}

$conn->close();
?>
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

const descTextarea = document.getElementById('descripcion');
const descCharCount = document.getElementById('descCharCount');
const fechaInicio = document.getElementById('fecha_inicio');
const fechaFin = document.getElementById('fecha_fin');
const fechaError = document.getElementById('fechaError');

// Contador de caracteres en descripción
descTextarea.addEventListener('input', function() {
    descCharCount.textContent = this.value.length + '/1000 caracteres';
    if (this.value.length >= 900) {
        descCharCount.style.color = 'red';
    } else {
        descCharCount.style.color = 'gray';
    }
});

// Validar que fecha_fin sea posterior a fecha_inicio
fechaFin.addEventListener('change', function() {
    if (fechaInicio.value && fechaFin.value) {
        const inicio = new Date(fechaInicio.value);
        const fin = new Date(fechaFin.value);
        
        if (fin <= inicio) {
            fechaError.style.display = 'block';
            fechaFin.style.borderColor = 'red';
        } else {
            fechaError.style.display = 'none';
            fechaFin.style.borderColor = 'green';
        }
    }
});

fechaInicio.addEventListener('change', function() {
    if (fechaInicio.value && fechaFin.value) {
        const inicio = new Date(fechaInicio.value);
        const fin = new Date(fechaFin.value);
        
        if (fin <= inicio) {
            fechaError.style.display = 'block';
            fechaFin.style.borderColor = 'red';
        } else {
            fechaError.style.display = 'none';
            fechaFin.style.borderColor = 'green';
        }
    }
});

// Validación al enviar el formulario
document.getElementById('publicacionForm').addEventListener('submit', function(event) {
    // Validar descripción
    if (descTextarea.value.length > 1000) {
        event.preventDefault();
        alert('La descripción no puede exceder 1000 caracteres.');
        return;
    }
    
    // Validar fechas
    if (!fechaInicio.value || !fechaFin.value) {
        event.preventDefault();
        alert('Debes completar ambas fechas.');
        return;
    }
    
    const inicio = new Date(fechaInicio.value);
    const fin = new Date(fechaFin.value);
    
    if (fin <= inicio) {
        event.preventDefault();
        alert('La fecha de fin debe ser posterior a la fecha de inicio.');
        return;
    }
});
</script>

<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>
