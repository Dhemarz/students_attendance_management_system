<?php
// config.php
$host = '';
$dbname = 'attendance_system';
$username = 'root';        // your MySQL username
$password = '';            // your MySQL password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ========== WEATHER API CONFIGURATION ==========
// Get your free API key from https://openweathermap.org/api
define('WEATHER_API_KEY', '955a1bb88e56a45ad0a7e3e7089c910b');  // Replace with your actual API key

// Default location (city name or "lat,lon")
define('DEFAULT_LOCATION', 'Kampala,ug');  // Change to your city

// Units: 'metric' for Celsius, 'imperial' for Fahrenheit
define('WEATHER_UNITS', 'metric');
?>