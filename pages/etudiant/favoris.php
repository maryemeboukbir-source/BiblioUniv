<?php
require_once __DIR__ . '/_common.php';

$userId = etu_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $livreId = (int)($_POST['livre_id'] ?? 0);
    $redirect = trim($_POST['redirect'] ?? 'favoris.php');
    if ($livreId > 0) {
        if (isset($_POST['ajouter_favori'])) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO favoris (utilisateur_id, livre_id) VALUES (?, ?)");
            $stmt->execute([$userId, $livreId]);
            etu_set_flash('success', 'Livre ajoute aux favoris.');
        } elseif (isset($_POST['retirer_favori'])) {
            $stmt = $pdo->prepare("DELETE FROM favoris WHERE utilisateur_id = ? AND livre_id = ?");
            $stmt->execute([$userId, $livreId]);
            etu_set_flash('success', 'Livre retire des favoris.');
        }
    }
    header('Location: ' . $redirect);
    exit;
}

$stmt = $pdo->prepare("
  SELECT l.*
  FROM favoris f
  JOIN livres l ON l.id = f.livre_id
  WHERE f.utilisateur_id = ?
  ORDER BY f.date_ajout DESC
");
$stmt->execute([$userId]);
$favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);

$extra_css = [BASE_URL . 'css/etudiant-favoris.css'];
$pageTitle = 'Mes favoris';
include __DIR__ . '/_layout_top.php';
?>

<section class="etu-grid">

  <?php if (!$favoris): ?>
    <div class="etu-card">Aucun favori pour le moment.</div>
  <?php endif; ?>
  <?php if ($favoris): ?>
    <div class="fav-grid">
      <?php foreach ($favoris as $livre): ?>
        <article class="fav-card">
          <img class="fav-cover" src="<?= htmlspecialchars(etu_image_url($livre['couverture'] ?? '')) ?>" alt="<?= htmlspecialchars($livre['titre']) ?>">
          <h3 class="fav-card-title"><?= htmlspecialchars($livre['titre']) ?></h3>
          <p class="etu-muted"><?= htmlspecialchars($livre['auteur']) ?></p>
          <div class="fav-card-actions">
            <a class="etu-btn" href="livre_details.php?id=<?= (int)$livre['id'] ?>">Details</a>
            <?php if ((int)$livre['disponible'] === 1): ?>
              <a class="etu-btn primary" href="emprunter.php?id=<?= (int)$livre['id'] ?>">Emprunter</a>
            <?php endif; ?>
            <form method="POST">
              <input type="hidden" name="livre_id" value="<?= (int)$livre['id'] ?>">
              <button class="etu-btn danger" name="retirer_favori" type="submit">Retirer</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
