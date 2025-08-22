<?php
session_start();

// Establece el tipo de contenido a JSON
header('Content-Type: application/json; charset=utf-8');

if (isset($_SESSION['user_id'])) {
    // Hay una sesión activa
    echo json_encode([
        'ok' => true,
        'loggedIn' => true,
        'user' => [
            'id' => $_SESSION['user_id'],
            'nombre' => $_SESSION['user_nombre'],
            'rol' => $_SESSION['user_rol']
        ]
    ]);
} else {
    // No hay sesión
    echo json_encode([
        'ok' => true,
        'loggedIn' => false
    ]);
}