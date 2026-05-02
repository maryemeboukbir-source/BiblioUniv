<?php
/**
 * Tableau de bord bibliothecaire : indicateurs, graphique des statuts d emprunts,
 * alertes retards de validation des retours, messages contact et journal d activites.
 */
require_once __DIR__ . '/../../includes/admin_common.php';
require_once __DIR__ . '/../../includes/contact_messages.php';

$user = requireAdminAccess();

/** Compteurs globaux (livres, emprunts, utilisateurs, retours). */
$stats = [
    'livres' => (int) $pdo->query("SELECT COUNT(*) FROM livres")->fetchColumn(),
    'emprunts' => (int) $pdo->query("SELECT COUNT(*) FROM emprunts")->fetchColumn(),
    'utilisateurs' => (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn(),
    'retours' => (int) $pdo->query("SELECT COUNT(*) FROM retours")->fetchColumn(),
];

/** Nombre d emprunts par statut (cle = statut BDD). */
$statusCounts = $pdo->query("
    SELECT statut, COUNT(*) AS total
    FROM emprunts
    GROUP BY statut
")->fetchAll(PDO::FETCH_KEY_PAIR);

/** Dernieres actions enregistrees dans activites. */
$latestActivities = $pdo->query("
    SELECT a.action, a.details, a.created_at, u.nom
    FROM activites a
    LEFT JOIN utilisateurs u ON u.id = a.utilisateur_id
    ORDER BY a.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

/**
 * Retours dont la demande de restitution est toujours en_attente cote admin
 * et date de creation >= 3 jours (alerte rouge sur le dashboard).
 */
$lateReturns = $pdo->query("
    SELECT r.id, l.titre, u.nom, r.date_creation
    FROM retours r
    INNER JOIN livres l ON l.id = r.livre_id
    INNER JOIN utilisateurs u ON u.id = r.utilisateur_id
    WHERE r.statut = 'en_attente'
      AND TIMESTAMPDIFF(DAY, r.date_creation, NOW()) >= 3
    ORDER BY r.date_creation ASC
")->fetchAll(PDO::FETCH_ASSOC);

$recentContactMessages = contact_messages_recent($pdo, 8);
$contactUnreadTotal = contact_messages_unread_count($pdo);

renderAdminPageStart('Dashboard', 'dashboard', $user);
?>

<div class="admin-dashboard">
<?php if ($lateReturns): ?>
  <div class="flash error flash--late-returns" role="alert">
    <strong><?= count($lateReturns) ?></strong> retour(s) en attente depuis plus de 3 jours.
  </div>
<?php endif; ?>

<div class="cards">
  <div class="card">
    <div class="dash-card-label" style="color:white">Total livres</div>
    <div class="value"><?= $stats['livres'] ?></div>
  </div>
  <div class="card">
    <div class="dash-card-label" style="color:white">Total emprunts</div>
    <div class="value"><?= $stats['emprunts'] ?></div>
  </div>
  <div class="card">
    <div class="dash-card-label" style="color:white">Total utilisateurs</div>
    <div class="value"><?= $stats['utilisateurs'] ?></div>
  </div>
  <div class="card">
    <div class="dash-card-label" style="color:white">Total retours</div>
    <div class="value"><?= $stats['retours'] ?></div>
  </div>
</div>

<div class="panel-grid">
  <section class="panel">
    <div class="admin-panel-head">
      <h2>Repartition des emprunts</h2>
      <span class="badge">Non validé / En cours</span>
    </div>
    <div class="admin-chart-wrap">
      <canvas id="empruntsChart" data-pending="<?= (int) ($statusCounts['en_attente'] ?? 0) ?>" data-cours="<?= (int) ($statusCounts['en_cours'] ?? 0) ?>"></canvas>
    </div>
  </section>

  <section class="panel">
    <h2>Retours a surveiller</h2>
    <?php if ($lateReturns): ?>
      <table>
        <thead>
          <tr><th>Livre</th><th>Utilisateur</th><th>Demande</th></tr>
        </thead>
        <tbody>
          <?php foreach ($lateReturns as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['titre']) ?></td>
              <td><?= htmlspecialchars($item['nom']) ?></td>
              <td><?= htmlspecialchars($item['date_creation']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p class="admin-dashboard-muted">Aucune alerte de retour en attente.</p>
    <?php endif; ?>
  </section>
</div>

<section class="panel">
  <div class="admin-panel-head">
    <h2>Messages contact recents</h2>
    <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>pages/admin/contact-messages.php">
      Voir tous
      <?php if ($contactUnreadTotal > 0): ?>
        <span class="sidebar-badge" style="margin-left:8px;"><?= (int) $contactUnreadTotal ?></span>
      <?php endif; ?>
    </a>
  </div>
  <?php if ($recentContactMessages): ?>
    <table>
      <thead>
        <tr><th>Date</th><th>Nom</th><th>Email</th><th>Extrait</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($recentContactMessages as $cm): ?>
          <tr>
            <td><?= htmlspecialchars($cm['created_at']) ?></td>
            <td><?= htmlspecialchars($cm['nom']) ?></td>
            <td><?= htmlspecialchars($cm['email']) ?></td>
            <td class="contact-msg-excerpt"><?php
              $ex = (string) $cm['contenu'];
                if (function_exists('mb_strlen') && mb_strlen($ex) > 70) {
                    $short = mb_substr($ex, 0, 70) . '…';
                } elseif (strlen($ex) > 70) {
                    $short = substr($ex, 0, 70) . '…';
                } else {
                    $short = $ex;
                }
                echo htmlspecialchars($short);
              ?></td>
            <td>
              <?php if ((int) $cm['lu'] === 0): ?>
                <span class="status danger">Nouveau</span>
              <?php else: ?>
                <span class="status success">Lu</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="admin-dashboard-muted">Aucun message via le formulaire du site pour le moment.</p>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>10 dernieres activites</h2>
  <?php if ($latestActivities): ?>
    <table>
      <thead>
        <tr><th>Action</th><th>Details</th><th>Utilisateur</th><th>Date</th></tr>
      </thead>
      <tbody>
        <?php foreach ($latestActivities as $activity): ?>
          <tr>
            <td><?= htmlspecialchars($activity['action']) ?></td>
            <td class="contact-msg-excerpt"><?= htmlspecialchars($activity['details'] ?: '-') ?></td>
            <td><?= htmlspecialchars($activity['nom'] ?: 'Systeme') ?></td>
            <td><?= htmlspecialchars($activity['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="admin-dashboard-muted">Aucune activite enregistree pour le moment.</p>
  <?php endif; ?>
</section>
</div>

<script src="<?= BASE_URL ?>js/admin-dashboard.js"></script>

<?php renderAdminPageEnd(); ?>
