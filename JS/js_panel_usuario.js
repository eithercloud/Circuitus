   // Toggle el menú cuando se haga clic en el botón
   document.getElementById('toggleBtn').addEventListener('click', function() {
    var menuList = document.getElementById('menuList');
    menuList.classList.toggle('active');
});

// Limpiar los campos de búsqueda cuando se hace clic en el botón Limpiar
document.getElementById('limpiar_busqueda').addEventListener('click', function() {
// Limpiar los campos de texto
document.querySelector('input[name="search_term"]').value = '';
document.querySelector('input[name="precio_min"]').value = '';
document.querySelector('input[name="precio_max"]').value = '';

// Enviar el formulario vacío para recargar la página sin filtros
document.querySelector('.search-form').submit();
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

    // Obtener todos los elementos del dropdown
    const dropdowns = document.querySelectorAll('.dropdown');

    // Agregar eventos de mouse para cada dropdown
    dropdowns.forEach(dropdown => {
        // Mostrar el dropdown al pasar el mouse
        dropdown.addEventListener('mouseenter', () => {
            const dropdownContent = dropdown.querySelector('.dropdown-content');
            dropdownContent.style.display = 'block';  // Mostrar el contenido
        });
    
        // Ocultar el dropdown cuando el mouse sale del área
        dropdown.addEventListener('mouseleave', () => {
            const dropdownContent = dropdown.querySelector('.dropdown-content');
            dropdownContent.style.display = 'none';  // Ocultar el contenido
        });
    });

    