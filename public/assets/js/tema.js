// Interruptor de tema claro / oscuro (se recuerda en este navegador).
(function () {
    var CLAVE = 'e360-theme';
    var raiz = document.documentElement;

    function temaGuardado() {
        try {
            var t = localStorage.getItem(CLAVE);
            if (t === 'dark' || t === 'light') { return t; }
        } catch (e) {}
        return window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function etiquetas(tema) {
        var icono = document.getElementById('theme-icon');
        var texto = document.getElementById('theme-text');
        if (icono) { icono.textContent = tema === 'dark' ? '☀' : '☾'; }
        if (texto) { texto.textContent = tema === 'dark' ? 'Modo claro' : 'Modo oscuro'; }
    }

    function aplicar(tema, animar) {
        if (animar) {
            raiz.classList.add('cambiando-tema');
            setTimeout(function () { raiz.classList.remove('cambiando-tema'); }, 400);
        }
        raiz.setAttribute('data-theme', tema);
        etiquetas(tema);
        // Avisa a quien lo necesite (por ejemplo, los gráficos)
        document.dispatchEvent(new CustomEvent('e360:tema', { detail: { tema: tema } }));
    }

    aplicar(temaGuardado(), false);

    // Para quien quiera elegir el tema desde otro lugar (por ejemplo, Mi perfil)
    window.E360Tema = {
        obtener: function () { return raiz.getAttribute('data-theme'); },
        poner: function (tema) {
            try { localStorage.setItem(CLAVE, tema); } catch (e) {}
            aplicar(tema, true);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        etiquetas(raiz.getAttribute('data-theme'));

        var boton = document.getElementById('theme-toggle');
        if (!boton) { return; }

        boton.addEventListener('click', function () {
            var nuevo = raiz.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem(CLAVE, nuevo); } catch (e) {}
            aplicar(nuevo, true);
        });
    });
})();
