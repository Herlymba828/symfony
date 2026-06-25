// Dashboard Charts with Chart.js
import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', function() {
    // Vérifier si nous sommes sur la page dashboard
    if (!document.querySelector('.dashboard-charts')) {
        return;
    }

    // Charger les données
    fetch('/dashboard/api/charts-data')
        .then(response => response.json())
        .then(data => {
            initializeCharts(data);
        })
        .catch(error => {
            console.error('Erreur lors du chargement des données:', error);
        });
});

function initializeCharts(data) {
    // Graphique par catégorie - Nombre de produits
    const categoryProductsCtx = document.getElementById('categoryProductsChart');
    if (categoryProductsCtx) {
        new Chart(categoryProductsCtx, {
            type: 'bar',
            data: {
                labels: data.categories.labels,
                datasets: [{
                    label: 'Nombre de produits',
                    data: data.categories.productsCount,
                    backgroundColor: data.categories.colors.map(color => color + '80'),
                    borderColor: data.categories.colors,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Produits par Catégorie'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // Graphique par catégorie - Valeur
    const categoryValueCtx = document.getElementById('categoryValueChart');
    if (categoryValueCtx) {
        new Chart(categoryValueCtx, {
            type: 'doughnut',
            data: {
                labels: data.categories.labels,
                datasets: [{
                    label: 'Valeur (€)',
                    data: data.categories.totalValue,
                    backgroundColor: data.categories.colors.map(color => color + '80'),
                    borderColor: data.categories.colors,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    },
                    title: {
                        display: true,
                        text: 'Valeur par Catégorie'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += new Intl.NumberFormat('fr-FR', {
                                    style: 'currency',
                                    currency: 'EUR'
                                }).format(context.parsed);
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }

    // Graphique de distribution du stock
    const stockDistributionCtx = document.getElementById('stockDistributionChart');
    if (stockDistributionCtx) {
        new Chart(stockDistributionCtx, {
            type: 'pie',
            data: {
                labels: ['Critique', 'Faible', 'Normal', 'Élevé'],
                datasets: [{
                    data: [
                        data.stockDistribution.critical,
                        data.stockDistribution.low,
                        data.stockDistribution.normal,
                        data.stockDistribution.high
                    ],
                    backgroundColor: [
                        '#dc3545',
                        '#ffc107',
                        '#28a745',
                        '#17a2b8'
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: true,
                        text: 'Distribution du Stock'
                    }
                }
            }
        });
    }

    // Graphique d'évolution (exemple avec données statiques - à améliorer avec vraies données)
    const evolutionCtx = document.getElementById('evolutionChart');
    if (evolutionCtx) {
        new Chart(evolutionCtx, {
            type: 'line',
            data: {
                labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
                datasets: [{
                    label: 'Valeur du stock',
                    data: generateMockData(7, data.statistics.total_value),
                    borderColor: '#667eea',
                    backgroundColor: '#667eea40',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Évolution du Stock (7 derniers jours)'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return new Intl.NumberFormat('fr-FR', {
                                    style: 'currency',
                                    currency: 'EUR'
                                }).format(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('fr-FR', {
                                    style: 'currency',
                                    currency: 'EUR',
                                    notation: 'compact'
                                }).format(value);
                            }
                        }
                    }
                }
            }
        });
    }
}

// Fonction helper pour générer des données mockées
function generateMockData(count, baseValue) {
    const data = [];
    const variation = baseValue * 0.1; // 10% de variation
    
    for (let i = 0; i < count; i++) {
        const randomVariation = (Math.random() - 0.5) * variation;
        data.push(baseValue + randomVariation);
    }
    
    return data;
}
