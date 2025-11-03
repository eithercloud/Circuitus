<?php
// filepath: c:\xampp\htdocs\Circuitus\favoritos.php
session_name("session_usuario");
session_start();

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

$id_usuario = $_SESSION['id'];
$limit = 6;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Total favoritos
$sql_count = "SELECT COUNT(*) AS total FROM favoritos WHERE id_usuario = ?";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("i", $id_usuario);
$stmt_count->execute();
$total_fav = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = max(1, ceil($total_fav / $limit));

// Favoritos paginados
$sql = "SELECT c.* FROM favoritos f JOIN componente c ON f.id_componente = c.id WHERE f.id_usuario = ? LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $id_usuario, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$favoritos = [];
while ($row = $result->fetch_assoc()) {
    $favoritos[] = $row;
}
$conn->close();

// Función de paginación
function render_pagination($total_pages, $current_page) {
    if ($total_pages <= 1) return '';
    $html = '<div class="pagination">';
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    if ($end - $start < 4) {
        if ($start == 1) $end = min($total_pages, $start + 4);
        else if ($end == $total_pages) $start = max(1, $end - 4);
    }
    if ($current_page > 1) {
        $html .= '<a href="?page=' . ($current_page - 1) . '">&laquo; Anterior</a>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $current_page) ? 'active' : '';
        $html .= '<a href="?page=' . $i . '" class="' . $active . '">' . $i . '</a>';
    }
    if ($current_page < $total_pages) {
        $html .= '<a href="?page=' . ($current_page + 1) . '">Siguiente &raquo;</a>';
    }
    $html .= '</div>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Favoritos - Circuitus</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_panel_usuario.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; margin: 0; }
        .container { max-width: 900px; margin: 40px auto; background: #fff; border-radius: 10px; padding: 30px; box-shadow: 0 2px 8px #0002; }
        .fav-list { display: flex; flex-wrap: wrap; gap: 30px; justify-content: center; }
        .fav-item { background: #f9f9f9; border-radius: 8px; padding: 20px; min-width: 250px; box-shadow: 0 1px 4px #0001; text-align: center; }
        .fav-item h2 { margin: 0 0 10px 0; color: #333; font-size: 1.2em; }
        .fav-item p { margin: 5px 0; color: #555; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #007bff; text-decoration: none; }
        .btn-quitar { background: #dc3545; color: #fff; border: none; padding: 8px 18px; border-radius: 20px; cursor: pointer; margin-top: 10px; }
        .btn-quitar:hover { background: #b71c1c; transform: scale(1.03);}
        .pagination { text-align:center; margin:20px 0 30px 0; }
        .pagination a { display:inline-block; margin:0 3px; padding:6px 14px; border-radius:16px; background:#f1f1f1; color:#007bff; text-decoration:none; }
        .pagination a.active, .pagination a:hover { background:#007bff; color:#fff; }
    
        body {
            background-color: #f1f3f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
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
<div class="container">
    <a href="panel_usuario.php" class="back-link">&laquo; Volver al Panel</a>
    <h2>Mis Favoritos</h2>
   
    <?php if (count($favoritos) > 0): ?>
        <div class="fav-list">
            <?php foreach ($favoritos as $fav): ?>
              <div class="fav-item" id="fav-<?php echo $fav['id']; ?>">
                    <h2><?php echo htmlspecialchars($fav['nombre']); ?></h2>
                    <p><strong>Tipo:</strong> <?php echo htmlspecialchars($fav['tipo']); ?></p>
                    <p><strong>Estado:</strong> <?php echo htmlspecialchars($fav['estado']); ?></p>
                    <p><strong>Precio Diario:</strong> <?php echo htmlspecialchars($fav['precio_diario']); ?></p>
                    <a href="publicacion.php?id=<?php echo $fav['id']; ?>" class="btn-ir-publicacion" style="display:inline-block; margin-top:10px; background:#007bff; color:#fff; padding:8px 18px; border-radius:20px; text-decoration:none;">Ver publicación</a>
                    <button class="btn-quitar" data-id="<?php echo $fav['id']; ?>">Quitar de favoritos</button>
                </div>
            <?php endforeach; ?>
        </div>
        <?php echo render_pagination($total_pages, $page); ?>
    <?php else: ?>
        <p style="text-align:center;">No tienes componentes favoritos.</p>
    <?php endif; ?>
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

<script>
document.querySelectorAll('.btn-quitar').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        fetch('quitar_favorito.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id_componente=' + id
        })
        .then(res => res.text())
        .then(resp => {
            if (resp === 'ok') {
                document.getElementById('fav-' + id).remove();
            } else {
                alert('No se pudo quitar el favorito');
            }
        });
    });
});

// Verificar el color de fondo al cargar la página
window.addEventListener('load', () => {
    const fondo = localStorage.getItem('fondo'); 

    if (fondo) {
       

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
</body>
</html>