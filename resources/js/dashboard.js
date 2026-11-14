import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, Filler, LineController, LineElement, LinearScale, PointElement, Tooltip);

const dark = document.documentElement.classList.contains('dark');

// Respect the system setting for reduced motion
if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    Chart.defaults.animation = false;
}

Chart.defaults.color = dark ? '#9ca3af' : '#6b7280';
Chart.defaults.borderColor = dark ? 'rgba(75, 85, 99, 0.5)' : 'rgba(229, 231, 235, 1)';
Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';

const accent = dark ? 'rgb(129, 140, 248)' : 'rgb(79, 70, 229)';
const palette = [
    'rgb(79, 70, 229)', 'rgb(16, 185, 129)', 'rgb(245, 158, 11)', 'rgb(239, 68, 68)', 'rgb(14, 165, 233)',
    'rgb(168, 85, 247)', 'rgb(236, 72, 153)', 'rgb(20, 184, 166)', 'rgb(251, 146, 60)', 'rgb(139, 92, 246)',
];

/** Chart data is passed as JSON in the data-points attribute of the canvas. */
function points(canvas) {
    return JSON.parse(canvas.dataset.points || '[]');
}

const growth = document.getElementById('memberGrowthChart');
if (growth) {
    const data = points(growth);

    new Chart(growth, {
        type: 'line',
        data: {
            labels: data.map((d) => d.label),
            datasets: [{
                label: 'Aktive Mitglieder',
                data: data.map((d) => d.count),
                borderColor: accent,
                backgroundColor: dark ? 'rgba(129, 140, 248, 0.15)' : 'rgba(79, 70, 229, 0.1)',
                fill: true,
                tension: 0.3,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { ticks: { maxRotation: 45 } },
            },
        },
    });
}

const departments = document.getElementById('departmentChart');
if (departments) {
    const data = points(departments);

    new Chart(departments, {
        type: 'bar',
        data: {
            labels: data.map((d) => d.name),
            datasets: [{
                label: 'Mitglieder',
                data: data.map((d) => d.count),
                backgroundColor: data.map((_, i) => palette[i % palette.length].replace('rgb', 'rgba').replace(')', ', 0.5)')),
                borderColor: data.map((_, i) => palette[i % palette.length]),
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}
