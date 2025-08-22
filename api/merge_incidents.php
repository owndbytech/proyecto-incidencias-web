<?php
require __DIR__ . '/db.php';
session_start();

// Proteger el endpoint: solo validadores pueden unir reportes
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'validador') {
    json_error('Acceso no autorizado', 403);
}

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

// Leer los datos JSON que envía el JavaScript
$input = json_decode(file_get_contents('php://input'), true);
$master_id = filter_var($input['master_id'] ?? null, FILTER_VALIDATE_INT);
$duplicate_id = filter_var($input['duplicate_id'] ?? null, FILTER_VALIDATE_INT);

// Validar los datos
if (!$master_id || !$duplicate_id) {
    json_error('Los IDs del reporte maestro y duplicado son requeridos.', 400);
}

if ($master_id === $duplicate_id) {
    json_error('Los IDs no pueden ser iguales.', 400);
}

// Eliminar el reporte duplicado. 
// La base de datos está configurada para que al borrar una incidencia,
// sus fotos y comentarios se borren automáticamente (ON DELETE CASCADE).
$stmt = db()->prepare("DELETE FROM incidents WHERE id = ?");
$success = $stmt->execute([$duplicate_id]);

if ($success && $stmt->rowCount() > 0) {
    echo json_encode(['ok' => true, 'message' => "Reporte #$duplicate_id eliminado y unido con #$master_id."]);
} else {
    json_error('No se pudo eliminar el reporte duplicado. Verifica que el ID exista.', 500);
}