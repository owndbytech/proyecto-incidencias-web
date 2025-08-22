<?php
require __DIR__ . '/db.php';
session_start();

// Proteger el endpoint: solo validadores pueden ver estadísticas
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'validador') {
    json_error('Acceso no autorizado', 403);
}

$pdo = db();

// Consulta que cuenta cuántas incidencias hay de cada tipo y las agrupa
$stmt = $pdo->query("
    SELECT 
        ti.nombre AS tipo_nombre, 
        COUNT(i.id) AS total_incidencias
    FROM 
        incidents i
    JOIN 
        tipos_incidencia ti ON i.tipo_id = ti.id
    WHERE 
        i.estado = 'publicada' -- Solo contamos las incidencias ya publicadas
    GROUP BY 
        ti.nombre
    ORDER BY 
        total_incidencias DESC
");

$stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok' => true, 'stats' => $stats]);