<?php
$code = $_GET['c'] ?? '';

$filePath = __DIR__ . '/links.json';
$links = file_exists($filePath) ? json_decode(file_get_contents($filePath), true) : [];

if (!is_array($links)) {
	$links = [];
}

if ($code !== '' && isset($links[$code])) {
	$targetUrl = $links[$code];
	
	$scheme = parse_url($targetUrl, PHP_URL_SCHEME);
	if (in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
		header('Location: ' . $targetUrl, true, 302);
		exit;
	}
}

http_response_code(404);
echo 'Short link not found.';