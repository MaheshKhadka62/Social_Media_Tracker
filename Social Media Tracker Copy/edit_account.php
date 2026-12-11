
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

// Get account ID from URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid account ID.");
}

// Fetch only the logged-in user's account
$stmt = $conn->prepare(
    "SELECT * FROM social_accounts
     WHERE account_id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$account = $result->fetch_assoc();

if (!$account) {
    die("Account not found or access denied.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Account</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

<div class="main-content">

    <h1>Edit Social Media Account</h1>

    <form action="update_account.php"
          method="POST"
          class="account-form">

        <input
            type="hidden"
            name="account_id"
            value="<?php echo (int)$account['account_id']; ?>"
        >

        <label>Social Media Platform</label>

        <select name="platform" required>

            <?php
            $platforms = [
                'Instagram',
                'Facebook',
                'LinkedIn',
                'YouTube'
            ];
            ?>

            <?php foreach ($platforms as $platform): ?>

                <option
                    value="<?php echo htmlspecialchars($platform); ?>"
                    <?php echo $account['platform'] === $platform ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($platform); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Username</label>

        <input
            type="text"
            name="username"
            value="<?php echo htmlspecialchars($account['username']); ?>"
            maxlength="100"
            required
        >

        <button type="submit" class="add-btn">
            Update Account
        </button>

        <a href="accounts.php">Cancel</a>

    </form>

</div>

</body>

</html>

<?php
$conn->close();
?>
