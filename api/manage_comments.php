<?php
require __DIR__ . '/db.php';
session_start();

$incident_id = $_GET['incident_id'] ?? 0;
if ($incident_id <= 0) json_error('ID de incidencia inválido');

$pdo = db();

// Lógica para AÑADIR un comentario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) json_error('Debes iniciar sesión para comentar', 403);
    
    $input = json_decode(file_get_contents('php://input'), true);
    $comentario = trim($input['comentario'] ?? '');
    if (empty($comentario)) json_error('El comentario no puede estar vacío');

    $stmt = $pdo->prepare("INSERT INTO comentarios (incident_id, usuario_id, comentario) VALUES (?, ?, ?)");
    $stmt->execute([$incident_id, $_SESSION['user_id'], $comentario]);
    
    echo json_encode(['ok' => true]);
    exit;
}

// Lógica para OBTENER los comentarios
$stmt = $pdo->prepare(
    "SELECT c.comentario, c.fecha_comentario, u.nombre AS usuario_nombre 
     FROM comentarios c 
     JOIN usuarios u ON c.usuario_id = u.id 
     WHERE c.incident_id = ? 
     ORDER BY c.fecha_comentario ASC"
);
$stmt->execute([$incident_id]);
$comments = $stmt->fetchAll();

echo json_encode(['ok' => true, 'items' => $comments]);