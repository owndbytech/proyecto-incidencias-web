<?php
require __DIR__ . '/db.php';
session_start();

if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'validador') {
    json_error('Acceso no autorizado', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$tabla = $input['tabla'] ?? null;
$accion = $input['accion'] ?? null;

// Lista blanca de tablas ahora incluye municipios y barrios
$allowed_tables = ['provincias', 'municipios', 'barrios', 'tipos_incidencia'];
if (!in_array($tabla, $allowed_tables)) {
    json_error('Operación no permitida en esta tabla.', 400);
}

$pdo = db();

switch ($accion) {
    case 'add':
        $nombre = trim($input['nombre'] ?? '');
        if (empty($nombre)) {
            json_error('El nombre no puede estar vacío.', 400);
        }

        // Lógica mejorada para manejar relaciones
        if ($tabla === 'municipios') {
            $provincia_id = filter_var($input['provincia_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$provincia_id) json_error('Se requiere un ID de provincia.', 400);
            $stmt = $pdo->prepare("INSERT INTO municipios (nombre, provincia_id) VALUES (?, ?)");
            $stmt->execute([$nombre, $provincia_id]);
        } elseif ($tabla === 'barrios') {
            $municipio_id = filter_var($input['municipio_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$municipio_id) json_error('Se requiere un ID de municipio.', 400);
            $stmt = $pdo->prepare("INSERT INTO barrios (nombre, municipio_id) VALUES (?, ?)");
            $stmt->execute([$nombre, $municipio_id]);
        } else {
            // Lógica original para tablas sin relación (provincias, tipos_incidencia)
            $stmt = $pdo->prepare("INSERT INTO $tabla (nombre) VALUES (?)");
            $stmt->execute([$nombre]);
        }
        
        $new_id = $pdo->lastInsertId();
        echo json_encode(['ok' => true, 'id' => $new_id, 'nombre' => $nombre]);
        break;

    case 'delete':
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) json_error('ID inválido.', 400);
        $stmt = $pdo->prepare("DELETE FROM $tabla WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        json_error('Acción no reconocida.', 400);
        break;
}