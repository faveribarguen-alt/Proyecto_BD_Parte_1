// Panel de calidad: filtros rápidos y búsqueda sobre las encuestas pendientes.
document.addEventListener('DOMContentLoaded', function () {
    var filas = Array.prototype.slice.call(document.querySelectorAll('tr[data-fila="pendiente"]'));
    var chips = document.querySelectorAll('#chips-pendientes .chip');
    var buscador = document.getElementById('buscar-pendientes');
    var aviso = document.getElementById('sin-coincidencias');
    if (!filas.length) { return; }

    var grupo = 'todas';

    function aplicar() {
        var texto = buscador ? buscador.value.trim().toLowerCase() : '';
        var visibles = 0;

        filas.forEach(function (fila) {
            var okGrupo = grupo === 'todas' || fila.getAttribute('data-grupo') === grupo;
            var okTexto = texto === '' || fila.getAttribute('data-texto').indexOf(texto) !== -1;
            var mostrar = okGrupo && okTexto;
            fila.style.display = mostrar ? '' : 'none';
            if (mostrar) { visibles++; }
        });

        if (aviso) { aviso.hidden = visibles !== 0; }
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('activo'); });
            chip.classList.add('activo');
            grupo = chip.getAttribute('data-filtro');
            aplicar();
        });
    });

    if (buscador) { buscador.addEventListener('input', aplicar); }
});
