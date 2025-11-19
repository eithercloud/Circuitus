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

// Número total de usuarios
$sql_usuarios = "SELECT COUNT(*) AS total FROM usuario";
$total_usuarios = $conn->query($sql_usuarios)->fetch_assoc()['total'];

// Número total de publicaciones
$sql_publicaciones = "SELECT COUNT(*) AS total FROM componente";
$total_publicaciones = $conn->query($sql_publicaciones)->fetch_assoc()['total'];

// Usuarios nuevos en los últimos 7 días, 1 mes, 1 año
$sql_usuarios_7d = "SELECT COUNT(*) AS total FROM usuario WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
$usuarios_7d = $conn->query($sql_usuarios_7d)->fetch_assoc()['total'];
$sql_usuarios_1m = "SELECT COUNT(*) AS total FROM usuario WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
$usuarios_1m = $conn->query($sql_usuarios_1m)->fetch_assoc()['total'];
$sql_usuarios_1y = "SELECT COUNT(*) AS total FROM usuario WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
$usuarios_1y = $conn->query($sql_usuarios_1y)->fetch_assoc()['total'];

// Publicaciones nuevas en los últimos 7 días, 1 mes, 1 año (NO DISPONIBLE, no hay columna de fecha)
$publicaciones_7d = "N/D";
$publicaciones_1m = "N/D";
$publicaciones_1y = "N/D";

// Compras nuevas en los últimos 7 días, 1 mes, 1 año
$sql_compras_7d = "SELECT COUNT(*) AS total FROM pagos WHERE fecha_pago >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
$sql_compras_1m = "SELECT COUNT(*) AS total FROM pagos WHERE fecha_pago >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
$sql_compras_1y = "SELECT COUNT(*) AS total FROM pagos WHERE fecha_pago >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
$compras_7d = $conn->query($sql_compras_7d)->fetch_assoc()['total'];
$compras_1m = $conn->query($sql_compras_1m)->fetch_assoc()['total'];
$compras_1y = $conn->query($sql_compras_1y)->fetch_assoc()['total'];

// Reseñas nuevas en los últimos 7 días, 1 mes, 1 año
$sql_reseñas_7d = "SELECT COUNT(*) AS total FROM reseña WHERE fecha >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
$sql_reseñas_1m = "SELECT COUNT(*) AS total FROM reseña WHERE fecha >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
$sql_reseñas_1y = "SELECT COUNT(*) AS total FROM reseña WHERE fecha >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
$reseñas_7d = $conn->query($sql_reseñas_7d)->fetch_assoc()['total'];
$reseñas_1m = $conn->query($sql_reseñas_1m)->fetch_assoc()['total'];
$reseñas_1y = $conn->query($sql_reseñas_1y)->fetch_assoc()['total'];

// Actividad reciente (últimos 10 registros de pagos)
$sql_actividad = "SELECT p.*, u.nombre AS usuario_nombre, c.nombre AS componente_nombre 
                  FROM pagos p 
                  LEFT JOIN usuario u ON p.id_usuario = u.id 
                  LEFT JOIN componente c ON p.id_publicacion = c.id 
                  ORDER BY p.fecha_pago DESC LIMIT 10";
$actividad_result = $conn->query($sql_actividad);

// Tendencia de registros por día (últimos 7 días)
$sql_tendencia = "SELECT DATE(fecha_registro) as dia, COUNT(*) as cantidad 
                  FROM usuario 
                  WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  GROUP BY dia ORDER BY dia ASC";
$tendencia_result = $conn->query($sql_tendencia);

// Distribución de publicaciones por tipo
$sql_tipo = "SELECT tipo, COUNT(*) as cantidad FROM componente GROUP BY tipo";
$tipo_result = $conn->query($sql_tipo);

// Top 5 usuarios con más publicaciones
$sql_top_usuarios = "SELECT u.nombre, COUNT(c.id) as total 
                     FROM usuario u 
                     JOIN componente c ON u.id = c.id_propietario 
                     GROUP BY u.id 
                     ORDER BY total DESC LIMIT 5";
$top_usuarios_result = $conn->query($sql_top_usuarios);

// Top 5 componentes más rentados
$sql_top_componentes = "SELECT c.nombre, COUNT(a.id) as total 
                        FROM componente c 
                        JOIN alquiler a ON c.id = a.id_componente 
                        GROUP BY c.id 
                        ORDER BY total DESC LIMIT 5";
$top_componentes_result = $conn->query($sql_top_componentes);

$conn->close();

// Preparar datos para gráficos JS
$tendencia_data = [];
while ($row = $tendencia_result->fetch_assoc()) {
    $tendencia_data[] = $row;
}
$tipo_data = [];
while ($row = $tipo_result->fetch_assoc()) {
    $tipo_data[] = $row;
}
$top_usuarios_data = [];
while ($row = $top_usuarios_result->fetch_assoc()) {
    $top_usuarios_data[] = $row;
}
$top_componentes_data = [];
while ($row = $top_componentes_result->fetch_assoc()) {
    $top_componentes_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Circuitus</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7f7; margin: 0; }
        .dashboard-container { max-width: 1200px; margin: 40px auto; background: #fff; border-radius: 10px; padding: 30px; box-shadow: 0 2px 8px #0002; }
        h1 { text-align: center; color: #007bff; }
        .stats { display: flex; flex-wrap: wrap; justify-content: space-around; margin-bottom: 30px; }
        .stat-box { background: #f1f1f1; border-radius: 8px; padding: 20px 30px; margin: 10px; min-width: 220px; text-align: center; }
        .stat-box h2 { margin: 0 0 10px 0; color: #333; }
        .stat-box .stat { font-size: 2.2em; color: #007bff; }
        .stat-box .stat-detail { font-size: 14px; margin-top: 8px; color: #555; }
        .section { margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #007bff; color: #fff; }
        .charts-flex { display: flex; flex-wrap: wrap; gap: 40px; justify-content: space-between; }
        .chart-container { background: #f9f9f9; border-radius: 8px; padding: 20px; flex: 1 1 350px; min-width: 350px; }
    .form-buscar-admin {
    margin: 30px 0;
    text-align: center;
}
.form-buscar-admin input[type="text"] {
    width: 320px;
    padding: 10px 14px;
    border: 1px solid #ccc;
    border-radius: 20px;
    font-size: 16px;
    margin-right: 10px;
    transition: border-color 0.2s;
}
.form-buscar-admin input[type="text"]:focus {
    border-color: #007bff;
    outline: none;
}
.form-buscar-admin button {
    padding: 10px 28px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 20px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.2s;
}
.form-buscar-admin button:hover {
    background-color: #0056b3;
}
/* Botón lateral */
.sidebar-dropdown {
    position: fixed;
    left: 0;
    top: 50px;
    background-color: #007bff;
    color: white;
    border-radius: 0 8px 8px 0;
    padding: 10px 15px;
    cursor: pointer;
    z-index: 1000;
    transition: left 0.3s;
}

.sidebar-dropdown:hover {
    background-color: #0056b3;
    transform: scale(1.2); 
        transition: all 0.3s ease;
}

/* Contenedor de opciones */
.sidebar-menu {
    position: fixed;
    left: -200px; /* oculto al inicio */
    top: 0px;
    width: 200px;
    height: 100%;
    background-color: #f8f7f7ff;
    border-radius: 0 8px 8px 0;
    box-shadow: 2px 2px 8px #0002;
    padding: 15px;
    transition: left 0.3s;
    z-index: 999;
}

.sidebar-menu a {
    display: block;
    color: #333;
    text-decoration: none;
    margin: 30px 0;
    font-weight: 500;
    font-size: 140%;
    transition: all 0.3s ease;
    padding-left: 10px; 
}

.sidebar-menu a:hover {
    color: #007bff;
    transform: scale(1.2);       
    padding-left: 25px;         
}
/* Modo oscuro por defecto desactivado */
body.dark-mode {
    background-color: #121212;
    color: #f1f1f1;
}

body.dark-mode .dashboard-container {
    background-color: #1e1e1e;
}

body.dark-mode table {
    background-color: #1e1e1e;
}

body.dark-mode th {
    background-color: #007bff;
    color: white;
}

body.dark-mode td {
    border-bottom: 1px solid #333;
}

body.dark-mode .stat-box {
    background-color: #2a2a2a;
    color: #f1f1f1;
}

body.dark-mode .chart-container {
    background-color: #2a2a2a;
}

#darkModeToggle {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background-color: #007bff;
    color: white;
    border: none;
    padding: 12px 18px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
    z-index: 1000;
    transition: all 0.3s ease;
}

#darkModeToggle:hover {
    background-color: #0056b3;
}

/* Botón abrir modal */
.btn-admin-add {
  background: #fc3729ff;
  color: white;
  border: none;
  padding: 10px 18px;
  font-size: 16px;
  border-radius: 6px;
  cursor: pointer;
  transition: 0.3s;
}
.btn-admin-add:hover {
  background: #e90a0aff;
  transform: scale(1.05);
}

/* Modal fondo */
.modal-admin {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0; top: 0;
  width: 100%; height: 100%;
  background-color: rgba(0,0,0,0.5);
}

/* Contenido del modal */
.modal-admin-content {
  background: white;
  margin: 8% auto;
  padding: 20px;
  border-radius: 8px;
  width: 400px;
  position: relative;
  box-shadow: 0px 6px 12px rgba(0,0,0,0.3);
}

/* Botón cerrar */
.modal-admin-close {
  position: absolute;
  top: 10px; right: 15px;
  font-size: 28px;
  font-weight: bold;
  color: #333;
  cursor: pointer;
}
.modal-admin-close:hover {
  color: red;
}

/* Formulario */
.form-admin label {
  display: block;
  margin-top: 10px;
  font-weight: 600;
  color: #333;
}
.form-admin input {
  width: 100%;
  padding: 8px;
  margin-top: 5px;
  border: 1px solid #ccc;
  border-radius: 5px;
}
.btn-admin-submit {
  background: #007bff;
  color: white;
  border: none;
  padding: 10px 15px;
  margin-top: 15px;
  border-radius: 5px;
  cursor: pointer;
  width: 100%;
  transition: 0.3s;
}
.btn-admin-submit:hover {
  background: #0056b3;
}

    </style>
</head>
<body>
    <!-- Botón y menú -->
<div class="sidebar-dropdown" onclick="toggleSidebar()">☰ Menú</div>
<div class="sidebar-menu" id="sidebarMenu">
    <br><br><br><br>
        <a href="info_usuario.php">Usuarios</a>
        <a href="info_componentes.php">Componentes</a>
        <a href="info_alquiler.php">Alquileres</a>
        <a href="info_reseña.php">Reseñas</a>
        <a href="info_pagos.php">Pagos</a>
        <a href="info_contacto.php">Contacto</a>
          <a href="info_sesiones.php">Sesiones</a>
        <a href="info_administrador.php">Administrador</a>
    <a href="logout_admin.php">Cerrar sesión</a>
</div>
   
<div class="dashboard-container">
    <h1>Panel de Estadísticas - Circuitus</h1>
    
    <div class="stats">
        <div class="stat-box">
            <h2>Usuarios Totales</h2>
            <div class="stat"><?php echo $total_usuarios; ?></div>
            <div class="stat-detail">
                +7 días: <?php echo $usuarios_7d; ?> |
                +1 mes: <?php echo $usuarios_1m; ?> |
                +1 año: <?php echo $usuarios_1y; ?>
            </div>
        </div>
        <div class="stat-box">
            <h2>Publicaciones Totales</h2>
            <div class="stat"><?php echo $total_publicaciones; ?></div>
            <div class="stat-detail">
                +7 días: <?php echo $publicaciones_7d; ?> |
                +1 mes: <?php echo $publicaciones_1m; ?> |
                +1 año: <?php echo $publicaciones_1y; ?>
            </div>
        </div>
        <div class="stat-box">
            <h2>Compras Totales</h2>
            <div class="stat"><?php echo $compras_1y; ?></div>
            <div class="stat-detail">
                +7 días: <?php echo $compras_7d; ?> |
                +1 mes: <?php echo $compras_1m; ?> |
                +1 año: <?php echo $compras_1y; ?>
            </div>
        </div>
        <div class="stat-box">
            <h2>Reseñas Totales</h2>
            <div class="stat"><?php echo $reseñas_1y; ?></div>
            <div class="stat-detail">
                +7 días: <?php echo $reseñas_7d; ?> |
                +1 mes: <?php echo $reseñas_1m; ?> |
                +1 año: <?php echo $reseñas_1y; ?>
            </div>
        </div>
    </div>

    <div class="charts-flex">
        <div class="chart-container">
            <h3>Usuarios nuevos por día (últimos 7 días)</h3>
            <canvas id="usuariosTendencia"></canvas>
        </div>
        <div class="chart-container">
            <h3>Distribución de publicaciones por tipo</h3>
            <canvas id="publicacionesTipo"></canvas>
        </div>
    </div>
    <div class="charts-flex">
        <div class="chart-container">
            <h3>Top 5 usuarios con más publicaciones</h3>
            <canvas id="topUsuarios"></canvas>
        </div>
        <div class="chart-container">
            <h3>Top 5 componentes más rentados</h3>
            <canvas id="topComponentes"></canvas>
        </div>
    </div>
<button id="darkModeToggle">Modo Oscuro</button>
<br>
<!-- Botón para abrir modal -->
<button class="btn-admin-add" onclick="openModal('modalNuevoAdmin')">+ Nuevo Administrador</button>
   
</div>
<!-- Modal -->
<div id="modalNuevoAdmin" class="modal-admin">
  <div class="modal-admin-content">
    <span class="modal-admin-close" onclick="closeModal('modalNuevoAdmin')">&times;</span>
    <h2>Registrar Administrador</h2>
    <form action="registrar_admin.php" method="post" class="form-admin">
      <label for="nombre">Nombre:</label>
      <input type="text" name="nombre" id="nombre" maxlength="30" required>

      <label for="correo">Correo:</label>
      <input type="email" name="correo" id="correo" maxlength="25" required>

      <label for="contraseña">Contraseña:</label>
      <input type="password" name="contraseña" id="contraseña" maxlength="25" required>

      <button type="submit" class="btn-admin-submit">Registrar</button>
    </form>
  </div>
</div>
<script>
    let sidebarVisible = false;
function toggleSidebar() {
    const menu = document.getElementById('sidebarMenu');
    if (!sidebarVisible) {
        menu.style.left = '0';
    } else {
        menu.style.left = '-200px';
    }
    sidebarVisible = !sidebarVisible;
}
    // Usuarios nuevos por día
    const tendenciaData = <?php echo json_encode($tendencia_data); ?>;
    const tendenciaLabels = tendenciaData.map(d => d.dia);
    const tendenciaValues = tendenciaData.map(d => parseInt(d.cantidad));
    new Chart(document.getElementById('usuariosTendencia'), {
        type: 'line',
        data: {
            labels: tendenciaLabels,
            datasets: [{
                label: 'Usuarios nuevos',
                data: tendenciaValues,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0,123,255,0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: { responsive: true }
    });

    // Distribución de publicaciones por tipo
    const tipoData = <?php echo json_encode($tipo_data); ?>;
    const tipoLabels = tipoData.map(d => d.tipo);
    const tipoValues = tipoData.map(d => parseInt(d.cantidad));
    new Chart(document.getElementById('publicacionesTipo'), {
        type: 'doughnut',
        data: {
            labels: tipoLabels,
            datasets: [{
                data: tipoValues,
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#6f42c1', '#17a2b8']
            }]
        },
        options: { responsive: true }
    });

    // Top 5 usuarios con más publicaciones
    const topUsuariosData = <?php echo json_encode($top_usuarios_data); ?>;
    const topUsuariosLabels = topUsuariosData.map(d => d.nombre);
    const topUsuariosValues = topUsuariosData.map(d => parseInt(d.total));
    new Chart(document.getElementById('topUsuarios'), {
        type: 'bar',
        data: {
            labels: topUsuariosLabels,
            datasets: [{
                label: 'Publicaciones',
                data: topUsuariosValues,
                backgroundColor: '#007bff'
            }]
        },
        options: { responsive: true }
    });

    // Top 5 componentes más rentados
    const topComponentesData = <?php echo json_encode($top_componentes_data); ?>;
    const topComponentesLabels = topComponentesData.map(d => d.nombre);
    const topComponentesValues = topComponentesData.map(d => parseInt(d.total));
    new Chart(document.getElementById('topComponentes'), {
        type: 'bar',
        data: {
            labels: topComponentesLabels,
            datasets: [{
                label: 'Veces rentado',
                data: topComponentesValues,
                backgroundColor: '#28a745'
            }]
        },
        options: { responsive: true }
    });



    const toggleButton = document.getElementById('darkModeToggle');

toggleButton.addEventListener('click', () => {
    document.body.classList.toggle('dark-mode');
    if(document.body.classList.contains('dark-mode')){
        toggleButton.textContent = 'Modo Claro';
    } else {
        toggleButton.textContent = 'Modo Oscuro';
    }
});


function openModal(id) {
  document.getElementById(id).style.display = 'block';
}
function closeModal(id) {
  document.getElementById(id).style.display = 'none';
}
window.onclick = function(event) {
  let modal = document.getElementById('modalNuevoAdmin');
  if (event.target == modal) {
    modal.style.display = 'none';
  }
}


</script>
</body>
</html>