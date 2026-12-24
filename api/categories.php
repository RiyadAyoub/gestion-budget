<?php
require_once 'bootstrap.php';
controlerRequete(['GET']);
require_once 'db.php';

$stmt = $pdo->query("SELECT * FROM categories ORDER BY type, nom");
$categories = $stmt->fetchAll();

echo json_encode($categories);
