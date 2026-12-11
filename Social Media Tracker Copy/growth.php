
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

// Get selected period
$period = isset($_GET['period']) ? (int)$_GET['period'] : 7;

if (!in_array($period, [7, 30, 90], true)) {
    $period = 7;
}

// Fetch growth data for logged-in user
$sql = "SELECT
            sa.platform,
            m.followers,
            m.recorded_at
        FROM metrics m
        INNER JOIN social_accounts sa
            ON m.account_id = sa.account_id
        WHERE sa.user_id = ?
          AND m.recorded_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ORDER BY m.recorded_at ASC";

$stmt = $conn->prepare($sql);

$stmt->bind_param("ii", $user_id, $period);

$stmt->execute();

$result = $stmt->get_result();

$platformData = [];

while ($row = $result->fetch_assoc()) {

    $platform = $row['platform'];

    $date = date("d M", strtotime($row['recorded_at']));

    $platformData[$platform]['labels'][] = $date;

    $platformData[$platform]['followers'][] = (int)$row['followers'];

}

// Platform colors
$colors = [
    'Instagram' => '#E1306C',
    'Facebook' => '#1877F2',
    'LinkedIn' => '#0A66C2',
    'YouTube' => '#FF0000'
];

// Prepare chart datasets
$datasets = [];

foreach ($platformData as $platform => $data) {

    $datasets[] = [
        'label' => $platform,
        'data' => $data['followers'],
        'borderColor' => $colors[$platform] ?? '#555555',
        'fill' => false,
        'tension' => 0.3
    ];

}

// Prepare chart labels
$labels = [];

foreach ($platformData as $data) {

    $labels = array_merge($labels, $data['labels']);

}

$labels = array_values(array_unique($labels));

sort($labels);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Social Media Growth</title>

    <link rel="stylesheet" href="assets/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<div class="container">

    <h1>Social Media Growth Analysis</h1>

    <a href="index.php">Back to Dashboard</a>

    <div class="period-buttons">

        <a href="growth.php?period=7">7 Days</a>

        <a href="growth.php?period=30">30 Days</a>

        <a href="growth.php?period=90">90 Days</a>

    </div>

    <div class="chart-box">

        <h2>Platform-wise Followers Growth</h2>

        <?php if (empty($datasets)) { ?>

            <p>No growth data available for this period.</p>

        <?php } else { ?>

            <canvas id="growthChart"></canvas>

        <?php } ?>

    </div>

</div>

<?php if (!empty($datasets)) { ?>

<script>

const labels = <?php echo json_encode($labels); ?>;

const datasets = <?php echo json_encode($datasets); ?>;

new Chart(document.getElementById('growthChart'), {

    type: 'line',

    data: {
        labels: labels,
        datasets: datasets
    },

    options: {

        responsive: true,

        interaction: {
            mode: 'index',
            intersect: false
        },

        scales: {

            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Number of Followers'
                }
            },

            x: {
                title: {
                    display: true,
                    text: 'Date'
                }
            }

        }

    }

});

</script>

<?php } ?>

</body>
</html>

<?php

$stmt->close();
$conn->close();

?>
