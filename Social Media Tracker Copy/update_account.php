
<?php

// Check login session
require_once "config/auth.php";

// Database connection
require_once "config/db.php";

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: accounts.php");
    exit();
}

// Get form data
$id = filter_input(INPUT_POST, 'account_id', FILTER_VALIDATE_INT);

$platform = trim($_POST['platform'] ?? '');
$username = trim($_POST['username'] ?? '');

$allowedPlatforms = [
    'Instagram',
    'Facebook',
    'LinkedIn',
    'YouTube'
];

// Validate information
if (
    !$id ||
    $id < 1 ||
    !in_array($platform, $allowedPlatforms, true) ||
    $username === '' ||
    strlen($username) > 100
) {
    die("Invalid account information.");
}

// Update only the logged-in user's account
$stmt = $conn->prepare(
    "UPDATE social_accounts
     SET platform = ?, username = ?
     WHERE account_id = ? AND user_id = ?"
);

$stmt->bind_param(
    "ssii",
    $platform,
    $username,
    $id,
    $user_id
);

if ($stmt->execute()) {

    // Check whether the account belongs to this user
    if ($stmt->affected_rows >= 0) {

        header("Location: accounts.php?success=1");
        exit();

    }

} else {

    echo "Error updating account.";

}

$stmt->close();
$conn->close();

?>
