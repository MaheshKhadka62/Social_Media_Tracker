
function showMessage() {
    alert("Account management will be added in the next step!");
}

// Social Media Performance Chart

const ctx = document.getElementById('performanceChart');

new Chart(ctx, {
    type: 'line',

    data: {
        labels: ['Monday', 'Tuesday', 'Wednesday',
                 'Thursday', 'Friday', 'Saturday', 'Sunday'],

        datasets: [
            {
                label: 'Likes',
                data: [300, 450, 380, 550, 480, 650, 750],
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                fill: true,
                tension: 0.4
            },
            {
                label: 'Comments',
                data: [40, 60, 55, 80, 70, 100, 120],
                borderColor: '#16a34a',
                backgroundColor: 'rgba(22, 163, 74, 0.1)',
                fill: true,
                tension: 0.4
            }
        ]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
