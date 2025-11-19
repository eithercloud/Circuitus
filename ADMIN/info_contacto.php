<?php
session_name("session_admin");
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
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

// Parámetro de búsqueda
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : "";

// Paginación
$limite = 10; 
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
$inicio = ($pagina - 1) * $limite;

// Contar total de contactos (con filtro si aplica)
$totalSql = "SELECT COUNT(*) AS total FROM contacto";
if ($search !== "") {
    $totalSql .= " WHERE id LIKE '%$search%' OR id_usuario LIKE '%$search%' OR mensaje LIKE '%$search%' OR archivo LIKE '%$search%'";
}
$totalQuery = $conn->query($totalSql);
$totalContactos = $totalQuery->fetch_assoc()['total'];
$totalPaginas = ceil($totalContactos / $limite);

// Consultar contactos con límite y filtro
$sql = "SELECT * FROM contacto";
if ($search !== "") {
    $sql .= " WHERE id LIKE '%$search%' OR id_usuario LIKE '%$search%' OR mensaje LIKE '%$search%' OR archivo LIKE '%$search%'";
}
$sql .= " ORDER BY id DESC LIMIT $inicio, $limite";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Contactos Registrados</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../CSS/css_panel_usuario.css?v=1.0">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; overflow-x: scroll; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }

        /* Botón modal */
        .btn-modal_des { padding: 5px 10px; border: none; border-radius: 5px; background-color: #17a2b8; color: white; cursor: pointer; font-size: 13px; transition: 0.3s; }
        .btn-modal_des:hover { background-color: #138496; }

        .modal_des { display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }

        .modal_des-content { background-color: #ffffff; margin: 10% auto; padding: 20px; border-radius: 8px; width: 50%; position: relative; max-height: 80vh; overflow-y: auto; }

        .close_des { color: #aaa; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close_des:hover { color: black; }

        /* Botón desplegable */
        .dropdown_btn { position: relative; display: inline-block; }
        .dropbtn { background-color: #007bff; color: white; padding: 10px 16px; border: none; border-radius: 6px; cursor: pointer; }
        .dropdown_btn-content { display: none; position: absolute; background-color: #f9f9f9; min-width: 120px; box-shadow: 0px 8px 16px rgba(0,0,0,0.2); border-radius: 6px; z-index: 1; }
        .dropdown_btn-content a { color: black; padding: 10px 14px; text-decoration: none; display: block; font-size: 14px; }
        .dropdown_btn-content a:hover { background-color: #ddd; }
        .dropdown_btn:hover .dropdown_btn-content { display: block; }
        .dropdown_btn:hover .dropbtn { background-color: #0056b3; }

        /* Paginación */
        .paginacion { margin-top: 20px; text-align: center; }
        .paginacion a, .paginacion span { padding: 8px 12px; margin: 0 3px; border: 1px solid #007bff; border-radius: 5px; color: #007bff; text-decoration: none; }
        .paginacion a.active, .paginacion span.active { background: #007bff; color: white; font-weight: bold; }
        .paginacion a.disabled { color: #aaa; border-color: #ccc; pointer-events: none; }

        /* Buscador */
        .buscar-pagina { margin-top: 15px; text-align: center; }
        .buscar-pagina input { padding: 6px; width: 60px; text-align: center; border: 1px solid #007bff; border-radius: 5px; }
        .buscar-pagina button { padding: 6px 12px; border: none; border-radius: 5px; background: #007bff; color: white; cursor: pointer; }

        .buscador { margin-bottom: 15px; text-align: left; }
        .buscador input[type="text"] { padding: 6px; width: 250px; border: 1px solid #007bff; border-radius: 5px; }
        .buscador button { padding: 6px 12px; border: none; border-radius: 5px; background: #007bff; color: white; cursor: pointer; }

        .btn-dashboard { display: inline-block; background-color: #81baf8ff; color: white; font-size: 16px; font-weight: 600; padding: 12px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; margin-top: 20px; }
        .btn-dashboard:hover { background-color: #0056b3; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2); }

        /* Modal para archivos */
        .modal_archivo { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.6); }
        .modal_archivo-content { background-color: #ffffff; margin: 5% auto; padding: 20px; border-radius: 8px; width: 80%; max-width: 900px; position: relative; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3); }
        .close_archivo { color: #aaa; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer; transition: color 0.3s ease; }
        .close_archivo:hover { color: black; }

        .archivo-container { margin-top: 20px; text-align: center; max-height: 600px; overflow: auto; }
        .archivo-container img { max-width: 100%; max-height: 550px; border-radius: 5px; }
        .archivo-container iframe { width: 100%; height: 550px; border: 1px solid #ddd; border-radius: 5px; }
        .archivo-container .archivo-texto { background: #f5f5f5; padding: 20px; text-align: left; border-radius: 5px; max-height: 550px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word; font-family: 'Courier New', monospace; font-size: 13px; }
        .archivo-no-soportado { padding: 40px; color: #666; font-size: 16px; }

        .btn-ver-archivo, .btn-descargar-archivo { padding: 5px 10px; margin: 0 3px; border: none; border-radius: 5px; background-color: #28a745; color: white; text-decoration: none; cursor: pointer; font-size: 12px; }
        .btn-ver-archivo:hover, .btn-descargar-archivo:hover { background-color: #218838; }
        .sin-archivo { color: #999; font-size: 12px; }
    </style>
</head>
<body>
<div class="container_1">
    <header class="header">
    <div class="header-left">
        <a href="panel_admin.php" style="text-decoration: none; color: inherit;">
    <p class="txt_1">Circuitus</p>
</a>
        </div>
        <div class="header-right">
            <!-- Menú de opciones principales -->
            <nav class="main-menu">
                <ul id="menuList">
                    <li><a href="logout_admin.php">Cerrar Sesion</a></li>
                    
                </ul>
            </nav>
        </div>
    </header>
</div>
<h2>Contactos Registrados en Circuitus</h2>
<!-- Buscador -->
<div class="buscador">
    <form method="get" action="">
        <input type="text" name="search" placeholder="Buscar por ID, usuario, mensaje o archivo" value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Buscar</button>
    </form>
</div>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Usuario</th>
            <th>Mensaje</th>
            <th>Archivo</th>
            <th>Fecha Envío</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                    <td><?php echo htmlspecialchars($row['id_usuario']); ?></td>
                    <td>
                        <button class="btn-modal_des" onclick="openModal('modal_msg<?= $row['id'] ?>')">Ver</button>
                        <div id="modal_msg<?= $row['id'] ?>" class="modal_des">
                            <div class="modal_des-content">
                                <span class="close_des" onclick="closeModal('modal_msg<?= $row['id'] ?>')">&times;</span>
                                <h3>Mensaje de Contacto</h3>
                                <p><?= htmlspecialchars($row['mensaje']) ?></p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php 
                        $archivo = isset($row['archivo']) ? $row['archivo'] : '';
                        $ruta = __DIR__ . '/../contacto_archivos/' . $archivo;
                        if (!empty($archivo) && file_exists($ruta)): ?>
                            <button class="btn-ver-archivo" onclick="openArchivoModal('modal_archivo<?= $row['id'] ?>', <?= $row['id'] ?>)">Ver Archivo</button>
                            <a href="download_contacto.php?id=<?php echo (int)$row['id']; ?>&dl=1" class="btn-descargar-archivo">Descargar</a>
                            
                            <!-- Modal para visualizar archivo -->
                            <div id="modal_archivo<?= $row['id'] ?>" class="modal_archivo">
                                <div class="modal_archivo-content">
                                    <span class="close_archivo" onclick="closeArchivoModal('modal_archivo<?= $row['id'] ?>')">&times;</span>
                                    <h3>Archivo: <?= htmlspecialchars(basename($archivo)) ?></h3>
                                    <div id="archivo-container<?= $row['id'] ?>" class="archivo-container">
                                        <p>Cargando archivo...</p>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="sin-archivo">Sin archivo</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['fecha_envio']); ?></td>
                    <td>
                        <div class="dropdown_btn">
                            <button class="dropbtn">Acciones</button>
                            <div class="dropdown_btn-content">
                                <a href="info_usuario.php?id=<?= $row['id'] ?>">Usuarios</a>
                                <a href="info_componentes.php?id=<?= $row['id'] ?>">Componentes</a>
                                <a href="info_alquiler.php?id=<?= $row['id'] ?>">Alquileres</a>
                                <a href="info_reseña.php?id=<?= $row['id'] ?>">Reseñas</a>
                                <a href="info_pagos.php?id=<?= $row['id'] ?>">Pagos</a>
                                <a href="info_contacto.php?id=<?= $row['id'] ?>">Contacto</a>
                                <a href="info_sesiones.php?id=<?= $row['id'] ?>">Sesiones</a>
                                <a href="info_administrador.php?id=<?= $row['id'] ?>">Administradores</a>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="6">No hay contactos registrados</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- Paginación -->
<div class="paginacion">
    <?php if ($pagina > 1): ?>
        <a href="?pagina=<?= $pagina - 1 ?>">Anterior</a>
    <?php else: ?>
        <a class="disabled">Anterior</a>
    <?php endif; ?>

    <span class="active">Página <?= $pagina ?> de <?= $totalPaginas ?></span>

    <?php if ($pagina < $totalPaginas): ?>
        <a href="?pagina=<?= $pagina + 1 ?>">Siguiente</a>
    <?php else: ?>
        <a class="disabled">Siguiente</a>
    <?php endif; ?>
</div>

<!-- Buscador de página -->
<div class="buscar-pagina">
    <form method="get" action="">
        <label for="pagina">Ir a página:</label>
        <input type="number" name="pagina" id="pagina" min="1" max="<?= $totalPaginas ?>" required>
        <button type="submit">Ir</button>
    </form>
</div>

<a href="panel_admin.php" class="btn-dashboard">Volver a Dashboard</a>
<script>
// Funciones para modales de mensajes
function openModal(id) {
    document.getElementById(id).style.display = "block";
}

function closeModal(id) {
    document.getElementById(id).style.display = "none";
}
</script>
<script>
// Funciones para modales de archivos
function openArchivoModal(modalId, idContacto) {
    const modal = document.getElementById(modalId);
    const container = document.getElementById('archivo-container' + idContacto);
    
    fetch('get_archivo.php?id=' + idContacto)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const archivo = data.archivo;
                const extension = archivo.split('.').pop().toLowerCase();
                
                container.innerHTML = '';
                
                if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(extension)) {
                    const img = document.createElement('img');
                    img.src = '../contacto_archivos/' + archivo;
                    img.alt = 'Imagen';
                    img.onerror = function() {
                        container.innerHTML = '<p class="archivo-no-soportado">Error al cargar la imagen.</p>';
                    };
                    container.appendChild(img);
                }
                else if (extension === 'pdf') {
                    const iframe = document.createElement('iframe');
                    iframe.src = '../contacto_archivos/' + archivo;
                    container.appendChild(iframe);
                }
                else if (['txt', 'md', 'json', 'xml', 'csv'].includes(extension)) {
                    fetch('../contacto_archivos/' + archivo)
                        .then(res => res.text())
                        .then(text => {
                            const pre = document.createElement('div');
                            pre.className = 'archivo-texto';
                            pre.textContent = text;
                            container.appendChild(pre);
                        })
                        .catch(() => {
                            container.innerHTML = '<p class="archivo-no-soportado">Error al cargar el archivo de texto.</p>';
                        });
                }
                else {
                    container.innerHTML = '<p class="archivo-no-soportado">Tipo de archivo no soportado para vista previa.<br>Descarga el archivo para verlo.</p>';
                }
            } else {
                container.innerHTML = '<p class="archivo-no-soportado">Error: ' + data.message + '</p>';
            }
        })
        .catch(error => {
            container.innerHTML = '<p class="archivo-no-soportado">Error al cargar el archivo.</p>';
            console.error('Error:', error);
        });
    
    modal.style.display = 'block';
}

function closeArchivoModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}
// Cerrar modales al hacer clic fuera
window.onclick = function(event) {
    if (event.target.classList.contains('modal_des')) {
        event.target.style.display = "none";
    }
    if (event.target.classList.contains('modal_archivo')) {
        event.target.style.display = "none";
    }
}

function getExtensionFromFilename(filename) {
    return filename.split('.').pop();
}


</script>

</body>
</html>
