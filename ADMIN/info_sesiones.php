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

// Contar total de sesiones (con filtro si aplica)
$totalSql = "SELECT COUNT(*) AS total FROM sesiones s JOIN usuario u ON s.id_usuario = u.id";
if ($search !== "") {
    $totalSql .= " WHERE u.nombre LIKE '%$search%' OR s.ip LIKE '%$search%' OR s.dispositivo LIKE '%$search%'";
}
$totalQuery = $conn->query($totalSql);
$totalSesiones = $totalQuery->fetch_assoc()['total'];
$totalPaginas = ceil($totalSesiones / $limite);

// Consultar sesiones con límite y filtro
$sql = "SELECT s.*, u.nombre AS usuario_nombre 
        FROM sesiones s 
        JOIN usuario u ON s.id_usuario = u.id";
if ($search !== "") {
    $sql .= " WHERE u.nombre LIKE '%$search%' OR s.ip LIKE '%$search%' OR s.dispositivo LIKE '%$search%'";
}
$sql .= " ORDER BY s.fecha_inicio DESC LIMIT $inicio, $limite";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Sesiones</title>
     <!-- Font Awesome CDN -->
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
        .btn-modal_des { padding: 5px 10px; border: none; border-radius: 5px; background-color: #17a2b8; color: white; cursor: pointer; font-size: 13px; }

        .modal_des { display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }

        .modal_des-content { background-color: #000000ff; margin: 10% auto; padding: 20px; border-radius: 8px; width: 50%; position: relative; color: white; }

        .close_des { color: #aaa; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close_des:hover { color: #fff; }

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
        .buscador { margin-bottom: 15px; text-align: left; }
        .buscador input[type="text"] { padding: 6px; width: 250px; border: 1px solid #007bff; border-radius: 5px; }
        .buscador button { padding: 6px 12px; border: none; border-radius: 5px; background: #007bff; color: white; cursor: pointer; }

        /* Buscador página */
        .buscar-pagina { margin-top: 15px; text-align: center; }
        .buscar-pagina input { padding: 6px; width: 60px; text-align: center; border: 1px solid #007bff; border-radius: 5px; }
        .buscar-pagina button { padding: 6px 12px; border: none; border-radius: 5px; background: #007bff; color: white; cursor: pointer; }

        /* Botón Dashboard */
        .btn-dashboard {
            display: inline-block;
            background-color: #81baf8ff;
            color: white;
            font-size: 16px;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 20px;
        }
        .btn-dashboard:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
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
<h2>Historial de Sesiones</h2>

<!-- Buscador -->
<div class="buscador">
    <form method="get" action="">
        <input type="text" name="search" placeholder="Buscar por usuario, IP o dispositivo" value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Buscar</button>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>Usuario</th>
            <th>Inicio</th>
            <th>Fin</th>
            <th>IP</th>
            <th>Dispositivo</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['usuario_nombre']) ?></td>
                    <td><?= $row['fecha_inicio'] ?></td>
                    <td><?= $row['fecha_fin'] ?? 'Sesión activa' ?></td>
                    <td><?= $row['ip'] ?></td>
                    <td>
                        <button class="btn-modal_des" onclick="openModal('modal_sesion<?= $row['id'] ?>')">Ver</button>
                        <div id="modal_sesion<?= $row['id'] ?>" class="modal_des">
                            <div class="modal_des-content">
                                <span class="close_des" onclick="closeModal('modal_sesion<?= $row['id'] ?>')">&times;</span>
                                <h3>Dispositivo</h3>
                                <p><b>Dispositivo:</b> <?= $row['dispositivo'] ?></p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="dropdown_btn">
                            <button class="dropbtn">Acciones</button>
                            <div class="dropdown_btn-content">
                                <a href="info_usuario.php?id=<?= $row['id_usuario'] ?>">Usuarios</a>
                                <a href="info_componentes.php?id=<?= $row['id_usuario'] ?>">Componentes</a>
                                <a href="info_alquiler.php?id=<?= $row['id_usuario'] ?>">Alquileres</a>
                                <a href="info_reseña.php?id=<?= $row['id_usuario'] ?>">Reseñas</a>
                                <a href="info_pagos.php?id=<?= $row['id_usuario'] ?>">Pagos</a>
                                <a href="info_contacto.php?id=<?= $row['id_usuario'] ?>">Contacto</a>
                                 <a href="info_sesiones.php?id=<?= $row['id'] ?>">Sesiones</a>
                                <a href="info_administrador.php?id=<?= $row['id_usuario'] ?>">Administradores</a>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="6">No hay sesiones registradas</td></tr>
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
function openModal(id) {
    document.getElementById(id).style.display = "block";
}
function closeModal(id) {
    document.getElementById(id).style.display = "none";
}
</script>

</body>
</html>
