// Toggle el menú cuando se haga clic en el botón
document.getElementById('toggleBtn').addEventListener('click', function() {
    var menuList = document.getElementById('menuList');
    menuList.classList.toggle('active');
});

// Variables de los modales
const modalVer = document.getElementById('modalPerfil');
const modalEditar = document.getElementById('modalEditarPerfil');
const btnVerPerfil = document.getElementById('verPerfil');
const btnEditarPerfil = document.getElementById('editarPerfil');
const closeVerPerfil = document.getElementById('closeModalPerfil');
const closeEditarPerfil = document.getElementById('closeModalEditarPerfil');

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

// Cerrar el modal si se hace clic fuera de su contenido
window.onclick = function(event) {
    if (event.target == modalVer) {
        modalVer.style.display = 'none';
    }
    if (event.target == modalEditar) {
        modalEditar.style.display = 'none';
    }
}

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

// Validación del formulario antes de enviarlo
document.getElementById('formulario').addEventListener('submit', function(event) {
    let isValid = true;

    // Validar el nombre (menos de 30 caracteres)
    const nombre = document.getElementById('nombre').value;
    if (nombre.length > 30) {
        document.getElementById('nombreError').textContent = "El nombre debe tener máximo 30 caracteres.";
        isValid = false;
    } else {
        document.getElementById('nombreError').textContent = "";
    }

    // Validar el tipo (menos de 20 caracteres)
    const tipo = document.getElementById('tipo').value;
    if (tipo.length > 20) {
        document.getElementById('tipoError').textContent = "El tipo debe tener máximo 30 caracteres.";
        isValid = false;
    } else {
        document.getElementById('tipoError').textContent = "";
    }

    // Validar la descripción (menos de 300 caracteres)
    const descripcion = document.getElementById('descripcion').value;
    if (descripcion.length > 600) {
        document.getElementById('descripcionError').textContent = "La descripción debe tener máximo 600 caracteres.";
        isValid = false;
    } else {
        document.getElementById('descripcionError').textContent = "";
    }

    // Validar el precio (debe ser mayor a 0 y menor a 99999)
    const precioDiario = document.getElementById('precio_diario').value;
    if (precioDiario < 1 || precioDiario > 99999) {
        document.getElementById('precioError').textContent = "El precio debe ser mayor a 0 y menor a 99999.";
        isValid = false;
    } else {
        document.getElementById('precioError').textContent = "";
    }

    // Si alguna validación falla, prevenir el envío del formulario
    if (!isValid) {
        event.preventDefault();
    }
});

// Verificar el color de fondo al cargar la página
window.addEventListener('load', () => {
    const fondo = localStorage.getItem('fondo'); // Obtener la preferencia guardada
    if (fondo) {
        document.body.style.backgroundColor = fondo === 'blanco' ? 'white' : 'black';
    }
});

    