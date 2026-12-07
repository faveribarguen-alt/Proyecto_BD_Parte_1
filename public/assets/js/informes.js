document.addEventListener('DOMContentLoaded', function () {
    const formulario = document.getElementById('form-resumen');
    const aviso = document.getElementById('aviso-fechas');
    const campoDesde = document.getElementById('desde');
    const campoHasta = document.getElementById('hasta');

    if (!formulario || !aviso || !campoDesde || !campoHasta) {
        return;
    }

    formulario.addEventListener('submit', function (evento) {
        const desde = campoDesde.value;
        const hasta = campoHasta.value;

        if (desde > hasta) {
            evento.preventDefault();
            aviso.hidden = false;
        } else {
            aviso.hidden = true;
        }
    });
});