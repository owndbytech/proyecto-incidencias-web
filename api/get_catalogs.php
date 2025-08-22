<?php
require __DIR__ . '/db.php';

// Prepara un array para guardar todos los resultados
$catalogs = [];

// Obtiene todas las provincias y las guarda
$provincias = db()->query("SELECT id, nombre FROM provincias ORDER BY nombre ASC")->fetchAll();
$catalogs['provincias'] = $provincias;

// Obtiene todos los municipios y los guarda
$municipios = db()->query("SELECT id, nombre, provincia_id FROM municipios ORDER BY nombre ASC")->fetchAll();
$catalogs['municipios'] = $municipios;

// Obtiene todos los barrios y los guarda
$barrios = db()->query("SELECT id, nombre, municipio_id FROM barrios ORDER BY nombre ASC")->fetchAll();
$catalogs['barrios'] = $barrios;

// Obtiene todos los tipos de incidencia y los guarda
$tipos_incidencia = db()->query("SELECT id, nombre FROM tipos_incidencia ORDER BY nombre ASC")->fetchAll();
$catalogs['tipos_incidencia'] = $tipos_incidencia;

// Devuelve todo en un solo JSON, dentro de una clave "data"
echo json_encode(['ok' => true, 'data' => $catalogs], JSON_UNESCAPED_UNICODE);