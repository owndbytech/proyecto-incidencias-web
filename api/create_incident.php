<?php
require __DIR__ . '/db.php';
$config = require __DIR__ . '/config.php';
session_start();

// --- VERIFICACIÓN DE SEGURIDAD ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}
if (!isset($_SESSION['user_id'])) {
    json_error('Debes iniciar sesión para reportar', 403);
}

// --- OBTENCIÓN DE DATOS DEL FORMULARIO ---
$titulo = trim($_POST['titulo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$fecha_ocurrencia = $_POST['fecha_ocurrencia'] ?? '';
$tipo_id = filter_input(INPUT_POST, 'tipo_id', FILTER_VALIDATE_INT);
$provincia_id = filter_input(INPUT_POST, 'provincia_id', FILTER_VALIDATE_INT);
$municipio_id = filter_input(INPUT_POST, 'municipio_id', FILTER_VALIDATE_INT);
$barrio_id = filter_input(INPUT_POST, 'barrio_id', FILTER_VALIDATE_INT) ?: null;
$link_social = filter_input(INPUT_POST, 'link_social', FILTER_VALIDATE_URL) ?: null;
$muertos = filter_input(INPUT_POST, 'muertos', FILTER_VALIDATE_INT) ?? 0;
$heridos = filter_input(INPUT_POST, 'heridos', FILTER_VALIDATE_INT) ?? 0;
$perdida_estimada = filter_input(INPUT_POST, 'perdida_estimada', FILTER_VALIDATE_FLOAT) ?: null;
$latitud = filter_input(INPUT_POST, 'latitud', FILTER_VALIDATE_FLOAT);
$longitud = filter_input(INPUT_POST, 'longitud', FILTER_VALIDATE_FLOAT);
$usuario_id = $_SESSION['user_id'];

// --- VALIDACIÓN DE DATOS ---
if (empty($titulo) || empty($descripcion) || empty($fecha_ocurrencia) || !$tipo_id || !$provincia_id || !$municipio_id || $latitud === false || $longitud === false) {
    json_error('Faltan campos obligatorios o tienen un formato incorrecto.');
}

// --- INSERCIÓN EN LA BASE DE DATOS ---
$pdo = db();
$stmt = $pdo->prepare(
    "INSERT INTO incidents (titulo, descripcion, fecha_ocurrencia, tipo_id, provincia_id, municipio_id, barrio_id, link_social, muertos, heridos, perdida_estimada, latitud, longitud, usuario_id, estado)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')"
);
$stmt->execute([
    $titulo, $descripcion, $fecha_ocurrencia, $tipo_id, $provincia_id, $municipio_id, $barrio_id, $link_social,
    $muertos, $heridos, $perdida_estimada, $latitud, $longitud, $usuario_id
]);
$incidentId = (int)$pdo->lastInsertId();

// --- LÓGICA COMPLETA PARA MANEJAR LA SUBIDA DE FOTOS ---
ensure_uploads_dir(); // Se asegura de que la carpeta 'uploads' exista
$uploaded_photos = [];
if (!empty($_FILES['fotos']) && is_array($_FILES['fotos']['name'])) {
    $maxBytes = $config['max_upload_mb'] * 1024 * 1024;
    $total_files = count($_FILES['fotos']['name']);

    for ($i = 0; $i < $total_files; $i++) {
        if ($_FILES['fotos']['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES['fotos']['size'][$i] > $maxBytes) continue;
        
        $tmp_path = $_FILES['fotos']['tmp_name'][$i];
        $file_mime_type = mime_content_type($tmp_path);
        
        if (!in_array($file_mime_type, $config['allowed_mimes'], true)) continue;

        $original_name = $_FILES['fotos']['name'][$i];
        $extension = pathinfo($original_name, PATHINFO_EXTENSION);
        $safeName = uniqid('inc_' . $incidentId . '_') . '.' . $extension;
        $destination_path = $config['uploads_dir'] . '/' . $safeName;
        
        if (move_uploaded_file($tmp_path, $destination_path)) {
            $url_path = $config['base_url_uploads'] . '/' . $safeName;
            $pdo->prepare("INSERT INTO incident_photos (incident_id, file_path) VALUES (?, ?)")
                ->execute([$incidentId, $url_path]);
            $uploaded_photos[] = $url_path;
        }
    }
}

echo json_encode(['ok' => true, 'id' => $incidentId, 'photos' => $uploaded_photos], JSON_UNESCAPED_UNICODE);