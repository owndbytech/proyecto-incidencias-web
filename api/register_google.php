<?php
require __DIR__ . '/db.php';

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

// Leer el cuerpo de la petición JSON
$input = json_decode(file_get_contents('php://input'), true);

$google_id = $input['google_id'] ?? null;
$email = $input['email'] ?? null;
$nombre = $input['nombre'] ?? null;

// Validar que los datos necesarios estén presentes
if (empty($google_id) || empty($email) || empty($nombre)) {
    json_error('Faltan datos de usuario de Google', 400);
}

$pdo = db();

// Buscar si el usuario ya existe por su email o google_id
$stmt = $pdo->prepare("SELECT id, nombre, email, rol FROM usuarios WHERE email = ? OR google_id = ?");
$stmt->execute([$email, $google_id]);
$user = $stmt->fetch();

if ($user) {
    // El usuario ya existe, iniciar sesión
    session_start();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_rol'] = $user['rol'];
    $_SESSION['user_nombre'] = $user['nombre'];
} else {
    // El usuario es nuevo, registrarlo como reportero
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, google_id, rol) VALUES (?, ?, ?, 'reportero')");
    $stmt->execute([$nombre, $email, $google_id]);
    $user_id = $pdo->lastInsertId();

    session_start();
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_rol'] = 'reportero';
    $_SESSION['user_nombre'] = $nombre;
}

// Devolver una respuesta exitosa
echo json_encode(['ok' => true, 'message' => 'Sesión iniciada correctamente']);