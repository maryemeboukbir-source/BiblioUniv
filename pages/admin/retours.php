<?php
require_once __DIR__ . '/../../includes/admin_common.php';

$user = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'validate' && $id > 0) {
        $stmt = $pdo->prepare("
            SELECT r.*, l.titre
            FROM retours r
            INNER JOIN livres l ON l.id = r.livre_id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $retour = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($retour) {
            $pdo->prepare("UPDATE retours SET statut = 'valide', date_validation = NOW() WHERE id = ?")->execute([$id]);
            $pdo->prepare("UPDATE emprunts SET statut = 'retourne', date_retour_reelle = CURDATE(), updated_at = NOW() WHERE id = ?")->execute([$retour['emprunt_id']]);
            $pdo->prepare("UPDATE livres SET disponible = 1 WHERE id = ?")->execute([$retour['livre_id']]);

            adminLog('Validation retour', "Retour #$id valide pour le livre {$retour['titre']}");
            adminFlash('Retour valide avec succes.');
        }
    }

    header('Location: ' . BASE_URL . 'pages/admin/retours.php');
    exit;
}

$retours = $pdo->query("
    SELECT r.*, l.titre, u.nom, u.email
    FROM retours r
    INNER JOIN livres l ON l.id = r.livre_id
    INNER JOIN utilisateurs u ON u.id = r.utilisateur_id
    ORDER BY r.date_creation DESC, r.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

renderAdminPageStart('Gestion des retours', 'retours', $user);
?>

<section class="panel">
  <h2>Liste des retours</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Utilisateur</th><th>Livre</th><th>Creation</th><th>Statut</th><th>Alerte</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($retours as $retour): ?>
        <?php $isLate = $retour['statut'] === 'en_attente' && strtotime($retour['date_creation']) <= strtotime('-3 days'); ?>
        <tr>
          <td><?= (int) $retour['id'] ?></td>
          <td><?= htmlspecialchars($retour['nom']) ?><br><span class="muted"><?= htmlspecialchars($retour['email']) ?></span></td>
          <td><?= htmlspecialchars($retour['titre']) ?></td>
          <td><?= htmlspecialchars($retour['date_creation']) ?></td>
          <td><span class="status <?= $retour['statut'] === 'valide' ? 'success' : '' ?>"><?= htmlspecialchars($retour['statut']) ?></span></td>
          <td><?= $isLate ? '<span class="status danger">+3 jours</span>' : '<span class="muted">RAS</span>' ?></td>
          <td>
            <?php if ($retour['statut'] === 'en_attente'): ?>
              <form method="POST" class="inline">
                <input type="hidden" name="action" value="validate">
                <input type="hidden" name="id" value="<?= (int) $retour['id'] ?>">
                <button type="submit">Valider le retour</button>
              </form>
            <?php else: ?>
              <span class="muted">Retour traite</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php renderAdminPageEnd(); ?>
