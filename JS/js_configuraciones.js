    // Obtener el contenedor del dropdown
    const dropdownConfig = document.getElementById('dropdownConfig');
    const dropdownContent = dropdownConfig.querySelector('.dropdown-content');

    // Variable para almacenar el temporizador de ocultación
    let timeoutId;

    // Mostrar el menú cuando el mouse entra en el área de Configuraciones
    dropdownConfig.addEventListener('mouseover', function() {
        // Detener cualquier temporizador activo (si pasa rápido por el menú)
        clearTimeout(timeoutId);
        dropdownContent.classList.add('show'); 
    });

    // Ocultar el menú cuando el mouse sale del área de Configuraciones
    dropdownConfig.addEventListener('mouseout', function() {
        // Configurar el temporizador para ocultar el menú después de 1 segundo
        timeoutId = setTimeout(function() {
            dropdownContent.classList.remove('show');
        }, 1500); // 1 segundo de retraso
    });