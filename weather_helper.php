<?php
/**
 * Weather Helper – Fetches real-time weather data from OpenWeatherMap
 * Includes caching to reduce API calls and graceful fallback if API fails
 */

// Ensure config is loaded (contains WEATHER_API_KEY and DEFAULT_LOCATION)
if (!defined('WEATHER_API_KEY')) {
    require_once 'config.php';
}

/**
 * Get weather data for a location
 * @param string|null $location City name (e.g., "London,uk") or "lat,lon" coordinates
 * @return array Weather data or error information
 */
function getWeatherData($location = null) {
    // Use default location if none provided
    if (!$location) {
        $location = defined('DEFAULT_LOCATION') ? DEFAULT_LOCATION : 'London,uk';
    }

    $apiKey = defined('WEATHER_API_KEY') ? WEATHER_API_KEY : '';
    if (empty($apiKey) || $apiKey === 'your_api_key_here') {
        return [
            'error' => true,
            'message' => 'Weather API key not configured',
            'temperature' => '--',
            'description' => 'Unavailable',
            'emoji' => '🌡️'
        ];
    }

    // Create a cache key based on location
    $cacheKey = 'weather_' . md5($location);
    $cacheFile = sys_get_temp_dir() . '/' . $cacheKey . '.cache';
    $cacheTime = 1800; // 30 minutes cache (free API has limits)

    // Check if we have a valid cache
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
        return unserialize(file_get_contents($cacheFile));
    }

    // Determine if location is coordinates or city name
    if (strpos($location, ',') !== false && is_numeric(trim(explode(',', $location)[0]))) {
        $parts = explode(',', $location);
        $lat = trim($parts[0]);
        $lon = trim($parts[1]);
        $url = "https://api.openweathermap.org/data/2.5/weather?lat={$lat}&lon={$lon}&appid={$apiKey}&units=" . (defined('WEATHER_UNITS') ? WEATHER_UNITS : 'metric');
    } else {
        $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($location) . "&appid={$apiKey}&units=" . (defined('WEATHER_UNITS') ? WEATHER_UNITS : 'metric');
    }

    // Set timeout for API call
    $context = stream_context_create([
        'http' => [
            'timeout' => 5, // seconds
            'user_agent' => 'Attendance System/2.0'
        ]
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        $error = error_get_last();
        $data = [
            'error' => true,
            'message' => 'Unable to fetch weather data',
            'temperature' => '--',
            'description' => 'Offline',
            'emoji' => '🌡️'
        ];
        // Still cache the error briefly to avoid hammering API
        file_put_contents($cacheFile, serialize($data));
        return $data;
    }

    $data = json_decode($response, true);
    if (!$data || isset($data['cod']) && $data['cod'] != 200) {
        $msg = isset($data['message']) ? $data['message'] : 'Unknown error';
        $data = [
            'error' => true,
            'message' => "Weather API error: $msg",
            'temperature' => '--',
            'description' => 'Error',
            'emoji' => '🌡️'
        ];
        file_put_contents($cacheFile, serialize($data));
        return $data;
    }

    // Extract relevant information
    $temp = round($data['main']['temp']);
    $description = $data['weather'][0]['description'];
    $icon = $data['weather'][0]['icon'];
    $city = $data['name'];
    $country = $data['sys']['country'];

    // Map icon to emoji
    $iconMap = [
        '01d' => '☀️', '01n' => '🌙',
        '02d' => '⛅', '02n' => '☁️',
        '03d' => '☁️', '03n' => '☁️',
        '04d' => '☁️', '04n' => '☁️',
        '09d' => '🌧️', '09n' => '🌧️',
        '10d' => '🌦️', '10n' => '🌧️',
        '11d' => '⛈️', '11n' => '⛈️',
        '13d' => '❄️', '13n' => '❄️',
        '50d' => '🌫️', '50n' => '🌫️',
    ];
    $emoji = isset($iconMap[$icon]) ? $iconMap[$icon] : '🌡️';

    $unitSymbol = (defined('WEATHER_UNITS') && WEATHER_UNITS === 'imperial') ? '°F' : '°C';

    $result = [
        'error' => false,
        'location' => "$city, $country",
        'temperature' => $temp . $unitSymbol,
        'description' => ucfirst($description),
        'icon' => $icon,
        'emoji' => $emoji,
        'raw' => $data
    ];

    // Cache the result
    file_put_contents($cacheFile, serialize($result));

    return $result;
}

/**
 * Get a formatted weather string for display
 * @param string|null $location
 * @return string e.g., "☀️ 24°C Clear"
 */
function getWeatherString($location = null) {
    $data = getWeatherData($location);
    if ($data['error']) {
        return '🌡️ Weather unavailable';
    }
    return $data['emoji'] . ' ' . $data['temperature'] . ' ' . $data['description'];
}

/**
 * Get weather with location name
 * @param string|null $location
 * @return string e.g., "London, UK: ☀️ 24°C Clear"
 */
function getWeatherWithLocation($location = null) {
    $data = getWeatherData($location);
    if ($data['error']) {
        return 'Weather: Unavailable';
    }
    return $data['location'] . ': ' . $data['emoji'] . ' ' . $data['temperature'] . ' ' . $data['description'];
}