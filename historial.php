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

// --- PAGINACIÓN DE HISTORIAL ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Contar total de pagos para paginación
$sql_count = "SELECT COUNT(*) AS total FROM pagos";
$result_count = $conn->query($sql_count);
$total_rows = $result_count->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Consultar los pagos de la base de datos con paginación
$sql = "SELECT p.id_pago_mp, c.nombre AS nombre_componente, c.tipo, u.nombre AS nombre_usuario, u.correo, a.fecha_inicio, a.fecha_fin, p.email_comprador, p.monto, p.fecha_pago, p.estado
        FROM pagos p
        LEFT JOIN componente c ON p.id_publicacion = c.id
        LEFT JOIN usuario u ON p.id_usuario = u.id
        LEFT JOIN alquiler a ON c.id = a.id_componente
        ORDER BY p.fecha_pago DESC
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

// Cerrar la conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script></style>
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_mensajes.css">
    <style>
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
        <h2>Historial de Pagos</h2>
        <div class="table-responsive">
    
            <table class="table">
            <thead>
                    <tr>
                        <th>ID Pago</th>
                        <th>Nombre Publicación</th>
                        <th>Tipo</th>
                        <th>Publicado por</th>
                        <th>Email Propietario</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Fin</th>
                        <th>Email Comprador</th>
                        <th>Monto</th>
                        <th>Fecha de Pago</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id_pago_mp']) ?></td>
                            <td><?= htmlspecialchars($row['nombre_componente']) ?></td>
                            <td><?= htmlspecialchars($row['tipo']) ?></td>
                            <td><?= htmlspecialchars($row['nombre_usuario']) ?></td>
                            <td><?= htmlspecialchars($row['correo']) ?></td>
                            <td><?= htmlspecialchars($row['fecha_inicio']) ?></td>
                            <td><?= htmlspecialchars($row['fecha_fin']) ?></td>
                            <td><?= htmlspecialchars($row['email_comprador']) ?></td>
                            <td>$<?= number_format($row['monto'], 2) ?></td>
                            <td><?= htmlspecialchars($row['fecha_pago']) ?></td>
                            <td>
                                <span class="badge badge-<?= ($row['estado'] === 'approved') ? 'success' : 'danger' ?>">
                                    <?= strtoupper(htmlspecialchars($row['estado'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php if ($total_pages > 1): ?>
<div class="pagination" style="text-align:center; margin:20px;">
    <?php if ($page > 1): ?>
        <a href="historial.php?page=<?php echo $page - 1; ?>" class="page-link">&laquo; Anterior</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="historial.php?page=<?php echo $i; ?>" class="page-link" style="<?php if ($i == $page) echo 'font-weight:bold;'; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
    <?php if ($page < $total_pages): ?>
        <a href="historial.php?page=<?php echo $page + 1; ?>" class="page-link">Siguiente &raquo;</a>
    <?php endif; ?>
</div>
<?php endif; ?>
        <?php else: ?>
            <div class="alert alert-warning">No hay pagos registrados aún.</div>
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
