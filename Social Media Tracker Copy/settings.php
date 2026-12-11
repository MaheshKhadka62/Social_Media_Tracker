
<?php
require_once "config/auth.php";
require_once "config/db.php";

$message = "";
$error = "";
$passwordMessage = "";
$passwordError = "";

// Update Profile
if (isset($_POST["update_profile"])) {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid name and email address.";
    } else {

        // Check whether email is already used by another user
        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE email = ? AND user_id != ?"
        );

        $check->bind_param("si", $email, $user_id);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {

            $error = "This email address is already registered.";

        } else {

            $stmt = $conn->prepare(
                "UPDATE users
                 SET name = ?, email = ?
                 WHERE user_id = ?"
            );

            $stmt->bind_param("ssi", $name, $email, $user_id);

            if ($stmt->execute()) {
                $message = "Profile updated successfully!";

                // Update session name
                $_SESSION["name"] = $name;
            } else {
                $error = "Unable to update profile.";
            }
        }
    }
}


// Change Password
if (isset($_POST["change_password"])) {

    $current_password = $_POST["current_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Get current password from database
    $stmt = $conn->prepare(
        "SELECT password FROM users WHERE user_id = ?"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $userPassword = $stmt->get_result()->fetch_assoc();

    if (!$userPassword || !password_verify($current_password, $userPassword["password"])) {

        $passwordError = "Current password is incorrect.";

    } elseif (strlen($new_password) < 8) {

        $passwordError = "New password must contain at least 8 characters.";

    } elseif ($new_password !== $confirm_password) {

        $passwordError = "New passwords do not match.";

    } elseif ($new_password === $current_password) {

        $passwordError = "New password must be different from the current password.";

    } else {

        $hashed_password = password_hash(
            $new_password,
            PASSWORD_DEFAULT
        );

        $updateStmt = $conn->prepare(
            "UPDATE users SET password = ? WHERE user_id = ?"
        );

        $updateStmt->bind_param("si", $hashed_password, $user_id);

        if ($updateStmt->execute()) {
            $passwordMessage = "Password updated successfully!";
        } else {
            $passwordError = "Unable to update password.";
        }
    }
}


// Get user information
$stmt = $conn->prepare(
    "SELECT name, email FROM users WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found. Please check your database.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Settings - SocialTrack</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="container">

    <h1>Account Settings</h1>

    <a href="index.php">Back to Dashboard</a>

    <!-- Profile Information -->
    <div class="settings-box">

        <h2>Profile Information</h2>

        <?php if ($message !== "") { ?>
            <p class="success-message">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php } ?>

        <?php if ($error !== "") { ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php } ?>

        <form method="POST">

            <label>Full Name</label>

            <input
                type="text"
                name="name"
                value="<?php echo htmlspecialchars($user['name']); ?>"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                value="<?php echo htmlspecialchars($user['email']); ?>"
                required
            >

            <button type="submit" name="update_profile">
                Save Changes
            </button>

        </form>

    </div>


    <!-- Change Password -->
    <div class="settings-box">

        <h2>Change Password</h2>

        <?php if ($passwordMessage !== "") { ?>
            <p class="success-message">
                <?php echo htmlspecialchars($passwordMessage); ?>
            </p>
        <?php } ?>

        <?php if ($passwordError !== "") { ?>
            <p class="error-message">
                <?php echo htmlspecialchars($passwordError); ?>
            </p>
        <?php } ?>

        <form method="POST">

            <label>Current Password</label>

            <input
                type="password"
                name="current_password"
                required
            >

            <label>New Password</label>

            <input
                type="password"
                name="new_password"
                minlength="8"
                required
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                required
            >

            <button type="submit" name="change_password">
                Update Password
            </button>

        </form>

    </div>

</div>

</body>
</html>
