
<?php
require_once "config/auth.php";
require_once "config/db.php";

// Fetch only the logged-in user's social media accounts
$sql = "SELECT
            sa.account_id,
            sa.platform,
            sa.username,
            m.followers,
            m.following,
            m.likes,
            m.comments,
            m.total_posts
        FROM social_accounts sa
        LEFT JOIN metrics m
        ON m.metric_id = (
            SELECT m2.metric_id
            FROM metrics m2
            WHERE m2.account_id = sa.account_id
            ORDER BY m2.recorded_at DESC, m2.metric_id DESC
            LIMIT 1
        )
        WHERE sa.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$accounts = [];

$totalFollowers = 0;
$totalFollowing = 0;
$totalLikes = 0;
$totalComments = 0;
$totalPosts = 0;

while ($row = $result->fetch_assoc()) {

    $accounts[] = $row;

    $totalFollowers += (int)$row['followers'];
    $totalFollowing += (int)$row['following'];
    $totalLikes += (int)$row['likes'];
    $totalComments += (int)$row['comments'];
    $totalPosts += (int)$row['total_posts'];
}


// Prepare chart data
$chartLabels = [];
$followersData = [];
$likesData = [];

$chartSql = "SELECT
                sa.platform,
                sa.username,
                m.followers,
                m.likes
             FROM social_accounts sa
             LEFT JOIN metrics m
                ON m.metric_id = (
                    SELECT m2.metric_id
                    FROM metrics m2
                    WHERE m2.account_id = sa.account_id
                    ORDER BY m2.recorded_at DESC, m2.metric_id DESC
                    LIMIT 1
                )
             WHERE sa.user_id = ?";

$chartStmt = $conn->prepare($chartSql);
$chartStmt->bind_param("i", $user_id);
$chartStmt->execute();

$chartResult = $chartStmt->get_result();

while ($row = $chartResult->fetch_assoc()) {

    $chartLabels[] = $row['platform'];
    $followersData[] = (int)($row['followers'] ?? 0);
    $likesData[] = (int)($row['likes'] ?? 0);
}
?>



<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Social Media Tracker</title>

    <link rel="stylesheet"
          href="assets/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<div class="container">

    <!-- Sidebar -->

    <aside class="sidebar">

        <h2>SocialTrack</h2>

        <nav>

            <a href="index.php" class="active">Dashboard</a>

            <a href="accounts.php">Social Accounts</a>
            <a href="add_metrics.php">Add Metrics</a>
            <a href="metrics_history.php">Metrics History</a>
            <a href="growth.php">Growth Analysis</a>
            <a href="posts.php">Manage Posts</a>
            <a href="analytics.php">Analytics</a>
            <a href="logout.php">Logout</a>


            <a href="settings.php">Settings</a>

        </nav>

    </aside>


    <!-- Main Content -->

    <main class="main-content">

        <header>
            <div class="quick-actions">

                <a href="add_account.php" class="action-btn">
                    + Add Account
                </a>

                <a href="add_metrics.php" class="action-btn">
                    + Update Metrics
                </a>

                <a href="add_post.php" class="action-btn">
                    + Add Post
                </a>

                <a href="posts.php" class="action-btn">
                    View All Posts
                </a>

            </div>

            <div>

                <h1>Dashboard</h1>

                <p>Welcome to your Social Media Tracker</p>

            </div>

            <button class="add-btn"
                    onclick="showMessage()">

                + Add Account

            </button>

        </header>


        <!-- Statistics Cards -->

        <section class="stats">

            <div class="card">

                <h3>Total Followers</h3>

                <h2>
                    <?php echo number_format($totalFollowers); ?>
                </h2>

                <p>Across all platforms</p>

            </div>


            <div class="card">

                <h3>Total Following</h3>

                <h2>
                    <?php echo number_format($totalFollowing); ?>
                </h2>

                <p>Across all platforms</p>

            </div>


            <div class="card">

                <h3>Total Likes</h3>

                <h2>
                    <?php echo number_format($totalLikes); ?>
                </h2>

                <p>Total engagement likes</p>

            </div>


            <div class="card">

                <h3>Total Comments</h3>

                <h2>
                    <?php echo number_format($totalComments); ?>
                </h2>

                <p>Total engagement comments</p>

            </div>

            <div class="charts-container">

                <div class="chart-box">
                    <h2>Followers Overview</h2>
                <canvas id="followersChart"></canvas>
                </div>

                <div class="chart-box">
                    <h2>Likes Overview</h2>
                    <canvas id="likesChart"></canvas>
                </div>

            </div>

        </section>


        <!-- Performance Chart -->

        <section class="chart-section">

            <h2>Social Media Performance</h2>

            <canvas id="performanceChart"></canvas>

        </section>


        <!-- Social Media Accounts -->

        <section class="account-section">

            <h2>Social Media Accounts</h2>

            <table>

                <thead>

                    <tr>

                        <th>Platform</th>

                        <th>Username</th>

                        <th>Followers</th>

                        <th>Following</th>

                        <th>Likes</th>

                        <th>Comments</th>

                        <th>Posts</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (count($accounts) > 0): ?>

                        <?php foreach ($accounts as $account): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($account['platform']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($account['username']); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)$account['followers']); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)$account['following']); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)$account['likes']); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)$account['comments']); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)$account['total_posts']); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7">
                                No social media accounts found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>


<script>

// Get account information from PHP

const platformNames = <?php
    echo json_encode(
        array_column($accounts, 'platform'),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    );
?>;

const followersData = <?php
    echo json_encode(
        array_map('intval', array_column($accounts, 'followers'))
    );
?>;

const likesData = <?php
    echo json_encode(
        array_map('intval', array_column($accounts, 'likes'))
    );
?>;


// Create dynamic chart

const ctx = document.getElementById('performanceChart');

new Chart(ctx, {

    type: 'bar',

    data: {

        labels: platformNames,

        datasets: [

            {
                label: 'Followers',

                data: followersData,

                backgroundColor: '#2563eb'
            },

            {
                label: 'Likes',

                data: likesData,

                backgroundColor: '#16a34a'
            }

        ]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        scales: {

            y: {
                beginAtZero: true
            }

        }

    }

});


function showMessage() {

    alert("Account management will be available soon!");

}

const labels = <?php echo json_encode($chartLabels); ?>;
const followers = <?php echo json_encode($followersData); ?>;
const likes = <?php echo json_encode($likesData); ?>;

new Chart(document.getElementById('followersChart'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Followers',
            data: followers,
            backgroundColor: '#3b82f6'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

new Chart(document.getElementById('likesChart'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Likes',
            data: likes,
            backgroundColor: '#16a34a'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});


</script>

</body>

</html>

<?php

$conn->close();

?>
