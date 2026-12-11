
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $account_id = filter_input(INPUT_POST, "account_id", FILTER_VALIDATE_INT);
    $caption = trim($_POST["caption"] ?? "");
    $post_date = $_POST["post_date"] ?? "";

    $likes = filter_input(INPUT_POST, "likes", FILTER_VALIDATE_INT);
    $comments = filter_input(INPUT_POST, "comments", FILTER_VALIDATE_INT);

    // Validate form information
    $dateObject = DateTime::createFromFormat('Y-m-d', $post_date);

    if (
        !$account_id || $account_id < 1 ||
        $likes === false || $likes === null || $likes < 0 ||
        $comments === false || $comments === null || $comments < 0 ||
        $caption === "" ||
        strlen($caption) > 5000 ||
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $post_date
    ) {

        $error = "Please enter valid information.";

    } else {

        // Check whether the account belongs to the logged-in user
        $check = $conn->prepare(
            "SELECT account_id FROM social_accounts
             WHERE account_id = ? AND user_id = ?"
        );

        $check->bind_param("ii", $account_id, $user_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {

            $error = "Invalid social media account.";

        } else {

            try {

                // Start transaction
                $conn->begin_transaction();

                // Insert post
                $stmt = $conn->prepare(
                    "INSERT INTO posts
                    (account_id, caption, post_date)
                    VALUES (?, ?, ?)"
                );

                $stmt->bind_param(
                    "iss",
                    $account_id,
                    $caption,
                    $post_date
                );

                $stmt->execute();

                // Get new post ID
                $post_id = $conn->insert_id;

                // Insert initial post metrics
                $metricStmt = $conn->prepare(
                    "INSERT INTO post_metrics
                    (post_id, likes, comments)
                    VALUES (?, ?, ?)"
                );

                $metricStmt->bind_param(
                    "iii",
                    $post_id,
                    $likes,
                    $comments
                );

                $metricStmt->execute();

                // Save both operations
                $conn->commit();

                header("Location: posts.php?success=1");
                exit();

            } catch (Exception $e) {

                $conn->rollback();

                $error = "Unable to save the post. Please try again.";

            }
        }

        $check->close();
    }
}

// Fetch only the logged-in user's accounts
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

    <title>Add Post</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="container">

    <h1>Add Social Media Post</h1>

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

        <label>Post Caption</label>

        <textarea name="caption" maxlength="5000" required></textarea>

        <label>Post Date</label>

        <input type="date" name="post_date" required>

        <label>Likes</label>

        <input type="number" name="likes" min="0" value="0" required>

        <label>Comments</label>

        <input type="number" name="comments" min="0" value="0" required>

        <button type="submit">Save Post</button>

        <a href="posts.php">Cancel</a>

    </form>

</div>

</body>
</html>

<?php

$accountsStmt->close();
$conn->close();

?>
