// Agrega y quita filas de menores en el formulario de la encuesta
document.addEventListener('DOMContentLoaded', function () {
    var lista = document.getElementById('lista-menores');
    var plantilla = document.getElementById('plantilla-menor');
    var botonAgregar = document.getElementById('btn-agregar-menor');
    var MAXIMO = 10;

    function agregarFila() {
        if (lista.children.length >= MAXIMO) {
            return;
        }
        lista.appendChild(plantilla.content.cloneNode(true));
    }

    botonAgregar.addEventListener('click', agregarFila);

    lista.addEventListener('click', function (evento) {
        if (evento.target.classList.contains('btn-quitar') && lista.children.length > 1) {
            evento.target.closest('.fila-menor').remove();
        }
    });

    // Siempre debe haber al menos una fila
    if (lista.children.length === 0) {
        agregarFila();
    }
});