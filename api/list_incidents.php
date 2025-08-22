<?php
require __DIR__ . '/db.php';

// --- FILTROS MEJORADOS ---
$periodo = $_GET['periodo'] ?? null;
$provincia_id = filter_input(INPUT_GET, 'provincia_id', FILTER_VALIDATE_INT);
$tipo_id = filter_input(INPUT_GET, 'tipo_id', FILTER_VALIDATE_INT);
$titulo = $_GET['titulo'] ?? '';
// El estado ahora es un parámetro opcional
$estado = $_GET['estado'] ?? null;

// La consulta base ya no filtra por estado por defecto
$sql = "SELECT * FROM incidents WHERE 1=1";
$params = [];

// Aplicar filtro de estado si se proporciona
if ($estado) {
    $sql .= " AND estado = ?";
    $params[] = $estado;
}

// Aplicar el resto de los filtros
if ($periodo && $periodo !== 'all') {
    if ($periodo === '7d') $sql .= " AND fecha_reporte >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    elseif ($periodo === '30d') $sql .= " AND fecha_reporte >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    else $sql .= " AND fecha_reporte >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
}
if ($provincia_id) {
    $sql .= " AND provincia_id = ?";
    $params[] = $provincia_id;
}
if ($tipo_id) {
    $sql .= " AND tipo_id = ?";
    $params[] = $tipo_id;
}
if (!empty($titulo)) {
    $sql .= " AND titulo LIKE ?";
    $params[] = '%' . $titulo . '%';
}

$sql .= " ORDER BY fecha_reporte DESC LIMIT 1000";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$incidents = $stmt->fetchAll();

// Buscar y adjuntar las fotos para cada incidencia encontrada
if ($incidents) {
    $incident_ids = array_column($incidents, 'id');
    if (!empty($incident_ids)) {
        $placeholders = implode(',', array_fill(0, count($incident_ids), '?'));
        $photos_stmt = db()->prepare("SELECT incident_id, file_path FROM incident_photos WHERE incident_id IN ($placeholders)");
        $photos_stmt->execute($incident_ids);
        $photos_by_incident = [];
        foreach ($photos_stmt->fetchAll() as $photo) {
            $photos_by_incident[$photo['incident_id']][] = $photo['file_path'];
        }
        foreach ($incidents as &$incident) {
            $incident['photos'] = $photos_by_incident[$incident['id']] ?? [];
        }
    }
}

echo json_encode(['ok' => true, 'items' => $incidents], JSON_UNESCAPED_UNICODE);