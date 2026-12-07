// Mi perfil: medidor de contraseña, coincidencia, mostrar/ocultar y selector de tema.
document.addEventListener('DOMContentLoaded', function () {
    var nueva = document.getElementById('password_nueva');
    var confirmar = document.getElementById('password_confirmar');
    var medidor = document.getElementById('medidor');
    var texto = document.getElementById('medidor-texto');
    var coincidencia = document.getElementById('coincidencia');
    var ver = document.getElementById('ver-passwords');

    function puntaje(p) {
        var n = 0;
        if (p.length >= 8) { n++; }
        if (p.length >= 12) { n++; }
        if (/[a-z]/.test(p) && /[A-Z]/.test(p)) { n++; }
        if (/\d/.test(p)) { n++; }
        if (/[^A-Za-z0-9]/.test(p)) { n++; }
        return n;
    }

    function actualizarMedidor() {
        var p = nueva.value;
        var niveles = [
            { ancho: '0%', color: 'transparent', texto: 'Escribe una contraseña para ver su seguridad.' },
            { ancho: '25%', color: '#D9566F', texto: 'Muy débil' },
            { ancho: '45%', color: '#E6A24E', texto: 'Débil' },
            { ancho: '65%', color: '#E6C84E', texto: 'Aceptable' },
            { ancho: '85%', color: '#6FCB8E', texto: 'Buena' },
            { ancho: '100%', color: '#3FB985', texto: 'Muy segura' }
        ];
        var nivel = p === '' ? niveles[0] : niveles[Math.max(1, puntaje(p))];
        medidor.style.width = nivel.ancho;
        medidor.style.background = nivel.color;
        texto.textContent = nivel.texto;
    }

    function revisarCoincidencia() {
        if (confirmar.value === '') { coincidencia.textContent = ''; return; }
        var igual = confirmar.value === nueva.value;
        coincidencia.textContent = igual ? 'Las contraseñas coinciden.' : 'Las contraseñas no coinciden.';
        coincidencia.style.color = igual ? '#3FB985' : '#D9566F';
    }

    if (nueva) {
        nueva.addEventListener('input', function () { actualizarMedidor(); revisarCoincidencia(); });
        confirmar.addEventListener('input', revisarCoincidencia);
    }

    if (ver) {
        ver.addEventListener('change', function () {
            ['password_actual', 'password_nueva', 'password_confirmar'].forEach(function (id) {
                document.getElementById(id).type = ver.checked ? 'text' : 'password';
            });
        });
    }

    // Selector de apariencia
    var opciones = document.querySelectorAll('.theme-choice');
    function marcar() {
        var actual = window.E360Tema ? window.E360Tema.obtener() : 'light';
        opciones.forEach(function (o) {
            o.classList.toggle('activo', o.getAttribute('data-tema') === actual);
        });
    }
    opciones.forEach(function (o) {
        o.addEventListener('click', function () {
            if (window.E360Tema) { window.E360Tema.poner(o.getAttribute('data-tema')); }
            marcar();
        });
    });
    document.addEventListener('e360:tema', marcar);
    marcar();
});
