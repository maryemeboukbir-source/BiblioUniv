<?php
require_once __DIR__ . '/../../includes/admin_common.php';

$user = requireAdminAccess();
require_once __DIR__ . '/../../includes/contact_messages.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_read'])) {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            contact_message_mark_read($pdo, $id);
            adminLog('Message contact lu', "ID #$id");
            adminFlash('Message marque comme lu.');
        }
        header('Location: ' . BASE_URL . 'pages/admin/contact-messages.php');
        exit;
    }
    if (isset($_POST['mark_all_read'])) {
        $pdo->exec('UPDATE contact_messages SET lu = 1 WHERE lu = 0');
        adminFlash('Tous les messages ont ete marques comme lus.');
        header('Location: ' . BASE_URL . 'pages/admin/contact-messages.php');
        exit;
    }
}

$messages = contact_messages_recent($pdo, 150);

renderAdminPageStart('Messages contact', 'contacts', $user);
?>

<section class="panel">
  <div class="admin-panel-head">
    <h2>Messages recus depuis le site</h2>
    <?php
    $unread = 0;
    foreach ($messages as $m) {
        if ((int) $m['lu'] === 0) {
            ++$unread;
        }
    }
    ?>
    <?php if ($unread > 0): ?>
      <form method="post" class="inline">
        <input type="hidden" name="mark_all_read" value="1">
        <button type="submit" class="btn-secondary">Tout marquer comme lu</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (!$messages): ?>
    <p class="muted">Aucun message pour le moment.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Nom</th>
          <th>Email</th>
          <th>Message</th>
          <th>Statut</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['created_at']) ?></td>
            <td><?= htmlspecialchars($row['nom']) ?></td>
            <td><a href="mailto:<?= htmlspecialchars($row['email']) ?>"><?= htmlspecialchars($row['email']) ?></a></td>
            <td class="contact-msg-excerpt" title="<?= htmlspecialchars($row['contenu']) ?>"><?= htmlspecialchars(mb_strlen($row['contenu']) > 160 ? mb_substr($row['contenu'], 0, 160) . '…' : $row['contenu']) ?></td>
            <td>
              <?php if ((int) $row['lu'] === 1): ?>
                <span class="status success">Lu</span>
              <?php else: ?>
                <span class="status danger">Non lu</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ((int) $row['lu'] === 0): ?>
                <form method="post" class="inline">
                  <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                  <button type="submit" name="mark_read" value="1" class="btn-secondary">Marquer lu</button>
                </form>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>

<?php renderAdminPageEnd(); ?>
