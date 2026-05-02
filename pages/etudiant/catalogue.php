<?php
require_once __DIR__ . '/_common.php';

$userId = etu_user_id();
$catCol = etu_categorie_col($pdo);
$categorie = trim($_GET['categorie'] ?? '');
$dispo = trim($_GET['dispo'] ?? '');
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($categorie !== '') {
    $where[] = "l.$catCol = ?";
    $params[] = $categorie;
}
if ($dispo === 'disponible') {
    $where[] = 'l.disponible = 1';
}
if ($dispo === 'emprunte') {
    $where[] = 'l.disponible = 0';
}
if ($q !== '') {
    $where[] = '(l.titre LIKE ? OR l.auteur LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM livres l $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql = "
SELECT l.*, l.$catCol AS categorie_affichee,
       CASE WHEN f.id IS NULL THEN 0 ELSE 1 END AS est_favori
FROM livres l
LEFT JOIN favoris f ON f.livre_id = l.id AND f.utilisateur_id = ?
$whereSql
ORDER BY l.id DESC
LIMIT $perPage OFFSET $offset
";
$listParams = array_merge([$userId], $params);
$stmt = $pdo->prepare($sql);
$stmt->execute($listParams);
$livres = $stmt->fetchAll(PDO::FETCH_ASSOC);

$catStmt = $pdo->query("SELECT DISTINCT $catCol AS categorie FROM livres ORDER BY $catCol");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$extra_css = [BASE_URL . 'css/etudiant-catalogue.css'];
$pageTitle = 'Catalogue etudiant';
include __DIR__ . '/_layout_top.php';
?>

<form method="GET" class="etu-card etu-filter-form">
  <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher titre ou auteur">
  <select name="categorie">
    <option value="">Toutes categories</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= htmlspecialchars($cat) ?>" <?= $categorie === $cat ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($cat)) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="dispo">
    <option value="">Tous statuts</option>
    <option value="disponible" <?= $dispo === 'disponible' ? 'selected' : '' ?>>Disponible</option>
    <option value="emprunte" <?= $dispo === 'emprunte' ? 'selected' : '' ?>>Emprunte</option>
  </select>
  <input type="hidden" name="page" value="1">
  <button class="etu-btn primary" type="submit">Filtrer</button>
</form>

<section class="etu-grid etu-catalog-grid">
  <?php foreach ($livres as $livre): ?>
    <article class="etu-card">
      <img class="etu-catalog-thumb" src="<?= htmlspecialchars(etu_image_url($livre['couverture'] ?? '')) ?>" alt="<?= htmlspecialchars($livre['titre']) ?>">
      <h3 class="etu-catalog-title"><?= htmlspecialchars($livre['titre']) ?></h3>
      <p class="etu-muted"><?= htmlspecialchars($livre['auteur']) ?> - <?= htmlspecialchars($livre['categorie_affichee'] ?? 'general') ?></p>
      <p class="etu-catalog-pills">
        <?php if ((int)$livre['disponible'] === 1): ?>
          <span class="etu-pill ok">Disponible</span>
        <?php else: ?>
          <span class="etu-pill no">Emprunte</span>
        <?php endif; ?>
      </p>
      <div class="etu-catalog-actions">
        <a class="etu-btn" href="livre_details.php?id=<?= (int)$livre['id'] ?>">Details</a>
        <?php if ((int)$livre['disponible'] === 1): ?>
          <a class="etu-btn primary" href="emprunter.php?id=<?= (int)$livre['id'] ?>">Emprunter</a>
        <?php endif; ?>
        <?php /* Demande PDF retirée */ ?>
      </div>
      <form class="etu-catalog-fav-form" method="POST" action="favoris.php">
        <input type="hidden" name="livre_id" value="<?= (int)$livre['id'] ?>">
        <input type="hidden" name="redirect" value="catalogue.php?<?= htmlspecialchars(http_build_query($_GET)) ?>">
        <button type="submit" name="<?= (int)$livre['est_favori'] === 1 ? 'retirer_favori' : 'ajouter_favori' ?>" class="etu-btn">
          <?= (int)$livre['est_favori'] === 1 ? 'Retirer favori' : 'Ajouter aux favoris' ?>
        </button>
      </form>
    </article>
  <?php endforeach; ?>
</section>

<div class="etu-catalog-pagination">
  <?php for ($p = 1; $p <= $totalPages; $p++): ?>
    <a class="etu-btn <?= $p === $page ? 'primary' : '' ?>" href="?<?= htmlspecialchars(http_build_query(['q' => $q, 'categorie' => $categorie, 'dispo' => $dispo, 'page' => $p])) ?>">
      <?= $p ?>
    </a>
  <?php endfor; ?>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
