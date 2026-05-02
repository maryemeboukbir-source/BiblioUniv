<?php
require_once __DIR__ . '/_common.php';

$empruntId = (int)($_POST['emprunt_id'] ?? $_GET['emprunt_id'] ?? 0);
if ($empruntId <= 0) {
    etu_set_flash('error', 'Emprunt invalide.');
    header('Location: dashboard.php');
    exit;
}

$userId = etu_user_id();
$stmt = $pdo->prepare("SELECT date_retour_prevue, statut FROM emprunts WHERE id = ? AND utilisateur_id = ?");
$stmt->execute([$empruntId, $userId]);
$emprunt = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$emprunt || $emprunt['statut'] !== 'en_cours') {
    etu_set_flash('error', 'Emprunt non prolongeable.');
    header('Location: dashboard.php');
    exit;
}

if (strtotime($emprunt['date_retour_prevue']) < strtotime(date('Y-m-d'))) {
    etu_set_flash('error', 'Prolongation refusee: emprunt en retard.');
    header('Location: dashboard.php');
    exit;
}

$upd = $pdo->prepare("UPDATE emprunts SET date_retour_prevue = DATE_ADD(date_retour_prevue, INTERVAL 15 DAY) WHERE id = ?");
$upd->execute([$empruntId]);
etu_set_flash('success', 'Prolongation de 15 jours effectuee.');
header('Location: dashboard.php');
exit;
?>
