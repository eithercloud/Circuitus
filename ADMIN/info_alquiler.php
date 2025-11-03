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

// Contar total de alquileres (con filtro si aplica)
$totalSql = "SELECT COUNT(*) AS total FROM alquiler";
if ($search !== "") {
    $totalSql .= " WHERE id LIKE '%$search%' OR id_componente LIKE '%$search%' OR id_alquilador LIKE '%$search%'";
}
$totalQuery = $conn->query($totalSql);
$totalAlquileres = $totalQuery->fetch_assoc()['total'];
$totalPaginas = ceil($totalAlquileres / $limite);

// Consultar alquileres con límite y filtro
$sql = "SELECT * FROM alquiler";
if ($search !== "") {
    $sql .= " WHERE id LIKE '%$search%' OR id_componente LIKE '%$search%' OR id_alquilador LIKE '%$search%'";
}
$sql .= " ORDER BY id DESC LIMIT $inicio, $limite";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Alquileres Registrados</title>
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

        /* Buscador de página */
        .buscar-pagina { margin-top: 15px; text-align: center; }
        .buscar-pagina input { padding: 6px; width: 60px; text-align: center; border: 1px solid #007bff; border-radius: 5px; }
        .buscar-pagina button { padding: 6px 12px; border: none; border-radius: 5px; background: #007bff; color: white; cursor: pointer; }
/* Buscador */
.buscador { margin-bottom: 15px; text-align: left; }
.buscador input[type="text"] { padding: 6px; width: 200px; border: 1px solid #007bff; border-radius: 5px; }
.buscador button { padding: 6px 12px; border: none; border-radius: 5px; background: #007bff; color: white; cursor: pointer; }
    
     /* Boton Panel Admin */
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
<h2>Alquileres Registrados en Circuitus</h2>
<!-- Buscador -->
<div class="buscador">
    <form method="get" action="">
        <input type="text" name="search" placeholder="Buscar por ID, componente o alquilador" value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Buscar</button>
    </form>
</div>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Componente</th>
            <th>Alquilador</th>
            <th>Fecha Inicio</th>
            <th>Fecha Fin</th>
            <th>Costo Total</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><a href="info_componentes.php?id=<?= $row['id_componente'] ?>"><?= $row['id_componente'] ?></a></td>
                    <td><a href="info_usuario.php?id=<?= $row['id_alquilador'] ?>"><?= $row['id_alquilador'] ?></a></td>
                    <td><?= $row['fecha_inicio'] ?></td>
                    <td><?= $row['fecha_fin'] ?></td>
                    <td>$<?= number_format($row['costo_total'], 2) ?></td>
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
            <tr><td colspan="7">No hay registros de alquiler</td></tr>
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
</body>
</html>
