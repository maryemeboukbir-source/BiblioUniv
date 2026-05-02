<?php
// includes/header.php
require_once __DIR__ . '/../config.php';
if (!isset($extra_css) || !is_array($extra_css)) {
    $extra_css = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bibliouniv</title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logob.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500&family=DM+Mono&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/footer.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/acceuil.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/header-nav.css">
  <?php foreach ($extra_css as $cssHref): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars((string) $cssHref, ENT_QUOTES, 'UTF-8') ?>">
  <?php endforeach; ?>
  <script src="<?= BASE_URL ?>js/header-user-dropdown.js" defer></script>
</head>
<body>

  <div id="preloader" aria-live="polite" aria-busy="true">
    <div class="admin-preloader-inner">
      <div class="preloader-title">Biblio<em>Univ</em></div>
      <div class="preloader-bar" role="progressbar" aria-label="Chargement"><div id="preloaderFill"></div></div>
    </div>
  </div>
  
  <div id="cursorDot"></div><div id="cursorRing"></div>

  <header class="site-header" id="siteHeader">
    <div class="header-glow"></div>
    <nav class="nav-container">
      <a href="<?= BASE_URL ?>index.php" class="nav-logo">
        <img src="<?= BASE_URL ?>images/logob.png" alt="Bibliouniv" class="logo-img">
        <span class="logo-text">Bibliouniv</span>
      </a>

      <?php
      // Vérification sécurisée de la session utilisateur
      $isLoggedIn = isset($_SESSION['user']) && is_array($_SESSION['user']);
      $displayName = 'Membre';
      $initial = 'M';
      $profileUrl = BASE_URL . 'pages/login.php';
      $logoutUrl = BASE_URL . 'pages/logout.php';
      if ($isLoggedIn):
        $userData = $_SESSION['user'];
        $userRole = strtolower(trim((string) ($userData['role'] ?? 'etudiant')));
        $isAdminUser = in_array($userRole, ['admin', 'bibliothecaire'], true);
        $dashboardUrl = $isAdminUser ? (BASE_URL . 'pages/admin/dashboard.php') : (BASE_URL . 'pages/etudiant/dashboard.php');
        $catalogueUrl = $isAdminUser ? (BASE_URL . 'pages/admin/livres.php') : (BASE_URL . 'pages/etudiant/catalogue.php');
        $profileUrl = $isAdminUser ? (BASE_URL . 'pages/admin/profil.php') : (BASE_URL . 'pages/etudiant/profil.php');
        $logoutUrl = $isAdminUser ? (BASE_URL . 'pages/logout.php') : (BASE_URL . 'pages/etudiant/logout.php');
        // Récupération du nom ou email sans erreur
        if (!empty($userData['nom']) && is_string($userData['nom'])) {
            $displayName = $userData['nom'];
        } elseif (!empty($userData['email']) && is_string($userData['email'])) {
            $displayName = $userData['email'];
        }
        $initial = strtoupper(mb_substr($displayName, 0, 1));
      ?>
        <?php if ($isAdminUser): ?>
          <ul class="nav-menu" id="navMenu">
            <li><a href="<?= BASE_URL ?>index.php" class="nav-link">Accueil</a></li>
            <li><a href="<?= $dashboardUrl ?>" class="nav-link">Dashboard</a></li>
            <li><a href="<?= $catalogueUrl ?>" class="nav-link">Catalogue</a></li>
            <li><a href="<?= $profileUrl ?>" class="nav-link">Profil</a></li>
            <li><a href="<?= BASE_URL ?>pages/contact.php" class="nav-link">Contact</a></li>
          </ul>
        <?php else: ?>
          <ul class="nav-menu" id="navMenu">
            <li><a href="<?= BASE_URL ?>index.php" class="nav-link">Accueil</a></li>
            <li><a href="<?= BASE_URL ?>pages/etudiant/dashboard.php" class="nav-link">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>pages/etudiant/catalogue.php" class="nav-link">Catalogue</a></li>
            <li><a href="<?= BASE_URL ?>pages/etudiant/favoris.php" class="nav-link">Favoris</a></li>
            <li><a href="<?= BASE_URL ?>pages/etudiant/profil.php" class="nav-link">Profil</a></li>
          </ul>
        <?php endif; ?>
     <?php else: ?>
  <ul class="nav-menu" id="navMenu">
    <li><a href="<?= BASE_URL ?>index.php#accueil" class="nav-link">Accueil</a></li>
    <li><a href="<?= BASE_URL ?>index.php#collections" class="nav-link">Collections</a></li>
    <li><a href="<?= BASE_URL ?>index.php#categories" class="nav-link">Catalogue</a></li>
    <li><a href="<?= BASE_URL ?>index.php#apropos" class="nav-link">À propos</a></li>
    <li><a href="<?= BASE_URL ?>index.php#temoignages" class="nav-link">Témoignages</a></li>
    <li><a href="<?= BASE_URL ?>index.php#contact" class="nav-link">Contact</a></li>
  </ul>
<?php endif; ?>

      <div class="nav-actions">
        <button class="btn-search" id="btnSearch" aria-label="Rechercher">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.35-4.35"/>
          </svg>
        </button>

        <?php if ($isLoggedIn): ?>
          <div class="user-dropdown" id="userDropdown">
            <button type="button" class="user-avatar user-avatar-btn" id="userDropdownToggle" aria-haspopup="true" aria-expanded="false">
              <span class="user-name"><?= htmlspecialchars($displayName) ?></span>
              <div class="avatar-circle"><?= htmlspecialchars($initial) ?></div>
            </button>
            <div class="dropdown-menu">
              <a href="<?= $logoutUrl ?>" class="dropdown-item logout-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                  <polyline points="16 17 21 12 16 7"/>
                  <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>Deconnexion</span>
              </a>
            </div>
          </div>
        <?php else: ?>
          <a href="<?= BASE_URL ?>pages/login.php" class="btn-login">Se connecter</a>
        <?php endif; ?>

        <button class="burger" id="burgerBtn" aria-label="Menu"><span></span><span></span><span></span></button>
      </div>
    </nav>

    <div class="search-bar" id="searchBar">
      <div class="search-inner">
        <input type="text" placeholder="Rechercher un livre, un auteur, un sujet…" id="searchInput" />
        <button class="btn-go">Chercher</button>
      </div>
    </div>
  </header>
