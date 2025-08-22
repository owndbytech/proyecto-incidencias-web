<?php
require __DIR__ . '/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) json_error('ID inválido');

$st = db()->prepare("SELECT * FROM incidents WHERE id=?");
$st->execute([$id]);
$inc = $st->fetch();
if (!$inc) json_error('No encontrado', 404);

$ps = db()->prepare("SELECT file_path FROM incident_photos WHERE incident_id=?");
$ps->execute([$id]);
$photos = array_column($ps->fetchAll(), 'file_path');

echo json_encode(['ok'=>true,'item'=>$inc,'photos'=>$photos], JSON_UNESCAPED_UNICODE);
