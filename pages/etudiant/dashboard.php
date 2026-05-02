<?php
/**
 * Tableau de bord etudiant : statistiques, emprunts valides (en_cours) et demandes en attente (en_attente).
 */
require_once __DIR__ . '/_common.php';
$userId = etu_user_id();

$stmt1 = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE utilisateur_id = ? AND statut = 'en_cours'");
$stmt1->execute([$userId]);
$empruntsEnCours = (int) $stmt1->fetchColumn();

$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM emprunts WHERE utilisateur_id = ? AND statut = 'en_attente'");
$stmtPending->execute([$userId]);
$empruntsEnAttente = (int) $stmtPending->fetchColumn();

$stmt2 = $pdo->prepare("SELECT COUNT(*) FROM favoris WHERE utilisateur_id = ?");
$stmt2->execute([$userId]);
$favorisTotal = (int) $stmt2->fetchColumn();

$actifs = $pdo->prepare("
  SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.statut, l.titre, l.auteur
  FROM emprunts e
  JOIN livres l ON l.id = e.livre_id
  WHERE e.utilisateur_id = ? AND e.statut IN ('en_cours', 'en_attente')
  ORDER BY (e.statut = 'en_attente') DESC, e.date_retour_prevue ASC
");
$actifs->execute([$userId]);
$emprunts = $actifs->fetchAll(PDO::FETCH_ASSOC);

$favStmt = $pdo->prepare("
  SELECT l.id, l.titre, l.auteur
  FROM favoris f JOIN livres l ON l.id = f.livre_id
  WHERE f.utilisateur_id = ?
  ORDER BY f.date_ajout DESC
  LIMIT 3
");
$favStmt->execute([$userId]);
$lastFavs = $favStmt->fetchAll(PDO::FETCH_ASSOC);

$suggestions = $pdo->query("
  SELECT l.id, l.titre, l.auteur, COUNT(e.id) AS popularite
  FROM livres l
  LEFT JOIN emprunts e ON e.livre_id = l.id
  GROUP BY l.id
  ORDER BY popularite DESC, l.id DESC
  LIMIT 4
")->fetchAll(PDO::FETCH_ASSOC);

$activityStmt = $pdo->prepare("
  SELECT 'Emprunt' AS type_action, l.titre, e.date_emprunt AS date_action
  FROM emprunts e JOIN livres l ON l.id = e.livre_id
  WHERE e.utilisateur_id = ?
  UNION ALL
  SELECT 'Favori' AS type_action, l.titre, DATE(f.date_ajout) AS date_action
  FROM favoris f JOIN livres l ON l.id = f.livre_id
  WHERE f.utilisateur_id = ?
  ORDER BY date_action DESC
  LIMIT 8
");
$activityStmt->execute([$userId, $userId]);
$activities = $activityStmt->fetchAll(PDO::FETCH_ASSOC);

$months = array_fill(1, 12, 0);
$chartStmt = $pdo->prepare("
  SELECT MONTH(date_emprunt) m, COUNT(*) c
  FROM emprunts
  WHERE utilisateur_id = ? AND YEAR(date_emprunt) = YEAR(CURDATE())
  GROUP BY MONTH(date_emprunt)
");
$chartStmt->execute([$userId]);
foreach ($chartStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $months[(int)$row['m']] = (int)$row['c'];
}

$extra_css = [BASE_URL . 'css/etudiant-dashboard.css'];
$pageTitle = 'Dashboard etudiant';
include __DIR__ . '/_layout_top.php';
?>

<section class="etu-grid etu-dash-stats">
  <div class="etu-card"><div class="etu-muted">Emprunts en cours</div><div class="etu-dash-stat-val"><?= $empruntsEnCours ?></div></div>
  <div class="etu-card"><div class="etu-muted">En attente validation</div><div class="etu-dash-stat-val"><?= $empruntsEnAttente ?></div></div>
  <div class="etu-card"><div class="etu-muted">Favoris</div><div class="etu-dash-stat-val"><?= $favorisTotal ?></div></div>
</section>

<section class="etu-card">
  <h3 class="etu-dash-h3">Emprunts et demandes</h3>
  <div class="etu-table-wrap">
    <table class="etu-table">
      <thead><tr><th>Livre</th><th>Statut</th><th>Retour prevu</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$emprunts): ?>
        <tr><td colspan="4">Aucun emprunt ni demande en cours.</td></tr>
      <?php endif; ?>
      <?php foreach ($emprunts as $e): ?>
        <tr>
          <td><?= htmlspecialchars($e['titre']) ?> <span class="etu-muted">- <?= htmlspecialchars($e['auteur']) ?></span></td>
          <td>
            <?php if ($e['statut'] === 'en_attente'): ?>
              <span class="etu-badge-pending">Non validé</span>
            <?php else: ?>
              <span class="etu-badge-ok">En cours</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($e['date_retour_prevue']) ?></td>
          <td class="etu-dash-row-actions">
            <?php if ($e['statut'] === 'en_cours'): ?>
              <form method="POST" action="prolonger.php"><input type="hidden" name="emprunt_id" value="<?= (int) $e['id'] ?>"><button class="etu-btn" type="submit">Prolonger</button></form>
              <form method="POST" action="retourner.php"><input type="hidden" name="emprunt_id" value="<?= (int) $e['id'] ?>"><button class="etu-btn danger" type="submit">Rendre</button></form>
            <?php else: ?>
              <span class="etu-muted">Validation bibliothecaire</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="etu-grid etu-dash-two-col">
  <div class="etu-card">
    <h3 class="etu-dash-h3-sm">Derniers favoris</h3>
    <?php foreach ($lastFavs as $fav): ?>
      <p><a href="livre_details.php?id=<?= (int)$fav['id'] ?>"><?= htmlspecialchars($fav['titre']) ?></a> <span class="etu-muted">- <?= htmlspecialchars($fav['auteur']) ?></span></p>
    <?php endforeach; ?>
    <?php if (!$lastFavs): ?><p class="etu-muted">Aucun favori.</p><?php endif; ?>
  </div>
  <div class="etu-card">
    <h3 class="etu-dash-h3-sm">Suggestions</h3>
    <?php foreach ($suggestions as $s): ?>
      <p><a href="livre_details.php?id=<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['titre']) ?></a> <span class="etu-muted">(<?= (int)$s['popularite'] ?> emprunts)</span></p>
    <?php endforeach; ?>
  </div>
</section>

<section class="etu-card etu-dash-activity-block">
  <h3 class="etu-dash-h3-sm">Activites recentes</h3>
  <div class="etu-table-wrap mb-3">
    <table class="etu-table">
      <thead><tr><th>Action</th><th>Livre</th><th>Date</th></tr></thead>
      <tbody>
        <?php if (!$activities): ?>
          <tr><td colspan="3">Aucune activite recente.</td></tr>
        <?php endif; ?>
        <?php foreach ($activities as $a): ?>
          <tr>
            <td><?= htmlspecialchars($a['type_action']) ?></td>
            <td><?= htmlspecialchars($a['titre']) ?></td>
            <td><?= htmlspecialchars($a['date_action']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <h3 class="etu-dash-h3-sm">Activite mensuelle</h3>
  <canvas id="activityChart" height="90" data-chart-months="<?= htmlspecialchars(json_encode(array_values($months)), ENT_QUOTES, 'UTF-8') ?>"></canvas>
</section>

<?php
$extra_js = [
    'https://cdn.jsdelivr.net/npm/chart.js',
    BASE_URL . 'js/etudiant-dashboard.js',
];
include __DIR__ . '/_layout_bottom.php';
?>
