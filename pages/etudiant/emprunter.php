<?php
/**
 * Creation d une demande d emprunt par l etudiant : statut en_attente jusqu a validation bibliothecaire.
 * Le livre est reserve (disponible = 0) pour eviter un double emprunt pendant l attente.
 */
require_once __DIR__ . '/_common.php';

$livreId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($livreId <= 0) {
    etu_set_flash('error', 'Livre invalide.');
    header('Location: catalogue.php');
    exit;
}

$userId = etu_user_id();

$stmt = $pdo->prepare("SELECT disponible, titre FROM livres WHERE id = ?");
$stmt->execute([$livreId]);
$livre = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$livre) {
    etu_set_flash('error', 'Livre introuvable.');
    header('Location: catalogue.php');
    exit;
}
if ((int) $livre['disponible'] !== 1) {
    etu_set_flash('error', 'Ce livre est deja emprunte ou une demande est en cours.');
    header('Location: catalogue.php');
    exit;
}

$pdo->beginTransaction();
try {
    $insert = $pdo->prepare("
      INSERT INTO emprunts (utilisateur_id, livre_id, date_emprunt, date_retour_prevue, statut)
      VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'en_attente')
    ");
    $insert->execute([$userId, $livreId]);

    $update = $pdo->prepare("UPDATE livres SET disponible = 0 WHERE id = ?");
    $update->execute([$livreId]);

    $pdo->commit();
    etu_set_flash('success', "Demande d'emprunt envoyée. En attente de validation par le bibliothécaire.");
} catch (Throwable $e) {
    $pdo->rollBack();
    etu_set_flash('error', 'Impossible de creer cet emprunt.');
}

header('Location: dashboard.php');
exit;
