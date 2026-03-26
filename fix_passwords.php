<?php
// fix_passwords.php - Run this once to reset all passwords
require_once 'config.php';

// List of usernames and their new passwords
$users_to_fix = [
    'admin' => 'admin@123',// Change to actual password
    'kasule' => 'kasule@123', 
    'blonscy' => 'blonscy@123',
    'cynthia' => 'cynthia@123',
    'dawei' => 'dawei@123',
    'were' => 'were@123',
    'abaahoorbert' => 'abaahoorbert@123',
    'AKKY' => 'akky@123',
    'praise' => 'praise@123',
    'ziraye' => 'ziraye@123',
    // Add all affected users
];

foreach ($users_to_fix as $username => $plain_password) {
    $hashed = password_hash($plain_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
    if ($stmt->execute([$hashed, $username])) {
        echo "Password reset for $username<br>";
    } else {
        echo "Failed for $username<br>";
    }
}

echo "Done!";
?>