// Mapa de la hoja de ruta: una marca numerada por visita.
document.addEventListener('DOMContentLoaded', function () {
    var puntos = window.RUTA || [];
    if (!puntos.length || typeof L === 'undefined') { return; }

    var mapa = L.map('mapa-ruta', { scrollWheelZoom: false });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(mapa);

    function escapar(texto) {
        var d = document.createElement('div');
        d.textContent = texto;
        return d.innerHTML;
    }

    var limites = [];
    puntos.forEach(function (p) {
        var icono = L.divIcon({
            className: '',
            html: '<div class="pin-num' + (p.hecha ? ' hecha' : '') + '">' + p.n + '</div>',
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        });

        L.marker([p.lat, p.lng], { icon: icono }).addTo(mapa).bindPopup(
            '<strong>' + escapar(p.radicado) + '</strong><br>' +
            escapar(p.nombre) + '<br>' + escapar(p.direccion) +
            (p.hecha ? '<br><em>Encuesta registrada</em>' : '')
        );
        limites.push([p.lat, p.lng]);
    });

    if (limites.length === 1) {
        mapa.setView(limites[0], 16);
    } else {
        mapa.fitBounds(limites, { padding: [40, 40] });
    }
});
