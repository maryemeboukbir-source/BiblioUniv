<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Espace etudiant';
}
if (!isset($extra_css) || !is_array($extra_css)) {
    $extra_css = [];
}
array_unshift($extra_css, BASE_URL . 'css/etudiant-layout.css');
$flash = etu_get_flash();
include __DIR__ . '/../../includes/header.php';
?>
<main class="etu-wrap container">
  <div class="etu-head">
    <h1><?= htmlspecialchars($pageTitle) ?></h1>
    <p>Bienvenue, <?= htmlspecialchars($_SESSION['user']['nom'] ?? 'Etudiant') ?>.</p>
  </div>

  <?php if ($flash): ?>
    <div class="etu-alert <?= $flash['type'] === 'success' ? 'ok' : 'err' ?>">
      <?= htmlspecialchars($flash['message']) ?>
    </div>
  <?php endif; ?>

