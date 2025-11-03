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

// Configura el SDK de Mercado Pago 
require __DIR__.'/vendor/autoload.php';
// Configurar el servidor de correo 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// Crear la conexión
$conn = new mysqli($servername, $username, $password, $dbname);
// Función para enviar un correo electrónico
function enviarCorreo($correoDestinatario, $nombrePublicacion) {
    $mail = new PHPMailer(true);
    
    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'eithercloud2003@gmail.com'; 
        $mail->Password = 'umzwsmehjcecvjtm'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  

        // Destinatario
        $mail->setFrom('eithercloud2003@gmail.com', 'Circuitus');
        $mail->addAddress($correoDestinatario); // Correo del usuario

        // Contenido del correo
        $mail->isHTML(true);  
        $mail->CharSet = 'UTF-8';  
        $mail->Subject = '¡Tu publicación está por expirar!';
        $mail->Body    = 'Hola, la publicación "' . $nombrePublicacion . '" está por expirar en menos de 24 horas. Te recordamos revisar la publicación para cualquier acción necesaria.';

        // Enviar correo
        $mail->send();
    } catch (Exception $e) {
        echo "Error al enviar correo: {$mail->ErrorInfo}";
    }
}

// Obtener publicaciones cuya fecha de expiración esté cerca (menos de 24 horas)
$sql_check_expiry = "SELECT c.id, c.nombre, u.correo 
                     FROM componente c 
                     LEFT JOIN alquiler a ON c.id = a.id_componente 
                     LEFT JOIN usuario u ON c.id_propietario = u.id
                     WHERE a.fecha_fin IS NOT NULL 
                     AND a.fecha_fin > NOW() 
                     AND a.fecha_fin <= NOW() + INTERVAL 1 DAY";  

$result_check_expiry = $conn->query($sql_check_expiry);

// Si hay publicaciones cerca de su expiración, enviar correo
if ($result_check_expiry->num_rows > 0) {
    while ($row = $result_check_expiry->fetch_assoc()) {
        $correoDestinatario = $row['correo'];
        $nombrePublicacion = $row['nombre'];
        
        // Enviar correo de notificación
        enviarCorreo($correoDestinatario, $nombrePublicacion);
    }
}

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener el id de la publicación desde la URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Consulta SQL para obtener los detalles de la publicación
$sql = "SELECT c.id, c.nombre, c.tipo, c.descripcion, c.estado, c.precio_diario, c.disponibilidad, c.imagen, 
               c.cantidad, 
               a.fecha_inicio, a.fecha_fin, a.costo_total, 
               u.nombre AS usuario_nombre, u.id AS usuario_id 
        FROM componente c 
        LEFT JOIN alquiler a ON c.id = a.id_componente 
        LEFT JOIN usuario u ON c.id_propietario = u.id
        WHERE c.id = $id";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
} else {
    echo "<p>La publicación no existe.</p>";
    exit();
}
$is_favorito = false;
if (isset($_SESSION['id'])) {
    $conn_fav = new mysqli($servername, $username, $password, $dbname);
    $sql_fav = "SELECT id FROM favoritos WHERE id_usuario = ? AND id_componente = ?";
    $stmt_fav = $conn_fav->prepare($sql_fav);
    $stmt_fav->bind_param("ii", $_SESSION['id'], $row['id']);
    $stmt_fav->execute();
    $stmt_fav->store_result();
    $is_favorito = $stmt_fav->num_rows > 0;
    $conn_fav->close();
}
// Consulta optimizada para obtener reseñas, cantidad total y promedio en una sola llamada
$sql_reviews = "SELECT 
                    r.calificacion, 
                    r.comentario, 
                    r.fecha, 
                    u.nombre AS alquilador_nombre,
                    (SELECT COUNT(*) FROM reseña WHERE id_componente = $id) AS numero_reseñas,
                    (SELECT AVG(calificacion) FROM reseña WHERE id_componente = $id) AS calificacion_promedio
                FROM reseña r
                JOIN usuario u ON r.id_alquilador = u.id 
                WHERE r.id_componente = $id 
                ORDER BY r.fecha DESC";

$reviews_result = $conn->query($sql_reviews);

// Valores por defecto
$numero_reseñas = 0;
$calificacion_promedio = 0;

// Verificar si hay resultados
if ($reviews_result && $reviews_result->num_rows > 0) {
    // Extraemos los valores de la primera fila
    $first_row = $reviews_result->fetch_assoc();

    // Guardamos los valores agregados
    $numero_reseñas = $first_row['numero_reseñas'];
    $calificacion_promedio = $first_row['calificacion_promedio'];

    // Reposicionamos el puntero al inicio para recorrer todo en el while
    $reviews_result->data_seek(0);
}


// Proceso para insertar una reseña
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['calificacion']) && isset($_POST['comentario'])) {
    $id_alquilador = $_SESSION['id']; 
    $calificacion = $_POST['calificacion'];
    $comentario = $_POST['comentario'];
    
    // Insertar la reseña en la base de datos
    $insert_sql = "INSERT INTO reseña (id_alquilador, id_componente, calificacion, comentario) 
                   VALUES ('$id_alquilador', '$id', '$calificacion', '$comentario')";
    
    if ($conn->query($insert_sql) === TRUE) {
        // Redirigir a la misma página para evitar que se envíe de nuevo el formulario
        header("Location: publicacion.php?id=" . $id);
        exit();  
    } else {
        echo "<p>Error al publicar la reseña: " . $conn->error . "</p>";
    }
}
if (!empty($row['disponibilidad']) && $row['disponibilidad']) {
    // Reemplaza con tu access token real (ya estaba en el archivo)
    MercadoPago\SDK::setAccessToken("APP_USR-7876800349920507-041414-c37b2685284d2d7e06ad6eecf9a6b309-2383574881");

    $preference = new MercadoPago\Preference();

    // Configurar las URLs de retorno
    $preference->back_urls = array(
       "success" => "https://e94f69035680.ngrok-free.app/Circuitus/historial.php",
       "failure" => "http://localhost/Circuitus/panel_usuario.php",
       "pending" => "http://localhost/Circuitus/panel_usuario.php"
    );
    $preference->notification_url = "https://e94f69035680.ngrok-free.app/Circuitus/webhook.php";

    // Crear un ítem para la preferencia
    $item = new MercadoPago\Item();
    $item->id = $row['id'];
    $item->title = $row['nombre'];
    $item->description = $row['descripcion'];
    $item->quantity = 1;
    // usar costo_total si existe, si no precio_diario
    $item->unit_price = isset($row['costo_total']) && $row['costo_total'] > 0 ? (float)$row['costo_total'] : (float)$row['precio_diario'];
    $item->currency_id = 'MXN';
    $preference->items = array($item);
    $preference->auto_return = "approved";
    $preference->metadata = array("id_publicacion" => $row['id']);

    $preference->save();
} else {
    // Si no está disponible, no crear preferencia
    $preference = null;
}
// Cerrar la conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de la Publicacion - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script></style>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_panel_usuario.css">
    <style>
        
/* Modal genérico (para todos los modales) */
.modal {
    display: none;
    position: fixed; 
    z-index: 9999; 
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7); 
    transition: opacity 0.3s ease; 
}

/* Contenido del modal */
.modal-content {
    background-color: white;
    margin: 10% auto; 
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 600px;
    transition: transform 0.3s ease-in-out; 
}

/* Botón de cerrar */
.close-btn {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close-btn:hover,
.close-btn:focus {
    color: black;
    text-decoration: none;
}

/* Para contenido largo y evitar que el modal se desborde */
.modalDescripcionPubli .modal-content {
    max-height: 90%;
    overflow-y: auto;
}
.txt_des_1 {
  
    padding-top: 20px;  
    padding-bottom: 20px;  
    text-align: center;
}

.txt_des_2 {
    
    font-size: 16px;
    white-space: normal; 
    line-height: 1.5; 
    word-break: break-word; 
    overflow-wrap: break-word; 
    text-align: justify; 
    display: flex;  
    justify-content: center;  

}
.btn_des_publi {
    font-size: 16px;
    background-color: rgb(112, 174, 245);
    border: none;
    padding-top: 8px;
    padding-bottom: 8px;
    padding-left: 20px;
    padding-right: 20px;
    margin-bottom: 10px;
    transition: background-color 0.3s, transform 0.2s ease; 
}

.btn_des_publi:hover {
    background-color: rgb(33, 109, 197);
    color: rgb(255, 255, 255);
    transform: scale(1.1);  
}

#button-checkout {
    color: white;
    text-align: center;
    line-height: 50px; 
    height: 50px;
    border-radius: 5px;
    width: 300px; 
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
    transition: all 0.3s ease-in-out; 
}

#button-checkout:hover {
    transform: scale(1.05);
   
}

#button-checkout:active {
    transform: scale(1); 
   
}
/* Alineación de texto justificada en pantallas pequeñas */
@media (max-width: 768px) {
    .txt_des_2 {
    font-size: 14px;
    white-space: normal; 
    line-height: 1.5; 
    word-break: break-word; 
    overflow-wrap: break-word; /
    text-align: justify; 
    display: flex;  
    justify-content: center;  

}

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



<div id="modalContainerPubliImg"> 

<!-- Información de la publicación -->
<div class="container_5_1">
    <div class="container_5_2">
    <img src="<?php echo $row['imagen']; ?>" class="publication-img" id="imageModalTrigger">
    </div>
    <div class="container_5_3">
        <p class="txt_publi_1"><?php echo $row['nombre']; ?></p>
        <div class="publication-info">
        <button class="btn_des_publi" id="openDescriptionModal">Ver Descripción</button>
            <p class="txt_publi_3"><?php echo $row['tipo']; ?></p>
            <p class="txt_publi_3"><?php echo $row['estado']; ?></p>
            <p class="txt_publi_3"><strong>Precio Diario: </strong><?php echo number_format($row['precio_diario'], 2); ?> MXN</p>
            <p class="txt_publi_3"><strong>Cantidad Disponible: </strong><?php echo $row['cantidad']; ?></p>
            <p class="txt_publi_3"><strong>Costo Total:</strong> <?php echo number_format($row['costo_total'], 2); ?> MXN</p>
            <p class="txt_publi_3"><strong>Disponibilidad: </strong><?php echo ($row['disponibilidad'] ? 'Disponible' : 'No Disponible'); ?></p>
            <p class="txt_publi_3"><strong>Calificación Promedio:</strong> <?php echo number_format($calificacion_promedio, 1); ?> estrellas</p>
            <p class="txt_publi_3"><strong>Publicado por:</strong> <a href="chat.php?usuario_id=<?php echo $row['usuario_id']; ?>"><?php echo $row['usuario_nombre']; ?></a></p>
            <?php if ($row['fecha_inicio'] && $row['fecha_fin']) : ?>
                <p class="txt_publi_3"><strong>Desde:</strong> <?php echo date('d/m/Y H:i', strtotime($row['fecha_inicio'])); ?></p>
                <p class="txt_publi_3"><strong>Hasta:</strong> <?php echo date('d/m/Y H:i', strtotime($row['fecha_fin'])); ?></p>
            <?php endif; ?>
        </div>
        <div>
    <button id="btnFavorito" data-id="<?php echo $row['id']; ?>" class="btn_des_publi">
        <?php echo $is_favorito ? "★ Quitar de favoritos" : "☆ Agregar a favoritos"; ?>
    </button>
</div>
        <div id="button-checkout"></div>
    </div>
</div>

<!-- Reseñas -->
<div id="reviews">
    <div class="reviews-seccion">
        <h3>Reseñas</h3>
        <p class="txt_publi_3"><?php echo $numero_reseñas; ?> reseña(s)</p>
        <?php
        if ($reviews_result->num_rows > 0) {
            while ($review = $reviews_result->fetch_assoc()) {
                echo "<div class='review'>
                        <p><strong>" . $review['alquilador_nombre'] . ":</strong> " . $review['comentario'] . "</p>
                        <p>Calificación: " . $review['calificacion'] . " estrellas</p>
                        <p><em>" . $review['fecha'] . "</em></p>
                      </div>";
            }
        } else {
            echo "<p>No hay reseñas aún.</p>";
        }
        ?>
    </div>
</div>
</div>
</div>
<button id="openModalReseña">Publicar Reseña</button>

<!-- Modal de reseña -->
<div id="modalReseña" class="modal">
    <div class="modal-content">
        <span id="closeModalReseña" class="close-btn">&times;</span>
        <h1 class="txt_publi_4">Deja tu reseña</h1>
        <!-- Formulario para dejar una reseña -->
        <form id="reseñaForm" method="POST" action="publicacion.php?id=<?php echo $id; ?>">
            <label for="calificacion">Calificación:</label>
            <select name="calificacion" required>
                <option value="1">1 Estrella</option>
                <option value="2">2 Estrellas</option>
                <option value="3">3 Estrellas</option>
                <option value="4">4 Estrellas</option>
                <option value="5">5 Estrellas</option>
            </select>
            <br>
            <label for="comentario">Comentario:</label>
            <textarea name="comentario" id="comentario" required maxlength="240" placeholder="Escribe tu comentario aquí..."></textarea>
            <small id="comentarioError" class="error"></small>
            <br>
            <button type="submit">Publicar Reseña</button>
        </form>
    </div>
</div>
<br>
 <!-- Modal de Imagen Publicacion-->
 <div id="modalImg" class="modalImg">
    <span class="close-btn" id="closeModalImg">&times;</span>
    <img class="modal-content" id="modalImgContent">
    <div id="modalCaption"></div>
</div>

<!-- Modal de Descripción -->
<div id="modalDescripcionPubli" class="modal">
    <div class="modal-content">
        <span id="closeModalDesPubli" class="close-btn">&times;</span>
        <h1 class="txt_des_1">Descripcion: </h1>
        <p class="txt_des_2"><?php echo nl2br(wordwrap($row['descripcion'], 70, "<br>", true)); ?></p> 
    </div>
</div>

<!-- Cargar el SDK de Mercado Pago en el frontend solo si hay preferencia -->
<?php if (!empty($preference) && isset($preference->id)): ?>
<script src="https://sdk.mercadopago.com/js/v2"></script>
<script>
  const mp = new MercadoPago("APP_USR-374c42fc-a675-4632-ba71-270d97cc67d4", { locale: 'es-MX' });
  mp.checkout({
      preference: { id: '<?php echo $preference->id; ?>' }
  }).render({
      container: '#button-checkout',
      label: 'Pagar con Mercado Pago'
  });
</script>
<?php endif; ?>
<script>
  // Obtener los elementos del modal y la imagen
var modal = document.getElementById('modalImg');
var modalImage = document.getElementById('modalImgContent');
var modalCaption = document.getElementById('modalCaption');
var imageModalTrigger = document.getElementById('imageModalTrigger');
var closeBtn = document.getElementById('closeModalImg');

// Cuando se haga clic en la imagen, abrir el modal
imageModalTrigger.onclick = function() {
    modal.style.display = "flex";  
    modalImage.src = this.src;  
    modalCaption.innerHTML = this.alt;  
}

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
// Variables de los modales
const modalReseña = document.getElementById('modalReseña');
const closeReseña = document.getElementById('closeModalReseña');
const btnDejaReseña = document.getElementById('openModalReseña'); 

const modalVer = document.getElementById('modalPerfil');
const modalEditar = document.getElementById('modalEditarPerfil');
const btnVerPerfil = document.getElementById('verPerfil');
const btnEditarPerfil = document.getElementById('editarPerfil');
const closeVerPerfil = document.getElementById('closeModalPerfil');
const closeEditarPerfil = document.getElementById('closeModalEditarPerfil');

// Modal de Descripción
const modalDescripcionPubli = document.getElementById("modalDescripcionPubli");
const openDescriptionModalBtn = document.getElementById("openDescriptionModal");
const closeModalDescripcionBtn = document.getElementById("closeModalDesPubli");

// Funcionalidad para abrir el modal de reseña
btnDejaReseña.onclick = function(event) {
    event.preventDefault();
    modalReseña.style.display = 'flex'; 
}

// Cerrar el modal "Deja tu reseña"
closeReseña.onclick = function() {
    modalReseña.style.display = 'none'; 
}

// Abrir el modal "Ver Perfil"
btnVerPerfil.onclick = function(event) {
    event.preventDefault();
    modalVer.style.display = 'flex';
}

// Cerrar el modal "Ver Perfil"
closeVerPerfil.onclick = function() {
    modalVer.style.display = 'none';
}

// Abrir el modal "Editar Perfil"
btnEditarPerfil.onclick = function(event) {
    event.preventDefault();
    modalEditar.style.display = 'flex';
}

// Cerrar el modal "Editar Perfil"
closeEditarPerfil.onclick = function() {
    modalEditar.style.display = 'none';
}

// Abrir el modal de descripción cuando el botón es presionado
openDescriptionModalBtn.onclick = function() {
    modalDescripcionPubli.style.display = "flex";
}

// Cerrar el modal de descripción cuando el usuario hace clic en el botón de cerrar
closeModalDescripcionBtn.onclick = function() {
    modalDescripcionPubli.style.display = "none";
}

// Cerrar los modales si se hace clic fuera de su contenido
window.onclick = function(event) {
    if (event.target == modalReseña) {
        modalReseña.style.display = 'none'; 
    }
    if (event.target == modalVer) {
        modalVer.style.display = 'none';
    }
    if (event.target == modalEditar) {
        modalEditar.style.display = 'none'; 
    }
    if (event.target == modalDescripcionPubli) {
        modalDescripcionPubli.style.display = 'none'; 
    }
}
</script>
<script>
    // Obtener el elemento profile-icon
const profileIcon = document.getElementById('profileIcon');

// Función para alternar la visibilidad de las opciones
profileIcon.onclick = function(event) {
    // Evitar que el enlace "Ver" o "Editar" realice su acción predeterminada
    if (event.target.tagName === 'A') {
        event.preventDefault();
    }
    
    // Alternar la clase 'active' para mostrar u ocultar las opciones
    profileIcon.classList.toggle('active');
}
document.getElementById('reseñaForm').addEventListener('submit', function(event) {
        let isValid = true;

        // Validar que el comentario no supere los 300 caracteres
        const comentario = document.getElementById('comentario').value;
        if (comentario.length > 300) {
            document.getElementById('comentarioError').textContent = "El comentario no puede superar los 300 caracteres.";
            isValid = false;
        } else {
            document.getElementById('comentarioError').textContent = "";
        }

        // Si hay un error, evitar el envío del formulario
        if (!isValid) {
            event.preventDefault();
        }
    });
</script>
<script>
    // Verificar el color de fondo al cargar la página
    window.addEventListener('load', () => {
        const fondo = localStorage.getItem('fondo');
        if (fondo) {
            document.body.style.backgroundColor = fondo === 'blanco' ? 'white' : 'black';
        }
    });
    // Obtener el botón de toggle y el contenedor del menú
const toggleBtn = document.getElementById('toggleBtn');
const menuList = document.getElementById('menuList');

// Cuando se haga clic en el botón de toggle, alternar la clase 'active' en el menú
toggleBtn.addEventListener('click', function() {
    menuList.classList.toggle('active');
});

</script>
<script>
document.getElementById('btnFavorito').addEventListener('click', function() {
    const id = this.getAttribute('data-id');
    const esFavorito = this.textContent.includes('Quitar');
    fetch(esFavorito ? 'quitar_favorito.php' : 'agregar_favorito.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id_componente=' + id
    })
    .then(res => res.text())
    .then(resp => {
        if (resp === 'ok' || resp === 'exists') {
            location.reload();
        } else {
            alert('Error al actualizar favorito');
        }
    });
});
</script>

<script src="JS/js_configuraciones.js"></script>
<script src="JS/js_mensajes.js"></script>
</body>
</html>
