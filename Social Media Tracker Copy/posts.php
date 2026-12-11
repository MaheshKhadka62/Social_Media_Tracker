
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

// Fetch posts belonging to the logged-in user
$sql = "SELECT
            p.post_id,
            p.caption,
            p.post_date,
            sa.platform,
            sa.username,
            COALESCE(pm.likes, 0) AS likes,
            COALESCE(pm.comments, 0) AS comments
        FROM posts p
        INNER JOIN social_accounts sa
            ON p.account_id = sa.account_id
        LEFT JOIN post_metrics pm
            ON pm.id = (
                SELECT pm2.id
                FROM post_metrics pm2
                WHERE pm2.post_id = p.post_id
                ORDER BY pm2.recorded_at DESC, pm2.id DESC
                LIMIT 1
            )
        WHERE sa.user_id = ?
        ORDER BY p.post_date DESC";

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

    <title>Manage Posts</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="container">

    <h1>Social Media Posts</h1>

    <a href="index.php">Back to Dashboard</a>

    <a href="add_post.php">Add New Post</a>

    <table>

        <thead>

            <tr>
                <th>Platform</th>
                <th>Username</th>
                <th>Caption</th>
                <th>Post Date</th>
                <th>Likes</th>
                <th>Comments</th>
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
                            <?php echo htmlspecialchars($row['caption']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['post_date']); ?>
                        </td>

                        <td>
                            <?php echo (int)$row['likes']; ?>
                        </td>

                        <td>
                            <?php echo (int)$row['comments']; ?>
                        </td>

                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="6">
                        No posts found. Add your first post!
                    </td>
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
