<?php
require_once __DIR__ . '/../../includes/admin_common.php';

$user = requireAdminAccess();

$stmt = $pdo->prepare("
    SELECT
      (SELECT COUNT(*) FROM livres) AS total_livres,
      (SELECT COUNT(*) FROM emprunts WHERE statut = 'en_attente') AS emprunts_en_attente,
      (SELECT COUNT(*) FROM retours WHERE statut = 'en_attente') AS retours_en_attente
");
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

renderAdminPageStart('Profil bibliothecaire', 'profil', $user);
?>

<section class="cards">
  <div class="card" ><div><h5 style="color:white">Livres catalogues</h5></div><div class="value"><?= (int) ($stats['total_livres'] ?? 0) ?></div></div>
  <div class="card"><div><h5 style="color:white">Emprunts en attente</h5></div><div class="value"><?= (int) ($stats['emprunts_en_attente'] ?? 0) ?></div></div>
  <div class="card"><div><h5 style="color:white">Retours en attente</h5></div><div class="value"><?= (int) ($stats['retours_en_attente'] ?? 0) ?></div></div>
</section>

<section class="panel">
  <h2>Informations du compte</h2>
  <table>
    <tbody>
      <tr><th>Nom</th><td><?= htmlspecialchars($user['nom'] ?? '') ?></td></tr>
      <tr><th>Email / identifiant</th><td><?= htmlspecialchars($user['email'] ?? '') ?></td></tr>
      <tr><th>Role</th><td><?= htmlspecialchars($user['role'] ?? '') ?></td></tr>
      <tr><th>ID</th><td><?= (int) ($user['id'] ?? 0) ?></td></tr>
    </tbody>
  </table>
</section>

<?php renderAdminPageEnd(); ?>
