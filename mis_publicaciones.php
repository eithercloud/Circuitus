<?php
session_name("session_usuario");
session_start();

// Verificar si el usuario ha iniciado sesión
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

// --- PAGINACIÓN DE PUBLICACIONES ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Recuperar el total de publicaciones del usuario logueado
$id_propietario = $_SESSION['id'];
$sql_count = "SELECT COUNT(*) AS total FROM componente WHERE id_propietario = ?";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("i", $id_propietario);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_rows = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Recuperar las publicaciones del usuario logueado con paginación
$sql = "SELECT c.*, a.fecha_inicio, a.fecha_fin, a.costo_total 
        FROM componente c 
        LEFT JOIN alquiler a ON c.id = a.id_componente
        WHERE c.id_propietario = ?
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $id_propietario, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Publicaciones - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_mensajes.css">
    <style>
        .modalImg {
    display: none;  
    position: fixed;  
    z-index: 9999;  
    left: 0;
    top: 0;
    width: 100%; 
    height: 100%;  
    background-color: rgba(0, 0, 0, 0.7); 
    justify-content: center; 
    align-items: center;  
    overflow: hidden;
}

/* El contenido de la imagen */
.modalImg .modal-content {
    max-width: 90%;  
    max-height: 80%;  
    margin: auto;
    display: block;
    border-radius: 10px;  
}

/* El botón de cerrar */
.modalImg .close-btn {
    color: white;
    font-size: 40px;
    font-weight: bold;
    position: absolute;
    top: 20px;
    right: 30px;
    background: none;
    border: none;
    cursor: pointer;
}

/* El título del modal */
#modalCaption {
    text-align: center;
    color: white;
    padding: 10px;
    font-size: 20px;
    font-weight: bold;
    text-transform: uppercase;
    margin-top: 10px;
}

/* Estilo para hacer la tabla responsiva */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch; 
}
        #modalDescripcion {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); 
    z-index: 1000;
    justify-content: center;
    align-items: center;
    overflow: auto; 
}

   body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .container {
            max-width: 100%;
            margin: 50px auto;
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
        }
        .table-responsive {
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        th, td {
            text-align: center;
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        td img {
            max-width: 100px;
            border-radius: 5px;
        }
        select {
            padding: 5px;
            background-color: #f8f9fa;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .stars {
            color: gold;
        }
        .action-buttons {
            display: flex;
            justify-content: space-between;
        }
        .action-buttons button {
            margin-top: 5px;
        }
        .verDescripcion {
    font-size: 16px;
    padding: 5px 12px;
    background-color: rgb(119, 183, 252);
    border: none;
    transition: background-color 0.3s ease, transform 0.2s ease;
}

.verDescripcion:hover {
    background-color: rgb(110, 153, 199);
    transform: scale(1.1); 
}

        /* Ajustes para pantallas pequeñas */
        @media (max-width: 768px) {
            .verDescripcion {
    font-size: 10px;
    padding: 4px 10px;
 
}

            table th, table td {
        font-size: 12px; 
    }

   
        }
        
   .txt_alert {
        font-size: 20px;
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
</head>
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
<!-- Modal de Imagen Publicación -->
<div id="modalImg" class="modalImg">
    <span class="close-btn" id="closeModalImg">&times;</span>
    <img class="modal-content" id="modalImgContent">
    <div id="modalCaption"></div>
</div>

<!-- Modal Ver Descripción-->
<div id="modalDescripcion" style="display: none;">
    <div class="modal-content">
        <span class="close-btn" id="closeModalDescripcion">&times;</span>
        <div class="modal-header">
        <h1 style="text-align: center;">Descripción</h1>
        </div>
        <div class="modal-body">
            
        </div>
    </div>
</div>

<div class="container">
    <h2>Tus publicaciones</h2>

    <!-- Contenedor de la tabla responsiva -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Precio Diario</th>
                    <th>Cantidad</th>
                    <th>Imagen</th>
                    <th>Fecha de Inicio del Alquiler</th>
                    <th>Fecha de Fin del Alquiler</th>
                    <th>Costo Total</th>
                    <th>Calificación</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
              if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Obtener la calificación promedio para cada componente
        $id_componente = $row['id'];
        $sql_calificacion = "SELECT AVG(calificacion) AS calificacion_promedio FROM reseña WHERE id_componente = '$id_componente'";
        $result_calificacion = $conn->query($sql_calificacion);
        $row_calificacion = $result_calificacion->fetch_assoc();
        $calificacion_promedio = $row_calificacion['calificacion_promedio'];

        // Si el precio diario se ha actualizado, recalcular el costo total
        if ($row['fecha_inicio'] && $row['fecha_fin'] && $row['precio_diario']) {
            $fecha_inicio = new DateTime($row['fecha_inicio']);
            $fecha_fin = new DateTime($row['fecha_fin']);
            $diferencia_dias = $fecha_inicio->diff($fecha_fin)->days;

            // Recalcular el costo total
            $nuevo_costo_total = $diferencia_dias * $row['precio_diario'];

            // Verificar si el costo total se debe actualizar en la base de datos
            if ($row['costo_total'] != $nuevo_costo_total) {
                // Actualizar el costo total en la base de datos
                $sql_update_costo = "UPDATE alquiler SET costo_total = '$nuevo_costo_total' WHERE id_componente = '$id_componente'";
                $conn->query($sql_update_costo);
                $row['costo_total'] = $nuevo_costo_total; 
            }
        }

        // Mostrar las publicaciones
        echo "<tr>
        <td>" . $row['nombre'] . "</td>
        <td>" . $row['tipo'] . "</td>
        <td><button class='btn btn-info verDescripcion' data-descripcion='" . htmlspecialchars($row['descripcion'], ENT_QUOTES) . "'>Descripción</button></td>
        <td>" . $row['estado'] . "</td>
        <td>" . $row['precio_diario'] . "</td>
        <td>" . $row['cantidad'] . "</td>";                        

        if ($row['imagen']) {
            echo "<td><img src='" . $row['imagen'] . "' width='100' class='imageModalTrigger'></td>";
        } else {
            echo "<td>No disponible</td>";
        }
        
        if ($row['fecha_inicio'] && $row['fecha_fin']) {
            echo "<td>" . $row['fecha_inicio'] . "</td>
            <td>" . $row['fecha_fin'] . "</td>
            <td>" . $row['costo_total'] . " MXN</td>";
        } else {
            echo "<td colspan='3'>Este componente aún no tiene un alquiler registrado.</td>";
        }

        echo "<td>";
        if ($calificacion_promedio) {
            $calificacion_redondeada = round($calificacion_promedio);
            for ($i = 1; $i <= 5; $i++) {
                if ($i <= $calificacion_redondeada) {
                    echo "<span>&#9733;</span>";  // Estrella llena
                } else {
                    echo "<span>&#9734;</span>";  // Estrella vacía
                }
            }
        } else {
            echo "No hay calificaciones";
        }
        echo "</td>";

        echo "<td>
        <form id='form_borrar_" . $row['id'] . "' action='acciones_publicacion.php' method='POST'>
            <select name='accion' onchange='redirigir(this.value, " . $row['id'] . ")'>
                <option value=''>Selecciona una acción</option>
                <option value='ver_" . $row['id'] . "'>Ver</option>
                <option value='editar_" . $row['id'] . "'>Editar</option>
                <option value='borrar_" . $row['id'] . "'>Borrar</option>
            </select>
            <input type='hidden' name='id_componente' value='" . $row['id'] . "'>
        </form>
        </td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
} else {
    echo "<p class='txt_alert'>No tienes publicaciones.</p>";
}
?>
<!-- PAGINACIÓN -->
<?php if ($total_pages > 1): ?>
<div class="pagination" style="text-align:center; margin:20px;">
    <?php if ($page > 1): ?>
        <a href="mis_publicaciones.php?page=<?php echo $page - 1; ?>" class="page-link">&laquo; Anterior</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="mis_publicaciones.php?page=<?php echo $i; ?>" class="page-link" style="<?php if ($i == $page) echo 'font-weight:bold;'; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
    <?php if ($page < $total_pages): ?>
        <a href="mis_publicaciones.php?page=<?php echo $page + 1; ?>" class="page-link">Siguiente &raquo;</a>
    <?php endif; ?>
</div>
<?php endif; ?>
    
<script>
    function redirigir(accion, id_componente) {
        if (accion === 'editar_' + id_componente) {
            window.location.href = 'editar_publicacion.php?id_componente=' + id_componente;
        } else if (accion === 'borrar_' + id_componente) {
            var confirmacion = confirm('¿Estás seguro de que deseas eliminar este componente?');
            if (confirmacion) {
                document.getElementById('form_borrar_' + id_componente).submit();
            }
        } else if (accion === 'ver_' + id_componente) {
            window.location.href = 'publicacion.php?id=' + id_componente; 
        } else {
            document.forms[0].submit();  
        }
    }
</script>

 <script>
    
// Variables de los modales
const modalDescripcion = document.getElementById('modalDescripcion');
const closeVerDescripcion = document.getElementById('closeModalDescripcion');
const modalBody = modalDescripcion.querySelector('.modal-body');

// Obtener todos los botones "Ver Descripción"
const botonesVerDescripcion = document.querySelectorAll('.verDescripcion');

// Recorrer cada botón y agregar el evento
botonesVerDescripcion.forEach((boton) => {
    boton.onclick = function(event) {
        event.preventDefault();
        const descripcion = boton.getAttribute('data-descripcion');  
        modalBody.innerHTML = descripcion;  
        modalDescripcion.style.display = 'flex';  
    };
});

// Cerrar el modal "Ver Descripción"
closeVerDescripcion.onclick = function() {
    modalDescripcion.style.display = 'none';
}

// Cerrar el modal si se hace clic fuera de su contenido
window.onclick = function(event) {
    if (event.target == modalDescripcion) {
        modalDescripcion.style.display = 'none';
    }
}
</script>
<script>
    // Obtener los elementos del modal y la imagen
var modal = document.getElementById('modalImg');
var modalImage = document.getElementById('modalImgContent');
var modalCaption = document.getElementById('modalCaption');
var closeBtn = document.getElementById('closeModalImg');

// Obtener todas las imágenes con la clase 'imageModalTrigger'
var imageModalTriggers = document.querySelectorAll('.imageModalTrigger');

// Para cada imagen, añadir un evento de clic
imageModalTriggers.forEach(function(image) {
    image.onclick = function() {
        modal.style.display = "flex"; 
        modalImage.src = this.src;  
        modalCaption.innerHTML = this.alt;  
    }
});

// Cuando se haga clic en el botón de cerrar, cerrar el modal
closeBtn.onclick = function() {
    modal.style.display = "none";  
}

// Cerrar el modal si se hace clic fuera de la imagen
window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = "none"; 
    }
}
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
<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</div>
</body>
</html>