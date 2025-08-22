<?php
require __DIR__ . '/db.php';
session_start();

// Proteger el endpoint: solo validadores pueden eliminar
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'validador') {
    json_error('Acceso no autorizado', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id) {
    json_error('ID de incidencia inválido.', 400);
}

// Eliminar la incidencia. Gracias a "ON DELETE CASCADE" en la base de datos,
// todas las fotos y comentarios asociados se borrarán automáticamente.
$stmt = db()->prepare("DELETE FROM incidents WHERE id = ?");
$success = $stmt->execute([$id]);

if ($success && $stmt->rowCount() > 0) {
    echo json_encode(['ok' => true, 'message' => "Reporte #$id eliminado permanentemente."]);
} else {
    json_error('No se pudo eliminar el reporte. Verifica que el ID exista.', 500);
}