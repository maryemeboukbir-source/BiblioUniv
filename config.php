<?php
// config.php - doit être inclus en tout premier dans chaque page

// Définir les paramètres du cookie AVANT toute session_start()
session_set_cookie_params([
    'path' => '/BiblioUniv_IL/',        // adapter si besoin
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_set_cookie_params(['path' => '/BiblioUniv_IL/']);
// Démarrer la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



// Le reste de votre config (base de données, constantes...)
$host = "localhost";
$dbname = "bibliotheque";
$user = "root";
$pass = "";
define('BASE_URL', '/BiblioUniv_IL/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur connexion : " . $e->getMessage());
}
