<?php
/**
 * Hava Durumu API Fonksiyonları
 * OpenWeatherMap API kullanıyor
 * Ücretsiz API key almak için: https://openweathermap.org/api
 */

define('WEATHER_API_KEY', 'YOUR_API_KEY_HERE');
define('WEATHER_API_URL', 'https://api.openweathermap.org/data/2.5/forecast');

/**
 * Şehir adına göre hava durumu bilgisi getirir
 * @param string $city Şehir adı (örn: "Istanbul")
 * @param string $date Tarih (Y-m-d formatında)
 * @return array|null Hava durumu bilgileri veya null
 */
function getWeatherByCity($city, $date = null) {
    // API key kontrolü
    if (WEATHER_API_KEY === 'YOUR_API_KEY_HERE') {
        // API key yoksa örnek veri döndür
        return getSampleWeather($city, $date);
    }
    
    try {
        $url = WEATHER_API_URL . "?q=" . urlencode($city) . "&appid=" . WEATHER_API_KEY . "&units=metric&lang=tr";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200 || !$response) {
            return getSampleWeather($city, $date);
        }
        
        $data = json_decode($response, true);
        
        if (!$data || !isset($data['list'])) {
            return getSampleWeather($city, $date);
        }
        
        // Belirli bir tarih için hava durumu bul
        if ($date) {
            $targetDate = date('Y-m-d', strtotime($date));
            foreach ($data['list'] as $forecast) {
                $forecastDate = date('Y-m-d', $forecast['dt']);
                if ($forecastDate === $targetDate) {
                    return formatWeatherData($forecast, $city);
                }
            }
        }
        
        // İlk tahmini döndür
        return formatWeatherData($data['list'][0], $city);
        
    } catch (Exception $e) {
        return getSampleWeather($city, $date);
    }
}

/**
 * Hava durumu verisini formatlar
 */
function formatWeatherData($data, $city) {
    $weather = [
        'city' => $city,
        'temperature' => round($data['main']['temp']),
        'description' => ucfirst($data['weather'][0]['description']),
        'icon' => getWeatherIcon($data['weather'][0]['main'], $data['weather'][0]['icon']),
        'humidity' => $data['main']['humidity'],
        'wind_speed' => round($data['wind']['speed'] * 3.6), // m/s to km/h
        'date' => date('d.m.Y', $data['dt'])
    ];
    
    return $weather;
}

/**
 * Hava durumu ikonunu belirler
 */
function getWeatherIcon($main, $icon) {
    $iconMap = [
        'Clear' => 'fa-sun',
        'Clouds' => 'fa-cloud',
        'Rain' => 'fa-cloud-rain',
        'Drizzle' => 'fa-cloud-rain',
        'Thunderstorm' => 'fa-bolt',
        'Snow' => 'fa-snowflake',
        'Mist' => 'fa-smog',
        'Fog' => 'fa-smog',
        'Haze' => 'fa-smog'
    ];
    
    return $iconMap[$main] ?? 'fa-cloud-sun';
}

/**
 * Örnek hava durumu verisi (API key yoksa)
 */
function getSampleWeather($city, $date = null) {
    $conditions = [
        ['temp' => 25, 'desc' => 'Güneşli', 'icon' => 'fa-sun'],
        ['temp' => 18, 'desc' => 'Yağmurlu', 'icon' => 'fa-cloud-rain'],
        ['temp' => 22, 'desc' => 'Parçalı Bulutlu', 'icon' => 'fa-cloud-sun'],
        ['temp' => 20, 'desc' => 'Bulutlu', 'icon' => 'fa-cloud'],
        ['temp' => 15, 'desc' => 'Rüzgarlı', 'icon' => 'fa-wind']
    ];
    
    $random = $conditions[array_rand($conditions)];
    
    return [
        'city' => $city,
        'temperature' => $random['temp'],
        'description' => $random['desc'],
        'icon' => $random['icon'],
        'humidity' => rand(40, 80),
        'wind_speed' => rand(10, 30),
        'date' => $date ? date('d.m.Y', strtotime($date)) : date('d.m.Y')
    ];
}

