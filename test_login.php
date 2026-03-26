<?php
// test_login.php - Remove after testing
require_once 'config.php';

$username = 'hemma'; // Test with one of your users
$password = 'the_password_you_used'; // The actual password you typed during registration

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user) {
    echo "User found: " . $user['username'] . "<br>";
    echo "Stored hash: " . $user['password'] . "<br>";
    echo "Password verify: " . (password_verify($password, $user['password']) ? 'SUCCESS' : 'FAILED') . "<br>";
    
    // Also try with any accidental spaces
    $password_trimmed = trim($password);
    echo "With trim: " . (password_verify($password_trimmed, $user['password']) ? 'SUCCESS' : 'FAILED') . "<br>";
} else {
    echo "User not found!";
}
?>