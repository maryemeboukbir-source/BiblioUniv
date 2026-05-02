<?php
require_once __DIR__ . '/_common.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    etu_set_flash('error', 'Livre introuvable.');
    header('Location: catalogue.php');
    exit;
}

$userId = etu_user_id();
$stmt = $pdo->prepare("
SELECT l.*, CASE WHEN f.id IS NULL THEN 0 ELSE 1 END AS est_favori
FROM livres l
LEFT JOIN favoris f ON f.livre_id = l.id AND f.utilisateur_id = ?
WHERE l.id = ?
");
$stmt->execute([$userId, $id]);
$livre = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$livre) {
    etu_set_flash('error', 'Livre introuvable.');
    header('Location: catalogue.php');
    exit;
}

$extra_css = [BASE_URL . 'css/etudiant-livre-details.css'];
$pageTitle = 'Details du livre';
include __DIR__ . '/_layout_top.php';
?>

<article class="book-details">
  <div class="book-cover-wrap">
    <img class="book-cover" src="<?= htmlspecialchars(etu_image_url($livre['couverture'] ?? '')) ?>" alt="<?= htmlspecialchars($livre['titre']) ?>">
  </div>

  <div class="book-info">
    <h2 class="book-title"><?= htmlspecialchars($livre['titre']) ?></h2>
    <p class="etu-muted"><?= htmlspecialchars($livre['auteur']) ?> - <?= htmlspecialchars($livre['categorie']) ?></p>
    <p class="book-pills">
    <?php if ((int)$livre['disponible'] === 1): ?>
      <span class="etu-pill ok">Disponible</span>
    <?php else: ?>
      <span class="etu-pill no">Emprunte</span>
    <?php endif; ?>
    </p>

    <div class="book-meta">
      <div class="meta-item"><strong>ISBN:</strong> <?= htmlspecialchars($livre['isbn'] ?? '-') ?></div>
      <div class="meta-item"><strong>Editeur:</strong> <?= htmlspecialchars($livre['editeur'] ?? '-') ?></div>
      <div class="meta-item"><strong>Annee:</strong> <?= htmlspecialchars((string)($livre['annee_publication'] ?? '-')) ?></div>
      <div class="meta-item"><strong>PDF:</strong> <?= (int)($livre['pdf_disponible'] ?? 0) === 1 ? 'Disponible' : 'Non disponible' ?></div>
    </div>

    <p class="book-desc"><?= nl2br(htmlspecialchars($livre['description'] ?? 'Aucune description.')) ?></p>

    <div class="book-actions">
      <?php if ((int)$livre['disponible'] === 1): ?>
        <a class="etu-btn primary" href="emprunter.php?id=<?= (int)$livre['id'] ?>">Emprunter</a>
      <?php endif; ?>
      
      <form method="POST" action="favoris.php">
        <input type="hidden" name="livre_id" value="<?= (int)$livre['id'] ?>">
        <input type="hidden" name="redirect" value="livre_details.php?id=<?= (int)$livre['id'] ?>">
        <button class="etu-btn" type="submit" name="<?= (int)$livre['est_favori'] === 1 ? 'retirer_favori' : 'ajouter_favori' ?>">
          <?= (int)$livre['est_favori'] === 1 ? 'Retirer favori' : 'Ajouter aux favoris' ?>
        </button>
      </form>
    </div>
  </div>
</article>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
