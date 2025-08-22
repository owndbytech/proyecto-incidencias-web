<?php
require __DIR__ . '/db.php';

// Permitir solo peticiones de tipo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

// Leer el cuerpo de la petición JSON que envía el JavaScript
$input = json_decode(file_get_contents('php://input'), true);

// Obtener el email y la contraseña del JSON
$email = $input['email'] ?? '';
$password = $input['password'] ?? '';

// Validar que los campos no estén vacíos
if (empty($email) || empty($password)) {
    json_error('Email y contraseña son requeridos', 400);
}

// Buscar al usuario en la base de datos
$stmt = db()->prepare("SELECT * FROM usuarios WHERE email = ? AND rol = 'validador'");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Verificar si el usuario existe y si la contraseña coincide con el hash
if ($user && password_verify($password, $user['password'])) {
    // Si todo es correcto, iniciar la sesión
    session_start();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_rol'] = $user['rol'];
    $_SESSION['user_nombre'] = $user['nombre'];
    
    // Enviar respuesta de éxito
    echo json_encode(['ok' => true, 'message' => 'Login de validador exitoso']);
} else {
    // Si las credenciales no coinciden, enviar error de autorización
    json_error('Email o contraseña incorrectos', 401);
}