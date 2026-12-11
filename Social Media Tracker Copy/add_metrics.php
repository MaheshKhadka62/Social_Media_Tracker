
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $account_id = filter_input(INPUT_POST, "account_id", FILTER_VALIDATE_INT);
    $followers = filter_input(INPUT_POST, "followers", FILTER_VALIDATE_INT);
    $following = filter_input(INPUT_POST, "following", FILTER_VALIDATE_INT);
    $likes = filter_input(INPUT_POST, "likes", FILTER_VALIDATE_INT);
    $comments = filter_input(INPUT_POST, "comments", FILTER_VALIDATE_INT);
    $total_posts = filter_input(INPUT_POST, "total_posts", FILTER_VALIDATE_INT);

    // Validate values
    if (
        !$account_id || $account_id < 1 ||
        $followers === false || $followers === null || $followers < 0 ||
        $following === false || $following === null || $following < 0 ||
        $likes === false || $likes === null || $likes < 0 ||
        $comments === false || $comments === null || $comments < 0 ||
        $total_posts === false || $total_posts === null || $total_posts < 0
    ) {

        $error = "Please enter valid values.";

    } else {

        // Check account ownership
        $check = $conn->prepare(
            "SELECT account_id FROM social_accounts
             WHERE account_id = ? AND user_id = ?"
        );

        $check->bind_param("ii", $account_id, $user_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows === 0) {

            $error = "Please select a valid account.";

        } else {

            // Insert new metrics record
            $stmt = $conn->prepare(
                "INSERT INTO metrics
                (account_id, followers, following, likes, comments, total_posts)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iiiiii",
                $account_id,
                $followers,
                $following,
                $likes,
                $comments,
                $total_posts
            );

            if ($stmt->execute()) {

                header("Location: index.php?success=1");
                exit();

            } else {

                $error = "Unable to save metrics.";

            }

            $stmt->close();
        }

        $check->close();
    }
}

// Fetch only logged-in user's accounts
$accountsStmt = $conn->prepare(
    "SELECT account_id, platform, username
     FROM social_accounts
     WHERE user_id = ?
     ORDER BY account_id DESC"
);

$accountsStmt->bind_param("i", $user_id);
$accountsStmt->execute();

$accounts = $accountsStmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Social Media Metrics</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="container">

    <h1>Add Social Media Metrics</h1>

    <?php if ($error !== "") { ?>

        <p class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php } ?>

    <form method="POST" class="account-form">

        <label>Select Account</label>

        <select name="account_id" required>

            <option value="">Choose Account</option>

            <?php while ($row = $accounts->fetch_assoc()) { ?>

                <option value="<?php echo (int)$row['account_id']; ?>">

                    <?php echo htmlspecialchars(
                        $row['platform'] . " - " . $row['username']
                    ); ?>

                </option>

            <?php } ?>

        </select>

        <label>Followers</label>
        <input type="number" name="followers" min="0" required>

        <label>Following</label>
        <input type="number" name="following" min="0" required>

        <label>Likes</label>
        <input type="number" name="likes" min="0" required>

        <label>Comments</label>
        <input type="number" name="comments" min="0" required>

        <label>Total Posts</label>
        <input type="number" name="total_posts" min="0" required>

        <button type="submit">Save Metrics</button>

        <a href="index.php">Cancel</a>

    </form>

</div>

</body>
</html>

<?php

$accountsStmt->close();
$conn->close();

?>
