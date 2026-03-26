<?php
require_once 'weather_helper.php';
echo getWeatherString(); // Should display weather
echo "\n";
echo getWeatherWithLocation('New York,us');