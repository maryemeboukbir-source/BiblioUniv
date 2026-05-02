<?php
require_once __DIR__ . '/_common.php';

$empruntId = (int)($_POST['emprunt_id'] ?? $_GET['emprunt_id'] ?? 0);
if ($empruntId <= 0) {
    etu_set_flash('error', 'Emprunt invalide.');
    header('Location: dashboard.php');
    exit;
}

$userId = etu_user_id();
$stmt = $pdo->prepare("SELECT livre_id FROM emprunts WHERE id = ? AND utilisateur_id = ? AND statut = 'en_cours'");
$stmt->execute([$empruntId, $userId]);
$emprunt = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$emprunt) {
    etu_set_flash('error', 'Emprunt introuvable ou deja retourne.');
    header('Location: dashboard.php');
    exit;
}

$pdo->beginTransaction();
try {
    $upd = $pdo->prepare("UPDATE emprunts SET statut = 'retourné', date_retour_reelle = CURDATE() WHERE id = ?");
    $upd->execute([$empruntId]);
    $book = $pdo->prepare("UPDATE livres SET disponible = 1 WHERE id = ?");
    $book->execute([(int)$emprunt['livre_id']]);
    $pdo->commit();
    etu_set_flash('success', 'Retour enregistre avec succes.');
} catch (Throwable $e) {
    $pdo->rollBack();
    etu_set_flash('error', 'Impossible de traiter le retour.');
}

header('Location: dashboard.php');
exit;
?>
