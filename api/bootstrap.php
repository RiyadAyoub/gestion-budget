<?php
// Réglages communs à l'API : erreurs masquées et origine contrôlée

// Les détails vont dans les journaux, jamais dans la réponse
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function repondre(int $code, array $corps): void {
    http_response_code($code);
    echo json_encode($corps);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    repondre(500, ['error' => 'Erreur interne du serveur']);
});

function controlerRequete(array $methodes): void {
    // Seules adresses du front autorisées
    $originesAutorisees = ['http://localhost:5173', 'http://127.0.0.1:5173'];

    header('Content-Type: application/json');
    header('Vary: Origin');

    $methode = $_SERVER['REQUEST_METHOD'];
    $origine = $_SERVER['HTTP_ORIGIN'] ?? null;
    $origineAutorisee = in_array($origine, $originesAutorisees, true);

    if ($origine !== null && !$origineAutorisee) {
        repondre(403, ['error' => 'Origine refusée']);
    }
    if ($origineAutorisee) {
        header("Access-Control-Allow-Origin: $origine");
    }
    if ($methode === 'OPTIONS') {
        header('Access-Control-Allow-Methods: ' . implode(', ', $methodes));
        header('Access-Control-Allow-Headers: Content-Type');
        http_response_code(204);
        exit;
    }
    if (!in_array($methode, $methodes, true)) {
        header('Allow: ' . implode(', ', $methodes));
        repondre(405, ['error' => 'Méthode non autorisée']);
    }
    // Une écriture doit venir du front
    if ($methode !== 'GET' && !$origineAutorisee) {
        repondre(403, ['error' => 'Origine refusée']);
    }
}
