
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $platform = trim($_POST['platform'] ?? '');
    $username = trim($_POST['username'] ?? '');

    $allowedPlatforms = [
        'Instagram',
        'Facebook',
        'LinkedIn',
        'YouTube'
    ];

    if (
        !in_array($platform, $allowedPlatforms, true) ||
        $username === '' ||
        strlen($username) > 100
    ) {

        $error = "Please enter valid account details.";

    } else {

        try {

            $conn->begin_transaction();

            // Insert account for logged-in user
            $stmt = $conn->prepare(
                "INSERT INTO social_accounts
                (user_id, platform, username)
                VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "iss",
                $user_id,
                $platform,
                $username
            );

            $stmt->execute();

            // Get newly created account ID
            $account_id = $conn->insert_id;

            // Insert initial metrics
            $stmt2 = $conn->prepare(
                "INSERT INTO metrics
                (account_id, followers, following, likes, comments, total_posts)
                VALUES (?, 0, 0, 0, 0, 0)"
            );

            $stmt2->bind_param("i", $account_id);

            $stmt2->execute();

            // Save both database operations
            $conn->commit();

            header("Location: accounts.php?success=1");
            exit();

        } catch (Exception $e) {

            $conn->rollback();

            $error = "Unable to add account. Please try again.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Social Account</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="main-content">

    <h1>Add Social Media Account</h1>

    <p>Enter your social media account information.</p>

    <?php if ($error !== ''): ?>

        <p class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php endif; ?>

    <form method="POST" class="account-form">

        <label>Social Media Platform</label>

        <select name="platform" required>

            <option value="">Select Platform</option>
            <option value="Instagram">Instagram</option>
            <option value="Facebook">Facebook</option>
            <option value="LinkedIn">LinkedIn</option>
            <option value="YouTube">YouTube</option>

        </select>

        <label>Username</label>

        <input
            type="text"
            name="username"
            maxlength="100"
            placeholder="Enter username"
            required
        >

        <button type="submit" class="add-btn">
            Save Account
        </button>

        <a href="accounts.php">Cancel</a>

    </form>

</div>

</body>
</html>

<?php
$conn->close();
?>
