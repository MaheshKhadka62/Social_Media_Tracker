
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

// Get account ID
$id = filter_input(INPUT_POST, 'account_id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid account ID.");
}

try {

    // Start database transaction
    $conn->begin_transaction();

    // Delete only the logged-in user's account
    $stmt = $conn->prepare(
        "DELETE FROM social_accounts
         WHERE account_id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {

        // Delete successful
        $conn->commit();

        header("Location: accounts.php?success=1");
        exit();

    } else {

        // Account not found or does not belong to user
        $conn->rollback();

        die("Account not found or access denied.");

    }

} catch (Exception $e) {

    $conn->rollback();

    die("Unable to delete account. Please try again.");

}

$stmt->close();
$conn->close();

?>
