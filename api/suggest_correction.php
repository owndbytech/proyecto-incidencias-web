<?php
require __DIR__ . '/db.php';
session_start();

// Proteger el endpoint: solo usuarios logueados pueden sugerir
if (!isset($_SESSION['user_id'])) {
    json_error('Acceso no autorizado. Debes iniciar sesión.', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$incident_id = filter_var($input['incident_id'] ?? null, FILTER_VALIDATE_INT);
$campo_corregir = $input['campo_corregir'] ?? '';
$valor_sugerido = trim($input['valor_sugerido'] ?? '');

// --- Validación ---
if (!$incident_id || empty($campo_corregir) || empty($valor_sugerido)) {
    json_error('Todos los campos son requeridos.', 400);
}

// Lista blanca de campos que se pueden corregir
$allowed_fields = ['muertos', 'heridos', 'provincia_id', 'municipio_id', 'perdida_estimada', 'latitud', 'longitud'];
if (!in_array($campo_corregir, $allowed_fields)) {
    json_error('El campo a corregir no es válido.', 400);
}

// Guardar la sugerencia en la base de datos
$stmt = db()->prepare(
    "INSERT INTO sugerencias_correccion (incident_id, usuario_id, campo_corregir, valor_sugerido, estado)
     VALUES (?, ?, ?, ?, 'pendiente')"
);

$success = $stmt->execute([
    $incident_id,
    $_SESSION['user_id'],
    $campo_corregir,
    $valor_sugerido
]);

if ($success) {
    echo json_encode(['ok' => true, 'message' => 'Sugerencia enviada correctamente. Será revisada por un validador.']);
} else {
    json_error('No se pudo guardar la sugerencia.', 500);
}