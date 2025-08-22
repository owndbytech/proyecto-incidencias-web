<?php
$config = require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

function db(): PDO {
  static $pdo = null;
  global $config;
  if ($pdo === null) {
    $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
  }
  return $pdo;
}

function json_error($message, $code = 400) {
  http_response_code($code);
  echo json_encode(['ok'=>false,'error'=>$message], JSON_UNESCAPED_UNICODE);
  exit;
}

function ensure_uploads_dir() {
  global $config;
  if (!is_dir($config['uploads_dir'])) {
    mkdir($config['uploads_dir'], 0775, true);
  }
}
