<?php
$host = 'db';
$dbname = 'budget_app';
$username = 'budget_user';
$password = getenv('DB_PASSWORD'); // défini dans .env

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Requêtes préparées par MySQL : les valeurs sont envoyées à part du SQL
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    error_log((string) $e);
    repondre(503, ['error' => 'Base de données indisponible']);
}
