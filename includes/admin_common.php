<?php
require_once __DIR__ . '/../config.php';

/**
 * Execute une fois par requete HTTP la synchronisation emprunts / retours / disponibilite.
 *
 * @param PDO $pdo Connexion PDO partagee (config.php).
 */
function ensureAdminSchema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    syncAdminBorrowState($pdo);
    $initialized = true;
}


/**
 * Libelle francais affiche pour le statut brut d un emprunt (colonne BDD).
 *
 * @param string $statut Valeur emprunts.statut.
 */
function adminEmpruntStatutLabel(string $statut): string
{
    $map = [
        'en_attente' => 'Non validé',
        'en_cours' => 'En cours',
        'refuse' => 'Refusé',
        'annule' => 'Annulé',
        'retourne' => 'Retourné',
        'retourné' => 'Retourné',
    ];

    return $map[$statut] ?? $statut;
}

/**
 * Classe CSS .status supplementaire selon le statut (danger, success, warning).
 */
function adminEmpruntStatutClass(string $statut): string
{
    if (in_array($statut, ['refuse', 'annule'], true)) {
        return 'danger';
    }
    if ($statut === 'en_cours' || $statut === 'en cours') {
        return 'success';
    }
    if ($statut === 'en_attente') {
        return 'warning';
    }

    return '';
}

function adminRecomputeLivresDisponible(PDO $pdo): void
{
    $pdo->exec("
        UPDATE livres l
        SET l.disponible = CASE
            WHEN EXISTS (
                SELECT 1 FROM emprunts e
                WHERE e.livre_id = l.id
                  AND e.statut IN ('en_attente', 'en_cours')
            ) THEN 0
            ELSE 1
        END
    ");
}

/**
 * Synchronise l etat metier : normalisation des statuts, annulation des demandes trop anciennes,
 * disponibilite des livres, creation des lignes retours manquantes pour les emprunts valides.
 *
 * @param PDO $pdo Connexion PDO.
 */
function syncAdminBorrowState(PDO $pdo): void
{
    // Ancien libelle avec espace (flux etudiant) -> en_cours (underscore) pour coherence avec l admin.
    $pdo->exec("
        UPDATE emprunts
        SET statut = 'en_cours', updated_at = NOW()
        WHERE statut = 'en cours'
    ");

    // Demandes non validees par le bibliothecaire au-dela de 7 jours -> annulees (le livre redevient disponible via adminRecomputeLivresDisponible).
    $pdo->exec("
        UPDATE emprunts
        SET statut = 'annule', updated_at = NOW()
        WHERE statut = 'en_attente'
          AND TIMESTAMPDIFF(HOUR, created_at, NOW()) >= 168
    ");

    adminRecomputeLivresDisponible($pdo);

    // Pour chaque emprunt valide (en_cours), garantir une ligne retours en_attente si absente.
    $stmt = $pdo->query("
        SELECT e.id, e.utilisateur_id, e.livre_id, e.date_retour_prevue
        FROM emprunts e
        LEFT JOIN retours r ON r.emprunt_id = e.id
        WHERE e.statut = 'en_cours' AND r.id IS NULL
    ");

    $insert = $pdo->prepare("
        INSERT INTO retours (emprunt_id, utilisateur_id, livre_id, date_retour_prevue, statut)
        VALUES (?, ?, ?, ?, 'en_attente')
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $insert->execute([
            $row['id'],
            $row['utilisateur_id'],
            $row['livre_id'],
            $row['date_retour_prevue'],
        ]);
    }
}

/**
 * Verifie la session : utilisateur connecte avec role admin ou bibliothecaire.
 * Redirige vers login si absent ; repond 403 si role insuffisant.
 *
 * @return array Tableau utilisateur ($_SESSION['user']).
 */
function requireAdminAccess(): array
{
    global $pdo;
    ensureAdminSchema($pdo);

    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        header('Location: ' . BASE_URL . 'pages/login.php');
        exit;
    }

    $role = strtolower(trim((string) ($_SESSION['user']['role'] ?? '')));
    if (!in_array($role, ['admin', 'bibliothecaire'], true)) {
        http_response_code(403);
        exit('Acces refuse.');
    }

    return $_SESSION['user'];
}

/**
 * Insere une ligne dans activites pour l audit (action + details optionnels).
 *
 * @param string $action  Libelle court (ex. Validation emprunt).
 * @param string $details Texte libre (ex. nom livre, id).
 */
function adminLog(string $action, string $details = ''): void
{
    global $pdo;
    ensureAdminSchema($pdo);

    $utilisateurId = $_SESSION['user']['id'] ?? null;
    if (!is_numeric($utilisateurId) || (int) $utilisateurId <= 0) {
        $utilisateurId = null;
    } else {
        $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE id = ? LIMIT 1");
        $check->execute([(int) $utilisateurId]);
        if (!$check->fetchColumn()) {
            $utilisateurId = null;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO activites (utilisateur_id, action, details) VALUES (?, ?, ?)");
    $stmt->execute([$utilisateurId, $action, $details]);
}

/**
 * Message flash admin : avec $message non null, enregistre ; sans argument, consomme et retourne le dernier.
 *
 * @param string|null $message Texte a afficher une fois, ou null pour lecture.
 * @param string        $type  success|error (classe CSS .flash).
 * @return array|null ['message'=>..., 'type'=>...] ou null.
 */
function adminFlash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['admin_flash'] = ['message' => $message, 'type' => $type];
        return null;
    }

    if (!isset($_SESSION['admin_flash'])) {
        return null;
    }

    $flash = $_SESSION['admin_flash'];
    unset($_SESSION['admin_flash']);
    return $flash;
}

/**
 * Liens du menu lateral admin (cle => label + href).
 */
function adminSidebarItems(): array
{
    return [
        'dashboard' => ['label' => 'Dashboard', 'href' => BASE_URL . 'pages/admin/dashboard.php'],
        'contacts' => ['label' => 'Messages contact', 'href' => BASE_URL . 'pages/admin/contact-messages.php'],
        'livres' => ['label' => 'Livres', 'href' => BASE_URL . 'pages/admin/livres.php'],
        'emprunts' => ['label' => 'Emprunts', 'href' => BASE_URL . 'pages/admin/emprunts.php'],
        'retours' => ['label' => 'Retours', 'href' => BASE_URL . 'pages/admin/retours.php'],
        'utilisateurs' => ['label' => 'Utilisateurs', 'href' => BASE_URL . 'pages/admin/utilisateurs.php'],
        'profil' => ['label' => 'Profil', 'href' => BASE_URL . 'pages/admin/profil.php'],
    ];
}

/**
 * Affiche le contenu HTML du menu (sidebar desktop et offcanvas mobile).
 *
 * @param array  $items      Resultat de adminSidebarItems().
 * @param string $activeKey  Cle de la page courante pour la classe .active.
 * @param int    $contactUnread Nombre de messages contact non lus (badge).
 * @param array  $user       Utilisateur connecte (nom, email, role).
 */
function renderAdminSidebarContent(array $items, string $activeKey, int $contactUnread, array $user): void
{
    ?>
      <div class="brand">Biblio Admin</div>
      <div class="sidebar-section">Navigation</div>
      <?php foreach ($items as $key => $item): ?>
        <a href="<?= htmlspecialchars($item['href']) ?>" class="<?= $key === $activeKey ? 'active' : '' ?>">
          <span class="sidebar-link-text"><?= htmlspecialchars($item['label']) ?></span>
          <?php if ($key === 'contacts' && $contactUnread > 0): ?>
            <span class="sidebar-badge"><?= (int) $contactUnread ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a href="<?= BASE_URL ?>pages/logout.php" class="logout-link">Deconnexion</a>
      <div class="sidebar-section">Compte</div>
      <div class="user-box">
        <strong><?= htmlspecialchars($user['nom'] ?? 'Bibliothecaire') ?></strong>
        <div class="muted"><?= htmlspecialchars($user['email'] ?? '') ?></div>
        <div class="muted">Role: <?= htmlspecialchars($user['role'] ?? '') ?></div>
      </div>
      
    <?php
}

/**
 * Debut du document HTML admin : head, sidebar, zone principale, flash, notifications contact.
 *
 * @param string $title     Titre de la page (balise title + h1).
 * @param string $activeKey Cle menu (dashboard, livres, ...).
 * @param array  $user      Utilisateur connecte.
 */
function renderAdminPageStart(string $title, string $activeKey, array $user): void
{
    global $pdo;
    $flash = adminFlash();
    $items = adminSidebarItems();
    require_once __DIR__ . '/contact_messages.php';
    $contactUnread = isset($pdo) ? contact_messages_unread_count($pdo) : 0;
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title) ?> - Bibliothecaire</title>
  <link rel="icon" href="data:,">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
</head>
<body>
  <div id="adminPreloader" class="admin-preloader" aria-live="polite" aria-busy="true">
    <div class="admin-preloader-inner">
      <div class="admin-preloader-title">Biblio<em>Univ</em></div>
      <div class="admin-preloader-bar" role="progressbar" aria-label="Chargement"></div>
    </div>
  </div>
  <div class="admin-layout">
    <!-- Desktop sidebar -->
    <aside class="sidebar d-none d-lg-block">
      <?php renderAdminSidebarContent($items, $activeKey, $contactUnread, $user); ?>
    </aside>

    <!-- Mobile sidebar (Bootstrap offcanvas) -->
    <div class="offcanvas offcanvas-start admin-offcanvas d-lg-none" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="adminSidebarLabel">Menu admin</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
      </div>
      <div class="offcanvas-body sidebar">
        <?php renderAdminSidebarContent($items, $activeKey, $contactUnread, $user); ?>
      </div>
    </div>

    <main class="content">
      <div class="admin-topbar d-lg-none">
        <button class="btn btn-outline-warning btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar">
          Menu
        </button>
        <div class="admin-topbar-title"><?= htmlspecialchars($title) ?></div>
      </div>
      <div class="page-header">
        <div>
          <h1><?= htmlspecialchars($title) ?></h1>
          <div class="subtitle">Espace bibliothecaire de gestion de la bibliotheque</div>
        </div>
        <div class="badge"><?= htmlspecialchars($user['role'] ?? 'bibliothecaire') ?></div>
      </div>
      <?php if ($flash): ?>
        <div class="flash <?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
      <?php endif; ?>
      <?php if ($contactUnread > 0): ?>
        <div class="admin-contact-notif" role="status">
          <strong><?= (int) $contactUnread ?></strong> message(s) de contact non lu(s).
          <a href="<?= BASE_URL ?>pages/admin/contact-messages.php">Ouvrir la boite Messages contact</a>
        </div>
      <?php endif; ?>
<?php
}

/**
 * Fin du layout admin et script de retrait du preloader apres chargement.
 */
function renderAdminPageEnd(): void
{
    ?>
    </main>
  </div>
  <script>
  (function () {
    var el = document.getElementById('adminPreloader');
    if (!el) return;
    var minMs = 450;
    var start = Date.now();
    function done() {
      var rest = Math.max(0, minMs - (Date.now() - start));
      setTimeout(function () {
        el.classList.add('admin-preloader--hide');
        el.setAttribute('aria-busy', 'false');
        setTimeout(function () { el.remove(); }, 480);
      }, rest);
    }
    if (document.readyState === 'complete') done();
    else window.addEventListener('load', done);
  })();
  </script>
</body>
</html>
<?php
}
