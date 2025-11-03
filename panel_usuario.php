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

// Paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Obtener el valor de búsqueda (si existe)
$search_term = isset($_POST['search_term']) ? $_POST['search_term'] : '';
$precio_min = isset($_POST['precio_min']) ? $_POST['precio_min'] : 0;
$precio_max = isset($_POST['precio_max']) ? $_POST['precio_max'] : 10000;

// Consulta SQL para contar el total de componentes filtrados
$sql_count = "SELECT COUNT(*) AS total FROM componente WHERE (nombre LIKE ? OR tipo LIKE ?) AND precio_diario BETWEEN ? AND ?";
$stmt_count = $conn->prepare($sql_count);
$search_param = "%" . $search_term . "%";
$stmt_count->bind_param("ssii", $search_param, $search_param, $precio_min, $precio_max);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$total_rows = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Consulta SQL para obtener las publicaciones filtradas y paginadas
$sql = "SELECT id, nombre, tipo, descripcion, estado, precio_diario, disponibilidad, imagen 
        FROM componente 
        WHERE (nombre LIKE ? OR tipo LIKE ?) 
        AND precio_diario BETWEEN ? AND ?
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssiiii", $search_param, $search_param, $precio_min, $precio_max, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

// Consulta SQL para obtener las calificaciones promedio de cada componente
$sql_calificaciones = "SELECT c.id, AVG(r.calificacion) AS calificacion_promedio, COUNT(r.id) AS numero_reseñas
                       FROM componente c 
                       LEFT JOIN reseña r ON c.id = r.id_componente 
                       GROUP BY c.id";
$calificaciones_result = $conn->query($sql_calificaciones);
// Crear un array de calificaciones y el número de reseñas para cada componente
$calificaciones = [];
while ($row = $calificaciones_result->fetch_assoc()) {
    $calificaciones[$row['id']] = [
        'calificacion_promedio' => $row['calificacion_promedio'],
        'numero_reseñas' => $row['numero_reseñas']
    ];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de usuario - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_panel_usuario.css">
    <style>
/* Estilo cuando la pantalla es menor de 900px */
@media (max-width: 900px) {
    #modalPerfil {
        width: 100%; 
        height: 100%; 
        top: 0; 
        left: 0; 
        position: fixed;
        margin: 0;
    }
    .modal-content {
        width: 100%; 
        height: 100%; 
        border-radius: 0; 
        padding: 20px;
        overflow-y: auto; 
    }
    .modal-header, .modal-body {
        padding: 10px; 
    }
    .profile-info-row {
        display: block; 
    }
    .profile-info-item {
        width: 100%;
        margin-bottom: 15px; 
    }
}
@media (max-width: 1024px) {
    .profile-info-item p {
        font-size: 20px; 
    }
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
<!-- Formulario de búsqueda por nombre, tipo y precio -->
<div class="container_busqueda">
  <div class="search-section">
    <form method="POST" action="" class="search-form">
        <input type="text" name="search_term" placeholder="Buscar por nombre o tipo" value="<?php echo $search_term; ?>">
        <button type="submit">Buscar</button>
    </form>
  </div>
  <div class="price-section">
    <form method="POST" action="" class="price-form">
        <label class="label-price-form" for="precio_min">Precio Mínimo:</label>
        <input type="number" name="precio_min" id="precio_min" value="<?php echo $precio_min; ?>" min="0" step="0.01">
        <label class="label-price-form" for="precio_max">Precio Máximo:</label>
        <input type="number" name="precio_max" id="precio_max" value="<?php echo $precio_max; ?>" min="0" step="0.01">
        <button type="submit">Filtrar por Precio</button>
    </form>
  </div>
  <button type="button" id="limpiar_busqueda" class="btn btn-secondary">Limpiar Búsqueda</button>
</div>

<div class="container_publicaciones">
<?php
if ($result->num_rows > 0) {
    $counter = 0;
    while ($row = $result->fetch_assoc()) {
        $calificacion_promedio = isset($calificaciones[$row['id']]) ? $calificaciones[$row['id']]['calificacion_promedio'] : 0;
        $numero_reseñas = isset($calificaciones[$row['id']]) ? $calificaciones[$row['id']]['numero_reseñas'] : 0;

        if ($counter % 3 == 0) {
            echo "<div class='row'>";
        }

        echo "<a href='publicacion.php?id=" . $row['id'] . "' class='publication-card'>";

        if (!empty($row['imagen'])) {
            echo "<div class='col'>";
            echo "<img src='" . $row['imagen'] . "' alt='Imagen' class='publication-img'>";
            echo "</div>";
        }

        echo "<div><span class='txt_publi_1'>" . $row['nombre'] . "</span></div>";
        echo "<p class='txt_publi_5'>Calificación: " . number_format($calificacion_promedio, 1) . " estrellas</p>";
        echo "<p class='txt_publi_5'>" . $numero_reseñas . " reseña(s)</p>";
        echo "<p class='txt_publi_5'>Precio Diario: $" . number_format($row['precio_diario'], 2) . "</p>";
        echo "</a>";

        $counter++;

        if ($counter % 3 == 0) {
            echo "</div>";
        }
    }

    if ($counter % 3 != 0) {
        echo "</div>";
    }
} else {
    echo "<p>No hay resultados para su búsqueda.</p>";
}
?>
</div>

<!-- Paginación -->
<?php if ($total_pages > 1): ?>
<div class="pagination" style="text-align:center; margin:20px;">
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>" class="page-link">&laquo; Anterior</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>" class="page-link" style="<?php if ($i == $page) echo 'font-weight:bold;'; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>" class="page-link">Siguiente &raquo;</a>
    <?php endif; ?>
</div>
<?php endif; ?>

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
<script>
// Verificar el color de fondo al cargar la página
window.addEventListener('load', () => {
    const fondo = localStorage.getItem('fondo'); 
    if (fondo) {
        const h1Elements = document.querySelectorAll('h1');
        const strongElements = document.querySelectorAll('strong');
        const closeBtnElements = document.querySelectorAll('.close-btn'); 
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
        } else {
            document.body.style.backgroundColor = 'black'; 
            document.body.style.color = 'white'; 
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
                closeBtn.style.color = 'white'; 
            });
        }
    }
});
</script>
<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_panel_usuario.js"></script>
</body>
</html>