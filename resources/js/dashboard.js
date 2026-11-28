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

Chart.defaults.color = dark ? '#9aa6ae' : '#6b7881';
Chart.defaults.borderColor = dark ? 'rgba(75, 85, 99, 0.5)' : 'rgba(229, 231, 235, 1)';
Chart.defaults.font.family = '"IBM Plex Sans", ui-sans-serif, system-ui, sans-serif';

const accent = dark ? 'rgb(69, 176, 184)' : 'rgb(26, 116, 125)';
const palette = [
    '#1a747d', '#d98b2b', '#6b7fd1', '#c4574a', '#5a9e6f',
    '#8a6bb0', '#2e9cb5', '#b8a13a', '#a05c7b', '#7c8b95',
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
                backgroundColor: dark ? 'rgba(69, 176, 184, 0.18)' : 'rgba(26, 116, 125, 0.1)',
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
