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

// Consulta para obtener los chats en los que el usuario está involucrado
$sql = "SELECT DISTINCT 
                CASE 
                    WHEN id_usuario_1 = ? THEN id_usuario_2
                    ELSE id_usuario_1
                END AS id_contacto,
                u.nombre AS contacto_nombre
        FROM chats c
        JOIN usuario u ON u.id = 
            CASE 
                WHEN c.id_usuario_1 = ? THEN c.id_usuario_2
                ELSE c.id_usuario_1
            END
        WHERE c.id_usuario_1 = ? OR c.id_usuario_2 = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $_SESSION['id'], $_SESSION['id'], $_SESSION['id'], $_SESSION['id']);
$stmt->execute();
$result = $stmt->get_result();

$chats = [];
while ($row = $result->fetch_assoc()) {
    $chats[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guia - Circuitus</title>
    <!-- Font Awesome CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js"></script></style>
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/css_mensajes.css">
    <style>
body {
            /* Si el fondo es blanco */
            background-color: <?php echo ($fondo == 'negro') ? 'black' : 'white'; ?>;
            color: <?php echo ($fondo == 'negro') ? 'white' : 'black'; ?>;
        }
/* Estilos generales del contenedor */
.container_guia_1 {
  display: flex;
  flex-direction: column;
  gap: 40px; 
  padding: 40px;
  background-color: <?php echo ($fondo == 'negro') ? '#333' : '#f8f9fa'; ?>; 
  color: <?php echo ($fondo == 'negro') ? 'white' : 'black'; ?>;
}

/* Estilo para cada sección */
.container_guia_2, .container_guia_3 {
  display: flex;
  justify-content: space-between;
  align-items: center;
  border: 1px solid #ddd; 
  padding: 20px;
  border-radius: 10px; 
  background-color: #fff; 
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); 
}

.container_guia_2 {
  flex-direction: row; 
}

.container_guia_3 {
  flex-direction: row-reverse; 
}

.text-container {
  max-width: 60%; 
  padding: 20px;
}
.titulo {
  font-size: 4rem;
  font-weight: bold;
  color:rgb(13, 90, 167); 
  margin-bottom: 15px;
  text-align: center;
}


.title {
  font-size: 1.80rem;
  font-weight: bold;
  color: #343a40;
  margin-bottom: 15px;
}

.description {
  font-size: 1.25rem;
  color: #6c757d; 
  line-height: 1.5;
}


.Imagen {
  max-width: 35%;
  height: auto;
  border-radius: 8px; 
  transition: transform 0.3s ease; 
}

.Imagen:hover {
  transform: scale(1.05); 
  cursor: pointer;
}
/* Estilo del modal */
.modalImg {
    display: none;  /* Inicialmente oculto */
    position: fixed;
    z-index: 1;
    padding-top: 100px;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.7);  
    justify-content: center;
    align-items: center;
}

/* Estilo del contenido de la imagen */
.modal-content {
    margin: auto;
    display: block;
    width: 80%;
    max-width: 700px;
}


/* Estilo del botón debajo de la imagen */
.close-btn-modal {
    display: block;
    width: 100px;
    padding: 10px;
    margin: 20px auto;
    background-color: red; 
    color: white;
    border: none;
    cursor: pointer;
    font-size: 16px;
    border-radius: 5px;
    transition: background-color 0.3s ease, transform 0.3s ease; 
}

.close-btn-modal:hover {
    background-color: darkred; 
    transform: scale(1.1); 
}

#modalCaption {
    text-align: center;
    color: white;
    font-size: 16px;
    padding: 10px;
}

/* Responsividad para dispositivos más pequeños */
@media (max-width: 768px) {
  .container_guia_1 {
    padding: 20px; 
  }

  .container_guia_2, .container_guia_3 {
    flex-direction: column; 
    align-items: flex-start; 
  }

  .text-container {
    max-width: 100%; 
  }
  .titulo {
  font-size: 2rem;
  color:rgb(13, 90, 167); 

}


  .title {
    font-size: 1.25rem; 
  }

  .description {
    font-size: 0.95rem; 
  }
  
  .Imagen {
  max-width: 50%;
  height: auto;
  border-radius: 8px; 
  transition: transform 0.3s ease; 
  display: block;
  margin-left: auto;
  margin-right: auto;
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

<!-- Modal de Imagen -->
<div id="modalImg" class="modalImg">
    <img class="modal-content" id="modalImgContent">
    <div id="modalCaption"></div>

    <button id="closeBtnModal" class="close-btn-modal">Cerrar Imagen</button>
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

<div class="container_guia_0">
<p class="titulo">Preguntas mas Frecuentes</p>
</div>
<div class="container_guia_1">
  <!-- Sección 1 -->
  <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Cómo puedo alquilar un componente/producto?</h2>
      <p class="description">Puedes alquilar un componente/producto seleccionándolo en nuestra plataforma en la seccion de publicacion al inicio en el panel de usuario, con solo puslar sobre la publicacion, te dirigira con toda la informacion que cuenta la publicacion del alquiler.</p>
    </div>
    <img src="IMG/img_1.png" class="Imagen" id="img_1">
  </div>

  <!-- Sección 2 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Cómo sé si un componente está disponible para alquiler?</h2>
      <p class="description">Al entrar en la publicacion, se muestra toda la informacion referente al alquiler, en una de los datos que muestre, es la de la disponibilidad, que te indicara si esta disponible o no.</p>
    </div>
    <img src="IMG/img_2.png" class="Imagen" id="img_2">
  </div>
  
   <!-- Sección 3 -->
   <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Cuáles son los métodos de pago aceptados?</h2>
      <p class="description">Aceptamos pagos mediante tarjetas de crédito, débito y transferencias bancarias. Además, algunas plataformas también ofrecen opciones como mercado pago o pagos en efectivo (según el acuerdo que se llegue con el usuario de la publicacion).</p>
    </div>
    <img src="IMG/img_3.png" class="Imagen" id="img_3">
  </div>

  <!-- Sección 4 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Puedo modificar o cancelar una reserva?</h2>
      <p class="description">
      Sí, puedes modificar o cancelar tu reserva dentro de un período determinado antes de la fecha de alquiler. Consulta nuestra política de cancelación para más detalles sobre reembolsos.</p>
    </div>
    <img src="IMG/img_4.png" class="Imagen" id="img_4">
  </div>

     <!-- Sección 5 -->
     <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Qué sucede si el componente llega dañado o defectuoso?</h2>
      <p class="description">En la informacion de la publicacion, se puede observar en que estado se encuentra el o los componentes, ahi dependera si el usuario desea alquilar componentees defectuos para su posterior reparacion o no. La desicion la tiene el comprador, por favor contáctanos de inmediato si tiene una duda.</p>
    </div>
    <img src="IMG/img_5.png" class="Imagen" id="img_5">
  </div>

  <!-- Sección 6 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Qué incluye el precio del alquiler?</h2>
      <p class="description">El precio del alquiler incluye el uso del componente durante el período seleccionado, pero no incluye otros costos adicionales como seguros, daños, transporte o mantenimiento.</p>
    </div>
    <img src="IMG/img_6.png" class="Imagen" id="img_6">
  </div>

   <!-- Sección 7 -->
   <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Puedo alquilar un componente por menos de un día?</h2>
      <p class="description">Algunos productos permiten alquileres de menos de un día, dependiendo de la disponibilidad y las políticas del propietario. Verifica las condiciones de cada componente antes de hacer tu reserva.</p>
    </div>
    <img src="IMG/img_7.png" class="Imagen" id="img_7">
  </div>

  <!-- Sección 8 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Es necesario dejar una fianza?</h2>
      <p class="description">No se requiere una fianza para cubrir posibles daños durante el alquiler, ya que no se cubre ese aspecto. </p>
    </div>
  </div>
</div>
<div class="container_guia_1">
 
   <!-- Sección 9 -->
   <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Puedo alquilar productos si soy menor de edad?</h2>
      <p class="description">La mayoría de las aplicaciones de alquiler requieren que los usuarios sean mayores de edad para realizar alquileres. No obstante, nuestra plataforma tambien cuenta con mensajeria para poder llegar a un acuerdo con el dueño de la publicacion y usar otro metodo de pago ya sea en fisico o digital.</p>
    </div>
    <img src="IMG/img_8.png" class="Imagen" id="img_8">
  </div>

  <!-- Sección 10 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Cómo puedo comunicarme con el propietario del componente?</h2>
      <p class="description">A través de la plataforma, puedes enviar un mensaje al propietario o proveedor del componente. </p>
    </div>
    <img src="IMG/img_9.png" class="Imagen" id="img_9">
  </div>
</div>

</div>

<div class="container_guia_1">
 
   <!-- Sección 11 -->
   <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Qué pasa si no puedo devolver el componente a tiempo?</h2>
      <p class="description">Si no puedes devolver el componente a tiempo, te recomendamos que contactes con el propietario o el servicio de atención al cliente para solicitar una extensión del alquiler. En caso contrario, podrías incurrir en cargos adicionales por devolución tardía.</p>
    </div>
    <img src="IMG/img_9.png" class="Imagen" id="img_9">
  </div>

  <!-- Sección 12 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Cómo puedo dejar una reseña de un componente?</h2>
      <p class="description">Podrás dejar una reseña basada en tu experiencia. Las reseñas ayudan a otros usuarios a tomar decisiones informadas.</p>
    </div>
    <img src="IMG/img_10.png" class="Imagen" id="img_10">
  </div>
</div>

<div class="container_guia_1">
   <!-- Sección 13 -->
   <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Cómo puedo actualizar mi información de perfil?</h2>
      <p class="description">Puedes actualizar tu información personal, como tu dirección, nombre, escuela, entre otros, en la sección de "Mi Perfil" dentro de la aplicación.</p>
    </div>
    <img src="IMG/img_11.png" class="Imagen" id="img_11">
  </div>

  <!-- Sección 14 -->
  <div class="container_guia_3">
    <div class="text-container">
      <h2 class="title">¿Cómo puedo reportar un problema con la aplicación o un componente?</h2>
      <p class="description">Si encuentras un problema con la aplicación o el componente alquilado, puedes ponerte en contacto con nuestro equipo de soporte a través de la sección de "Contacto" enviando un correo electrónico.</p>
    </div>
    <img src="IMG/img_12.png" class="Imagen" id="img_12">
  </div>
</div>


<div class="container_guia_1">
   <!-- Sección 14 -->
   <div class="container_guia_2">
    <div class="text-container">
      <h2 class="title">¿Ofrecen algún tipo de seguro para los productos alquilados?</h2>
      <p class="description">No, no ofrecemos opciones de seguros para los productos alquilados que cubren daños accidentales. Asegúrate de revisar las condiciones del seguro antes de realizar el alquiler.</p>
    </div>
  </div>
</div>

</div>

</div>

  </div>
  <script>
// Obtener el modal
var modal = document.getElementById('modalImg');
var modalImage = document.getElementById('modalImgContent');
var modalCaption = document.getElementById('modalCaption');

// Obtener todas las imágenes
var images = document.querySelectorAll('.Imagen');

// Función para abrir el modal al hacer clic en una imagen
images.forEach(function(image) {
    image.onclick = function() {
        modal.style.display = "flex";   
        modalImage.src = this.src;     
        modalCaption.innerHTML = this.alt;  
    }
});

// Obtener el botón de cerrar (CERRAR IMAGEN)
var closeBtnModal = document.getElementById('closeBtnModal');

// Función para cerrar el modal cuando se hace clic en el botón de cerrar
closeBtnModal.onclick = function() {
    modal.style.display = "none"; 
}

// Cerrar el modal si se hace clic fuera de la imagen
window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = "none"; 
    }
}

// Prevenir que el clic en el contenido del modal (la imagen) cierre el modal
modalImage.onclick = function(event) {
    event.stopPropagation(); 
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
</body>
</html>

