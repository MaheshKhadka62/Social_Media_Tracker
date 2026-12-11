
<?php

// Check login session
require_once "config/auth.php";

// Connect to database
require_once "config/db.php";

// Fetch only the logged-in user's accounts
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

        WHERE sa.user_id = ?

        ORDER BY sa.account_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if (!$result) {
    die("Query failed: " . $conn->error);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Accounts</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="container">

    <aside class="sidebar">

        <h2>SocialTrack</h2>

        <nav>

            <a href="index.php">Dashboard</a>

            <a href="accounts.php" class="active">Social Accounts</a>

            <a href="posts.php">Posts</a>

            <a href="analytics.php">Analytics</a>

            <a href="settings.php">Settings</a>

            <a href="logout.php">Logout</a>

        </nav>

    </aside>

    <main class="main-content">

        <header>

            <div>

                <h1>Social Media Accounts</h1>

                <p>Manage your social media profiles</p>

            </div>

            <a href="add_account.php" class="add-btn">
                + Add Account
            </a>

        </header>

        <?php if (isset($_GET['success'])): ?>

            <p class="success-message">
                Account operation completed successfully!
            </p>

        <?php endif; ?>

        <section class="account-section">

            <h2>All Accounts</h2>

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
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($row['platform']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row['username']); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)($row['followers'] ?? 0)); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)($row['following'] ?? 0)); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)($row['likes'] ?? 0)); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)($row['comments'] ?? 0)); ?>
                                </td>

                                <td>
                                    <?php echo number_format((int)($row['total_posts'] ?? 0)); ?>
                                </td>

                                <td>

                                    <a href="edit_account.php?id=<?php echo (int)$row['account_id']; ?>">
                                        Edit
                                    </a>

                                    <form action="delete_account.php"
                                          method="POST"
                                          style="display:inline;"
                                          onsubmit="return confirm('Are you sure you want to delete this account?');">

                                        <input
                                            type="hidden"
                                            name="account_id"
                                            value="<?php echo (int)$row['account_id']; ?>"
                                        >

                                        <button type="submit" class="delete-btn">
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8">No accounts found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
