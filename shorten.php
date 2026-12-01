<?php

header('Content-Type: application/json; charset=utf-8');

// Only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed. Use POST.']);
	exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
$url = trim($data['url'] ?? '');

// Validate URL format and require http/https

$scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
	http_response_code(400);
	echo json_encode(['error' => 'Please enter a valid http:// or https:// URL.']);
	exit;
}

$filePath = __DIR__ . '/links.json';
$links = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];

if (!is_array($links)) {
	$links = [];
}

$existingCode = array_search($url, $links, true);
if ($existingCode !== false) {
	$code = $existingCode;
} else {
	$alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
	$maxIndex = strlen($alphabet) - 1;
	
	do {
		$code = '';
		for ($i = 0; $i < 6; $i++) {
			$code .= $alphabet[random_int(0, $maxIndex)];
		}
	} while (isset($links[$code]));
	
	$links[$code] = $url;
	
	$saved = file_put_contents($filePath, json_encode($links, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
	
	if ($saved === false) {
		http_response_code(500);
		echo json_encode(['error' => 'Failed to save link on server.']);
		exit;
	}
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$shortUrl = "{$protocol}://{$host}/redirect.php?c={$code}";

echo json_encode(['code' => $code, 'short_url' => $shortUrl, 'original_url' => $url]);
