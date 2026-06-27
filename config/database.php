<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'gestion_commerciale';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die('Connexion a la base de donnees impossible: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
