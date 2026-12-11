
<?php
require_once "config/auth.php";
require_once "config/db.php";

// Total number of posts
$postStmt = $conn->prepare(
    "SELECT COUNT(*) AS total_posts
     FROM posts p
     INNER JOIN social_accounts sa
     ON p.account_id = sa.account_id
     WHERE sa.user_id = ?"
);

$postStmt->bind_param("i", $user_id);
$postStmt->execute();

$postResult = $postStmt->get_result();
$totalPosts = $postResult->fetch_assoc()['total_posts'] ?? 0;


// Get the latest likes and comments for each post
$engagementStmt = $conn->prepare(
    "SELECT
        COALESCE(SUM(pm.likes), 0) AS total_likes,
        COALESCE(SUM(pm.comments), 0) AS total_comments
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
     WHERE sa.user_id = ?"
);

$engagementStmt->bind_param("i", $user_id);
$engagementStmt->execute();

$engagement = $engagementStmt->get_result()->fetch_assoc();

$totalLikes = $engagement['total_likes'] ?? 0;
$totalComments = $engagement['total_comments'] ?? 0;


// Get top-performing posts
$topPostsStmt = $conn->prepare(
    "SELECT
        p.caption,
        sa.platform,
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
     ORDER BY (COALESCE(pm.likes, 0) +
               COALESCE(pm.comments, 0)) DESC
     LIMIT 5"
);

$topPostsStmt->bind_param("i", $user_id);
$topPostsStmt->execute();

$topPosts = $topPostsStmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Social Media Analytics</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="container">

    <h1>Social Media Analytics</h1>

    <a href="index.php">Back to Dashboard</a>

    <div class="analytics-cards">

        <div class="analytics-card">
            <h3>Total Posts</h3>
            <h2><?php echo (int)$totalPosts; ?></h2>
        </div>

        <div class="analytics-card">
            <h3>Total Likes</h3>
            <h2><?php echo (int)$totalLikes; ?></h2>
        </div>

        <div class="analytics-card">
            <h3>Total Comments</h3>
            <h2><?php echo (int)$totalComments; ?></h2>
        </div>

        <div class="analytics-card">
            <h3>Total Engagement</h3>
            <h2><?php echo (int)($totalLikes + $totalComments); ?></h2>
        </div>

    </div>

    <h2>Top Performing Posts</h2>

    <table>
        <thead>
            <tr>
                <th>Platform</th>
                <th>Caption</th>
                <th>Likes</th>
                <th>Comments</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($topPosts && $topPosts->num_rows > 0) { ?>

            <?php while ($row = $topPosts->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['platform']); ?></td>
                    <td><?php echo htmlspecialchars($row['caption']); ?></td>
                    <td><?php echo (int)$row['likes']; ?></td>
                    <td><?php echo (int)$row['comments']; ?></td>
                </tr>
            <?php } ?>

        <?php } else { ?>
            <tr>
                <td colspan="4">No posts available.</td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

</div>

</body>
</html>
