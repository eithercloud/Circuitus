<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>Principal</title>
        <link href="css/styles.css" rel="stylesheet"/>
        <link rel="shortcut icon" href="IMAGENES/" type="image/png">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/js/all.min.js" crossorigin="anonymous"></script>

        <!-- Bootstrap CSS -->
        <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <style>
        body {
            padding-top: 100px;
        }

        .menu {
            color: black;
            font-size: 19px;
            font-family: Times New Roman, serif;
            margin-right: 15px;
        }

        .menu2 {
            height: 100px;
        }

        .menu3 {
            font-size: 22px;
            color: black;
        }

        .btn-custom {
    display: inline-block;
    font-size: 18.5px; 
    background-color: transparent;
    border: 1px solid #007bff; 
    border-radius: 50px; 
    padding: 7px 20px; 
    color: #007bff; 
    transition: background-color 0.3s ease;
    font-family: Times New Roman, serif; 
  }
  .btn-custom:hover {
    background-color: #007bff; 
    color: white; 
  }

        /* Estilos para el botón de hamburguesa */
        .navbar-toggler {
            background-color: #007bff; 
            border: none; 
            border-radius: 5px; 
            padding: 10px; 
        }

        .navbar-toggler-icon {
            background-color: white; 
        }

        /* Estilo para el menú desplegable */
        .navbar-collapse {
            background-color: #f8f9fa; 
        }

        .navbar-nav .nav-item {
            padding: 10px 15px;
        }

        .navbar-nav .nav-link {
            font-size: 18px;
            font-family: Arial, sans-serif;
        }

        .navbar-nav .nav-link:hover {
            color: #0056b3; 
        }

        /* Ajustes para pantallas pequeñas */
        @media (max-width: 1000px) {
            .navbar-nav {
              border: 3px solid rgb(248, 248, 248);

                text-align: center;
                width: 100%;
                background-color: rgb(255, 255, 255);
            }

            .btn-custom {
                display: block;
                width: 100%;
                margin: 5px 0;
                text-align: center;
            }

            .menu {
                font-size: 16px;
                padding: 10px 0;
            }

            .menu2 {
                height: 80px;
            }

            .menu3 {
                font-size: 18px;
            }

            .navbar-toggler {
                margin-left: auto;
                margin-right: auto;
            }
        }
    </style>
    <body>
        <nav class="navbar navbar-expand-lg navbar-blue bg-light fixed-top menu2">
            <div class="container">
                <a class="navbar-brand menu3" href="panel_usuario.php"><i><b>Circuitus</b></i></a>
                <!-- Botón de hamburguesa -->
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto menu">
                        <li class="nav-item">
                            <a class="nav-link menu" href="acerca_de.php">Acerca de</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link menu" href="servicios.php">Servicios</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link menu" href="#contacto">Contacto</a>
                        </li>
                        <li class="nav-item">
                            <a href="login.php" class="btn btn-custom mx-2">Iniciar Sesión</a>
                        </li>
                        <li class="nav-item">
                            <a href="registro.php" class="btn btn-custom mx-2">Registrarse</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Scripts de Bootstrap JS -->
        <script src="https://code.jquery.com/jquery-3.3.1.slim.min.js" integrity="sha384-q8i/X+965DzO0rT7abK41JStQIAqVgRVzpbzo5smXKp4YfRvH+8abtTE1Pi6jizo" crossorigin="anonymous"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js" integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49" crossorigin="anonymous"></script>
        <!-- Archivo de Bootstrap que incluye tanto Bootstrap JS como Popper.js -->
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.bundle.min.js" integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy" crossorigin="anonymous"></script>

        <script>
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();

                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });
        </script>
    </body>
</html>
