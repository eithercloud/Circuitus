<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Servicios</title>
    <link href="css/styles.css" rel="stylesheet"/>
    <link rel="shortcut icon" href="IMAGENES/" type="image/png">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/js/all.min.js" crossorigin="anonymous"></script>
  </head>
  <style>
    .container1 {
      text-align: center;
      height: 100%;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      padding-left: 200px; 
      padding-right: 200px; 
    }

    .container2 {
      text-align: center;
      height: 100%;
      margin: 30px;
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 20px;
    }

    .container3 {
      text-align: center;
      height: 100%;
      margin: 30px;
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 24px;
    }

    @media (max-width: 768px) {
      .container1 {
        padding-left: 20px;
        padding-right: 20px;
        font-size: 18px; 
      }

      .container2 {
        font-size: 16px; 
      }

      .container3 {
        font-size: 20px; 
      }
    }

    @media (max-width: 480px) {
      .container1 {
        padding-left: 10px;
        padding-right: 10px;
      }

      .container2 {
        font-size: 14px; 
      }

      .container3 {
        font-size: 18px; 
      }
    }
  </style>
  <div class="container mt-5">
    <h1 class="text-center display-4 container2">Circuitus - Servicios</h1>
    <section>
      <div class="text-center">
        <p class="text-justify container1">Bienvenido a Circuitus, la plataforma ideal para alquilar componentes electrónicos de alta calidad. En Circuitus, nos dedicamos a ofrecerte una forma fácil, accesible y económica de alquilar todos los componentes que necesitas para tus proyectos electrónicos. Ya sea que seas un estudiante, un ingeniero o un aficionado a la electrónica, encontrarás la herramienta perfecta para llevar a cabo tu próximo proyecto sin la necesidad de realizar una compra permanente.</p>
        <h2 class="container3"><b>1. Iniciar Sesión</b></h2><hr>
        <p class="text-justify container1">Bienvenido de nuevo a Circuitus. ¿Estás listo para alquilar los mejores componentes electrónicos? Inicia sesión aquí para acceder a tu cuenta personalizada, donde podrás gestionar tus alquileres, ver los componentes disponibles y conectarte con otros miembros de la comunidad. ¡Tus proyectos electrónicos están a un solo clic de distancia!</p>
      </div>
    </section>

    <section>
      <div class="text-center">
        <h2 class="container3"><b>2. Registrarse</b></h2><hr>
        <p class="text-justify container1">Únete a Circuitus y comienza a alquilar los componentes electrónicos que necesitas para tus proyectos. Regístrate ahora para crear tu cuenta gratuita y acceder a nuestra amplia selección de componentes electrónicos listos para alquilar. ¡Es fácil, rápido y totalmente gratuito!</p>
      </div>
    </section>

    <section>
      <div class="text-center">
        <h2 class="container3"><b>3. Alquilar Componentes</b></h2><hr>
        <p class="text-justify container1">¿Necesitas componentes electrónicos para tu proyecto pero no deseas comprarlos? En Circuitus puedes alquilar una variedad de componentes electrónicos por el tiempo que los necesites. Explora nuestra selección, encuentra el componente perfecto para ti y alquílalo con facilidad. ¡Una opción práctica y económica!</p>
      </div>
    </section>

    <section>
      <div class="text-center">
        <h2 class="container3"><b>4. Publicar</b></h2><hr>
        <p class="text-justify container1">Si tienes componentes electrónicos que ya no estás utilizando y deseas ofrecerlos para alquiler, puedes publicarlos en Circuitus. Describe los componentes disponibles, establece tus condiciones de alquiler y espera a que otros miembros de la comunidad los alquilen. ¡Haz que tus equipos sean útiles para otros proyectos!</p>
      </div>
    </section>

    <section>
      <div class="text-center">
        <h2 class="container3"><b>5. Mostrar Mis Componentes</b></h2><hr>
        <p class="text-justify container1">Mantén un registro de los componentes que tienes disponibles para alquilar con la función "Mostrar Mis Componentes" de Circuitus. Aquí podrás ver todos los artículos que has publicado, gestionar tus alquileres activos y coordinar con otros usuarios interesados en tus equipos.</p>
      </div>
    </section>

    <section>
      <div class="text-center">
        <h2 class="container3"><b>6. Comunicarte</b></h2><hr>
        <p class="text-justify container1">¡Conéctate con otros entusiastas de la electrónica y discute tus proyectos en tiempo real con la función "Iniciar Chats" de Circuitus! Inicia conversaciones con otros usuarios, comparte recomendaciones de componentes y coordina los detalles de tus alquileres directamente desde tu cuenta personalizada. ¡La comunidad de Circuitus está aquí para ayudarte!</p>
      </div>
    </section>

    <section>
      <div class="text-center">
        <h2 class="container3"><b>7. Contacto</b></h2><hr>
        <p class="text-justify container1">Si tienes alguna pregunta, comentario o inquietud sobre nuestros servicios, no dudes en ponerte en contacto con nosotros a través de los siguientes medios:</p>
      </div>
    </section>
<br>
    <section>
      <div class="text-center">
        <p class="text-justify container1">Correo Electrónico: eithercloud2003@gmail.com</p>
        <p class="text-justify container1">Teléfono: 826-100-29-54</p>
      </div>
    </section>
    <br><br>
  </div>

  <?php include('footer_1.php');?>
  <?php include('menu_desplegable_1.php');?>

  <script>
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
          behavior: 'smooth'
        });
      });
    });

    window.addEventListener('load', () => {
      const fondo = localStorage.getItem('fondo');
      if (fondo) {
        if (fondo === 'blanco') {
          document.body.style.backgroundColor = 'white'; 
          document.body.style.color = 'black'; 
        } else {
          document.body.style.backgroundColor = 'black'; 
          document.body.style.color = 'white'; 
        }
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="JS/js_mensajes.js"></script>
</html>
