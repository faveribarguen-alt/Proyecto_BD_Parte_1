// Gráficos de la pantalla de indicadores de calidad.
document.addEventListener('DOMContentLoaded', function () {
    var datos = window.CALIDAD;
    var verde = '#3FB985', rojo = '#D9566F', naranja = '#E6A24E';

    function tema() {
        var oscuro = document.documentElement.getAttribute('data-theme') === 'dark';
        return {
            texto: oscuro ? '#A99BC7' : '#91879E',
            rejilla: oscuro ? '#33294B' : '#EAE1F5',
            borde: oscuro ? '#1B1527' : '#FFFFFF'
        };
    }

    var t = tema();
    Chart.defaults.font.family = '"Segoe UI", Arial, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = t.texto;

    var graficos = [];

    // 1. Resultado de las revisiones
    var canvasRes = document.getElementById('grafico-resultados');
    if (canvasRes) {
        graficos.push(new Chart(canvasRes, {
            type: 'doughnut',
            data: {
                labels: ['Aptas', 'No aptas', 'Devueltas'],
                datasets: [{
                    data: [datos.totales.aptas, datos.totales.no_aptas, datos.totales.devueltas],
                    backgroundColor: [verde, rojo, naranja],
                    borderWidth: 3,
                    borderColor: t.borde,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } } }
            }
        }));
    }

    // 2. Revisiones por día (14 días, incluido hoy; los días sin datos quedan en cero)
    var mapa = {};
    datos.dias.forEach(function (f) { mapa[f.dia] = f; });

    var etiquetas = [], aptas = [], noAptas = [], devueltas = [];
    for (var i = 13; i >= 0; i--) {
        var d = new Date();
        d.setHours(12, 0, 0, 0);
        d.setDate(d.getDate() - i);
        var clave = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        var fila = mapa[clave] || {};
        etiquetas.push(d.toLocaleDateString('es-CO', { day: 'numeric', month: 'short' }));
        aptas.push(Number(fila.aptas || 0));
        noAptas.push(Number(fila.no_aptas || 0));
        devueltas.push(Number(fila.devueltas || 0));
    }

    graficos.push(new Chart(document.getElementById('grafico-tendencia'), {
        type: 'bar',
        data: {
            labels: etiquetas,
            datasets: [
                { label: 'Aptas', data: aptas, backgroundColor: verde, borderRadius: 4 },
                { label: 'No aptas', data: noAptas, backgroundColor: rojo, borderRadius: 4 },
                { label: 'Devueltas', data: devueltas, backgroundColor: naranja, borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } } },
            scales: {
                x: { stacked: true, grid: { display: false } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: t.rejilla } }
            }
        }
    }));

    // Al cambiar el tema se repintan con los colores nuevos
    document.addEventListener('e360:tema', function () {
        var c = tema();
        Chart.defaults.color = c.texto;
        graficos.forEach(function (g) {
            g.options.color = c.texto;
            if (g.options.scales) {
                g.options.scales.y.grid.color = c.rejilla;
                g.options.scales.x.ticks.color = c.texto;
                g.options.scales.y.ticks.color = c.texto;
            }
            g.options.plugins.legend.labels.color = c.texto;
            g.data.datasets.forEach(function (ds) {
                if (ds.borderWidth === 3) { ds.borderColor = c.borde; }
            });
            g.update();
        });
    });
});
