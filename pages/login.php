<?php

require("../config.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login    = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login && $password) {
        // Login admin (table admins) puis login etudiant (table utilisateurs)
        $adminStmt = $pdo->prepare("SELECT id, email, password FROM admins WHERE email = ? LIMIT 1");
        $adminStmt->execute([$login]);
        $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
        if ($admin && password_verify($password, (string) ($admin['password'] ?? ''))) {
            $_SESSION['user'] = [
                'id' => 0,
                'nom' => 'Administrateur',
                'email' => (string) ($admin['email'] ?? $login),
                'role' => 'admin',
            ];
            header("Location: " . BASE_URL . "pages/admin/dashboard.php");
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $isPasswordValid = false;
        if ($user) {
            $isPasswordValid = password_verify($password, $user['password']);
        }

        if ($user && $isPasswordValid) {
            $userRole = strtolower(trim((string) ($user['role'] ?? '')));
            $isAdminAccount = in_array($userRole, ['admin', 'bibliothecaire'], true);

            $_SESSION['user'] = $user;

            if ($isAdminAccount) {
                header("Location: " . BASE_URL . "pages/admin/dashboard.php");
            } else {
                header("Location: " . BASE_URL . "pages/etudiant/dashboard.php");
            }
            exit;
        }

        $error = "Email ou mot de passe incorrect.";
    } else {
        $error = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Connexion — Bibliouniv</title>
 <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logob.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500&family=DM+Mono&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/login.css">
</head>
<body>

<div class="page">

  <!-- ══ Left decorative panel ══ -->
  <div class="panel-left">
    <img class="bg" src="/BiblioUniv_IL/images/library-reading.jpg" alt="Bibliothèque" />
    <div class="panel-content">

      <div class="panel-icon">
        <img src="/BiblioUniv_IL/images/logob.png" alt="Logo Bibliotheque">
      </div>

      <div class="panel-brand">Biblio<em>Univ</em></div>

      <p class="panel-quote">
        "The only thing that you absolutely have to know,<br/>
        is the location of the library."<br/>
        — Albert Einstein
      </p>

      <div class="feather">✦</div>

    </div>
  </div>

  <!-- ══ Right form panel ══ -->
  <div class="panel-right">
    <div class="form-box">
      <a href="<?= BASE_URL ?>index.php" class="back-home" aria-label="Retour à l'accueil">←</a><br

      <!-- Mobile brand -->
      <a href="/BiblioUniv_IL/index.php" class="mobile-brand">
        <img src="/BiblioUniv_IL/images/logob.png" alt="Logo Bibliotheque">
        Biblio<em>Verse</em>
      </a>

      <h1 class="form-title">Bienvenue</h1>
      <p class="form-subtitle">Connectez-vous pour continuer votre parcours</p>

      <?php if ($error): ?>
        <div class="error-msg">
          <svg viewBox="0 0 24 24" width="15" height="15" stroke="currentColor" fill="none" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
          </svg>
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">

        <!-- Identifiant -->
        <div class="field">
          <svg viewBox="0 0 24 24">
            <rect x="2" y="4" width="20" height="16" rx="2"/>
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
          </svg>
          <input
            type="text"
            name="login"
            placeholder="Adresse e-mail ou identifiant admin"
            value="<?= htmlspecialchars($_POST['login'] ?? '') ?>"
            required
            autocomplete="username"
          />
        </div>

        <!-- Password -->
        <div class="field">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <input
            type="password"
            name="password"
            id="passwordInput"
            placeholder="Mot de passe"
            required
            autocomplete="current-password"
          />
          <button type="button" class="eye-btn" onclick="togglePassword()" aria-label="Afficher le mot de passe">
            <svg id="eyeIcon" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>

        <button type="submit" class="btn-submit">
          Se connecter
          <svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>

      </form>

      <div class="divider"><span>ou</span></div>

      <p class="form-footer">
        Pas encore de compte ?
        <a href="/BiblioUniv_IL/pages/register.php">S'inscrire</a>
      </p>
      <p class="privacy-link">
        En continuant, vous acceptez notre
        <a href="/BiblioUniv_IL/pages/politique-confidentialite.php">Politique de confidentialite</a>.
      </p>

    </div>
  </div>

</div>

<script src="<?= BASE_URL ?>js/login.js"></script>
</body>
</html>