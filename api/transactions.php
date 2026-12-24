<?php
require_once 'bootstrap.php';
controlerRequete(['GET', 'POST', 'DELETE']);
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $sql = "SELECT t.*, c.nom as categorie_nom, c.type as categorie_type 
            FROM transactions t 
            JOIN categories c ON t.categorie_id = c.id 
            ORDER BY t.date_transaction DESC";
    $stmt = $pdo->query($sql);
    echo json_encode($stmt->fetchAll());
} 
elseif ($method === 'POST') {
    // Un formulaire d'un autre site ne peut pas envoyer ce type de contenu sans vérification CORS
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') {
        repondre(415, ['error' => 'Le contenu doit être en JSON']);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data) || !isset($data['montant']) || empty($data['date_transaction']) || empty($data['categorie_id'])) {
        repondre(400, ['error' => 'Données incomplètes']);
    }

    $montant = $data['montant'];
    if (!is_numeric($montant) || $montant < 0.01 || $montant > 99999999.99) {
        repondre(400, ['error' => 'Montant invalide']);
    }

    $date = $data['date_transaction'];
    $dateLue = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
        ? DateTime::createFromFormat('!Y-m-d', $date)
        : false;
    if (!$dateLue || $dateLue->format('Y-m-d') !== $date) {
        repondre(400, ['error' => 'Date invalide']);
    }

    $categorieId = $data['categorie_id'];
    if (!(is_int($categorieId) || (is_string($categorieId) && ctype_digit($categorieId)))) {
        repondre(400, ['error' => 'Catégorie invalide']);
    }

    $description = $data['description'] ?? '';
    if (!is_string($description) || strlen($description) > 65535) {
        repondre(400, ['error' => 'Description invalide']);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO transactions (montant, date_transaction, description, categorie_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$montant, $date, $description, $categorieId]);
    } catch (PDOException $e) {
        // 1452 : la catégorie n'existe pas
        if (($e->errorInfo[1] ?? null) === 1452) {
            repondre(400, ['error' => 'Catégorie inconnue']);
        }
        throw $e;
    }

    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
}
elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    // Uniquement des chiffres : "5abc" ou "1 OR 1=1" sont refusés
    if (!is_string($id) || !ctype_digit($id)) {
        repondre(400, ['error' => 'Identifiant invalide']);
    }

    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
}
