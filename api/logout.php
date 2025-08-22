<?php
session_start();
session_destroy();
header('Location: ../public/'); // Redirige a la página principal
exit;