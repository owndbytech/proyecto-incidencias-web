<?php
// Este script genera un hash seguro para una contraseña

$password = '123456';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "La contraseña es: " . $password . "<br>";
echo "El hash generado es: " . $hash;