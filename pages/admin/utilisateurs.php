<?php
require_once __DIR__ . '/../../includes/admin_common.php';

$user = requireAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0 && $id !== (int) ($user['id'] ?? 0)) {
        $stmt = $pdo->prepare("SELECT nom, email FROM utilisateurs WHERE id = ?");
        $stmt->execute([$id]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($target) {
            $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$id]);
            adminLog('Suppression utilisateur', "Utilisateur supprime: {$target['nom']} ({$target['email']})");
            adminFlash('Utilisateur supprime avec succes.');
        }
    } elseif ($action === 'delete') {
        adminFlash('Vous ne pouvez pas supprimer votre propre compte connecte.', 'error');
    }

    header('Location: ' . BASE_URL . 'pages/admin/utilisateurs.php');
    exit;
}

$users = $pdo->query("SELECT id, nom, email, role, created_at FROM utilisateurs ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

renderAdminPageStart('Gestion des utilisateurs', 'utilisateurs', $user);
?>

<section class="panel">
  <h2>Liste des utilisateurs</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Nom</th><th>Email</th><th>Role</th><th>Creation</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $row): ?>
        <tr>
          <td><?= (int) $row['id'] ?></td>
          <td><?= htmlspecialchars($row['nom']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><span class="status <?= in_array($row['role'], ['admin', 'bibliothecaire'], true) ? 'success' : '' ?>"><?= htmlspecialchars($row['role']) ?></span></td>
          <td><?= htmlspecialchars($row['created_at']) ?></td>
          <td>
            <?php if ((int) $row['id'] !== (int) ($user['id'] ?? 0)): ?>
              <form method="POST" class="inline" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <button type="submit" class="btn-danger">Supprimer</button>
              </form>
            <?php else: ?>
              <span class="muted">Compte connecte</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php renderAdminPageEnd(); ?>
