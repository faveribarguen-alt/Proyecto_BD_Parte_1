
document.addEventListener('DOMContentLoaded', function () {

    const boton = document.getElementById('theme-toggle');
    const icono = document.getElementById('theme-icon');
    const texto = document.getElementById('theme-text');

    if (!boton) return;

    // Recuperar el tema guardado
    let tema = localStorage.getItem('admin-theme') || 'light';

    function aplicarTema() {
        document.documentElement.setAttribute('data-theme', tema);

        if (tema === 'dark') {
            icono.textContent = '☀';
            texto.textContent = 'Modo claro';
        } else {
            icono.textContent = '☾';
            texto.textContent = 'Modo oscuro';
        }
    }

    aplicarTema();

    boton.addEventListener('click', function () {
        tema = tema === 'light' ? 'dark' : 'light';

        localStorage.setItem('admin-theme', tema);

        aplicarTema();
    });

});
