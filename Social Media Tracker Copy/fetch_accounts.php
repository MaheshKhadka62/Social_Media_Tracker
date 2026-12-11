
<?php

require_once "config/db.php";

// SQL query to fetch account information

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
        ON sa.account_id = m.account_id";

$result = $conn->query($sql);

// Display data

if ($result && $result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        echo "<h3>" . htmlspecialchars($row['platform']) . "</h3>";

        echo "Username: " . htmlspecialchars($row['username']) . "<br>";

        echo "Followers: " . $row['followers'] . "<br>";

        echo "Following: " . $row['following'] . "<br>";

        echo "Likes: " . $row['likes'] . "<br>";

        echo "Comments: " . $row['comments'] . "<br>";

        echo "Total Posts: " . $row['total_posts'] . "<br>";

        echo "<hr>";
    }

} else {
    echo "No social media accounts found.";
}

$conn->close();

?>
