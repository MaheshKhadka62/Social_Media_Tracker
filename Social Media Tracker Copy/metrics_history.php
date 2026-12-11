
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

// Fetch metrics belonging to the logged-in user
$sql = "SELECT
            social_accounts.platform,
            social_accounts.username,
            metrics.followers,
            metrics.following,
            metrics.likes,
            metrics.comments,
            metrics.total_posts,
            metrics.recorded_at
        FROM metrics
        INNER JOIN social_accounts
        ON metrics.account_id = social_accounts.account_id
        WHERE social_accounts.user_id = ?
        ORDER BY metrics.recorded_at DESC, metrics.metric_id DESC";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Metrics History</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="container">

    <h1>Social Media Metrics History</h1>

    <a href="index.php">Back to Dashboard</a>

    <a href="add_metrics.php">Add New Metrics</a>

    <table>

        <thead>

            <tr>
                <th>Platform</th>
                <th>Username</th>
                <th>Followers</th>
                <th>Following</th>
                <th>Likes</th>
                <th>Comments</th>
                <th>Total Posts</th>
                <th>Recorded At</th>
            </tr>

        </thead>

        <tbody>

            <?php if ($result && $result->num_rows > 0) { ?>

                <?php while ($row = $result->fetch_assoc()) { ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($row['platform']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['username']); ?>
                        </td>

                        <td>
                            <?php echo (int)$row['followers']; ?>
                        </td>

                        <td>
                            <?php echo (int)$row['following']; ?>
                        </td>

                        <td>
                            <?php echo (int)$row['likes']; ?>
                        </td>

                        <td>
                            <?php echo (int)$row['comments']; ?>
                        </td>

                        <td>
                            <?php echo (int)$row['total_posts']; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['recorded_at']); ?>
                        </td>

                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="8">No metrics history found.</td>
                </tr>

            <?php } ?>

        </tbody>

    </table>

</div>

</body>
</html>

<?php

$stmt->close();
$conn->close();

?>
