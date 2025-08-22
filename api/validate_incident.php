<?php
require __DIR__ . '/db.php';

// Iniciar sesión para verificar el rol del usuario
session_start();

// Proteger el endpoint: solo validadores pueden usarlo
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'validador') {
    json_error('Acceso no autorizado', 403); // 403 Forbidden
}

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

// Leer los datos JSON que envía el JavaScript
$input = json_decode(file_get_contents('php://input'), true);
$incident_id = $input['id'] ?? null;
$action = $input['action'] ?? null;

// Validar que los datos necesarios fueron enviados
if (empty($incident_id) || empty($action)) {
    json_error('Faltan parámetros requeridos', 400);
}

// Determinar el nuevo estado basado en la acción
$nuevo_estado = '';
if ($action === 'approve') {
    $nuevo_estado = 'publicada';
} elseif ($action === 'reject') {
    $nuevo_estado = 'rechazada';
} else {
    json_error('Acción no válida', 400);
}

// Preparar y ejecutar la actualización en la base de datos
$stmt = db()->prepare("UPDATE incidents SET estado = ? WHERE id = ?");
$success = $stmt->execute([$nuevo_estado, $incident_id]);

if ($success) {
    echo json_encode(['ok' => true, 'message' => 'Incidencia actualizada correctamente.']);
} else {
    json_error('No se pudo actualizar la incidencia', 500);
}