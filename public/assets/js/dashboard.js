document.addEventListener('DOMContentLoaded', function () {

    const datos = window.DASHBOARD;

    // Colores de la identidad visual de ENCUESTAS360
    const morado = '#7438C8';
    const moradoClaro = '#B99AE8';
    const lavanda = '#DCC8FA';
    const rojo = '#D95B68';

    // Configuración general de los gráficos
    Chart.defaults.font.family = '"Segoe UI", Arial, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#91879E';

    // 1. SOLICITUDES POR ESTADO
    new Chart(document.getElementById('grafico-estado'), {
        type: 'doughnut',

        data: {
            labels: datos.estados.map(fila => {
                const texto = String(fila.estado).replace(/_/g, ' ');
                return texto.charAt(0).toUpperCase() + texto.slice(1);
            }),
            datasets: [{
                data: datos.estados.map(fila => Number(fila.total)),
                backgroundColor: [
                    morado,
                    moradoClaro,
                    '#8E72C7',
                    '#D95B68',
                    '#E5C5FA',
                    '#A7A0B5'
                ],
                borderWidth: 3,
                borderColor: '#FFFFFF',
                hoverOffset: 8
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            }
        }
    });

    // 2. SOLICITUDES POR COMUNA
    new Chart(document.getElementById('grafico-comuna'), {
        type: 'bar',

        data: {
            labels: datos.comunas.map(fila => fila.comuna),
            datasets: [{
                label: 'Solicitudes',
                data: datos.comunas.map(fila => Number(fila.total)),
                backgroundColor: moradoClaro,
                borderColor: morado,
                borderWidth: 1,
                borderRadius: 8,
                maxBarThickness: 55
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    },
                    grid: {
                        color: '#EAE1F5'
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // 3. SOLICITUDES DE LOS ÚLTIMOS 7 DÍAS

    // Convertir los resultados de PHP en un mapa de fechas y cantidades
    const solicitudesPorDia = {};

    datos.dias.forEach(fila => {
        solicitudesPorDia[fila.dia] = Number(fila.total);
    });

    const etiquetasDias = [];
    const cantidadesDias = [];

    // Generar los últimos 7 días, incluyendo hoy
    for (let i = 6; i >= 0; i--) {

        const fecha = new Date();
        fecha.setHours(12, 0, 0, 0);
        fecha.setDate(fecha.getDate() - i);

        const anio = fecha.getFullYear();
        const mes = String(fecha.getMonth() + 1).padStart(2, '0');
        const dia = String(fecha.getDate()).padStart(2, '0');

        const fechaSQL = `${anio}-${mes}-${dia}`;

        etiquetasDias.push(
            fecha.toLocaleDateString('es-CO', {
                weekday: 'short',
                day: 'numeric'
            })
        );

        // Si no hay solicitudes ese día, mostrar cero
        cantidadesDias.push(solicitudesPorDia[fechaSQL] || 0);
    }

    new Chart(document.getElementById('grafico-dias'), {
        type: 'line',

        data: {
            labels: etiquetasDias,
            datasets: [{
                label: 'Solicitudes',
                data: cantidadesDias,
                borderColor: morado,
                backgroundColor: 'rgba(116, 56, 200, 0.12)',
                fill: true,
                tension: 0.35,
                borderWidth: 3,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointBackgroundColor: morado,
                pointBorderColor: '#FFFFFF',
                pointBorderWidth: 2
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    },
                    grid: {
                        color: '#EAE1F5'
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

});
