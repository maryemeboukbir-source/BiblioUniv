<?php
/**
 * Page admin : liste des emprunts, validation ou refus des demandes (statut en_attente).
 */
require_once __DIR__ . '/../../includes/admin_common.php';

$user = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("
            SELECT e.*, l.titre, u.nom
            FROM emprunts e
            INNER JOIN livres l ON l.id = e.livre_id
            INNER JOIN utilisateurs u ON u.id = e.utilisateur_id
            WHERE e.id = ?
        ");
        $stmt->execute([$id]);
        $emprunt = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($emprunt && $emprunt['statut'] === 'en_attente') {
            if ($action === 'validate') {
                // Passe l emprunt en cours effectif et cree la ligne retours attendue.
                $pdo->prepare("UPDATE emprunts SET statut = 'en_cours', updated_at = NOW() WHERE id = ?")->execute([$id]);
                $pdo->prepare("UPDATE livres SET disponible = 0 WHERE id = ?")->execute([$emprunt['livre_id']]);
                $pdo->prepare("
                    INSERT INTO retours (emprunt_id, utilisateur_id, livre_id, date_retour_prevue, statut)
                    VALUES (?, ?, ?, ?, 'en_attente')
                    ON DUPLICATE KEY UPDATE date_retour_prevue = VALUES(date_retour_prevue)
                ")->execute([$id, $emprunt['utilisateur_id'], $emprunt['livre_id'], $emprunt['date_retour_prevue']]);

                adminLog('Validation emprunt', "Emprunt #$id valide pour {$emprunt['nom']} - {$emprunt['titre']}");
                adminFlash('Emprunt validé avec succès.');
            } elseif ($action === 'refuse') {
                // Refus : le livre ne doit plus etre reserve par cette demande.
                $pdo->prepare("UPDATE emprunts SET statut = 'refuse', updated_at = NOW() WHERE id = ?")->execute([$id]);
                adminRecomputeLivresDisponible($pdo);
                adminLog('Refus emprunt', "Emprunt #$id refuse pour {$emprunt['nom']} - {$emprunt['titre']}");
                adminFlash('Emprunt refusé.');
            }
        }
    }

    header('Location: ' . BASE_URL . 'pages/admin/emprunts.php');
    exit;
}

$emprunts = $pdo->query("
    SELECT e.*, l.titre, l.auteur, u.nom, u.email
    FROM emprunts e
    INNER JOIN livres l ON l.id = e.livre_id
    INNER JOIN utilisateurs u ON u.id = e.utilisateur_id
    ORDER BY e.created_at DESC, e.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

renderAdminPageStart('Gestion des emprunts', 'emprunts', $user);
?>

<section class="panel">
  <h2>Liste des emprunts</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Utilisateur</th><th>Livre</th><th>Date emprunt</th><th>Retour prevu</th><th>Statut</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($emprunts as $emprunt): ?>
        <tr>
          <td><?= (int) $emprunt['id'] ?></td>
          <td><?= htmlspecialchars($emprunt['nom']) ?><br><span class="muted"><?= htmlspecialchars($emprunt['email']) ?></span></td>
          <td><?= htmlspecialchars($emprunt['titre']) ?><br><span class="muted"><?= htmlspecialchars($emprunt['auteur']) ?></span></td>
          <td><?= htmlspecialchars($emprunt['date_emprunt']) ?></td>
          <td><?= htmlspecialchars($emprunt['date_retour_prevue']) ?></td>
          <td>
            <?php
              $rawStatut = (string) $emprunt['statut'];
              $statusClass = adminEmpruntStatutClass($rawStatut);
            ?>
            <span class="status <?= $statusClass ?>"><?= htmlspecialchars(adminEmpruntStatutLabel($rawStatut)) ?></span>
          </td>
          <td>
            <?php if ($rawStatut === 'en_attente'): ?>
              <div class="actions">
                <form method="POST" class="inline">
                  <input type="hidden" name="action" value="validate">
                  <input type="hidden" name="id" value="<?= (int) $emprunt['id'] ?>">
                  <button type="submit">Valider</button>
                </form>
                <form method="POST" class="inline">
                  <input type="hidden" name="action" value="refuse">
                  <input type="hidden" name="id" value="<?= (int) $emprunt['id'] ?>">
                  <button type="submit" class="btn-danger">Refuser</button>
                </form>
              </div>
            <?php else: ?>
              <span class="muted">Aucune action</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php renderAdminPageEnd(); ?>
