<?php
$url = "https://image.tmdb.org/t/p/w500/5Y6zABrc5mfwT8P72T8E8I9h6zD.jpg";
$target = __DIR__ . "/test.jpg";

echo "Тест скачивания: $url\n";

$methods = [];

// 1. file_get_contents
$data = @file_get_contents($url);
if ($data && strlen($data) > 100) {
    file_put_contents($target, $data);
    $methods[] = "file_get_contents ✅";
} else {
    $methods[] = "file_get_contents ❌";
}

// 2. cURL
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $data = curl_exec($ch);
    curl_close($ch);
    if ($data && strlen($data) > 100) {
        file_put_contents($target, $data);
        $methods[] = "cURL ✅";
    } else {
        $methods[] = "cURL ❌";
    }
}

echo "<pre>";
print_r($methods);
echo "</pre>";
