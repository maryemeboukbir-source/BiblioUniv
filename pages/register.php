<?php
require("../config.php");

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom         = trim($_POST['nom'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = trim($_POST['password'] ?? '');
    $confirm     = trim($_POST['confirm_password'] ?? '');
    $role        = 'etudiant'; // inscription réservée aux étudiants

    // Validation
    if (empty($nom) || empty($email) || empty($password) || empty($confirm)) {
        $error = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse e-mail invalide.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($password !== $confirm) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Cet email est déjà utilisé.";
        } else {
            // Hash du mot de passe
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insertion (table utilisateurs avec colonnes : nom, email, password, role)
            $sql = "INSERT INTO utilisateurs (nom, email, password, role) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$nom, $email, $hashedPassword, $role])) {
                $success = "Inscription réussie ! Vous allez être redirigé vers la connexion.";
                header("refresh:2; url=login.php");
                exit;
            } else {
                $error = "Erreur technique. Veuillez réessayer.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Inscription — Bibliouniv</title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logob.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500&family=DM+Mono&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/register.css">
</head>
<body>

<div class="page">

  <!-- Left decorative panel -->
  <div class="panel-left">
    <img class="bg" src="/BiblioUniv_IL/images/library-reading.jpg" alt="Bibliothèque" />
    <div class="panel-content">
      <div class="panel-icon">
        <img src="/BiblioUniv_IL/images/logob.png" alt="Logo Bibliotheque" />
      </div>
      <div class="panel-brand">Biblio<em>Verse</em></div>
      <p class="panel-quote">
        "Rejoignez une communauté de lecteurs passionnés.<br/>
        Chaque nouveau membre est une histoire qui commence."
      </p>
      <div class="feather">✦</div>
    </div>
  </div>

  <!-- Right form panel -->
  <div class="panel-right">
    <div class="form-box">

      <a href="/BiblioUniv_IL/index.php" class="mobile-brand">
        <img src="/BiblioUniv_IL/images/logob.png" alt="Logo Bibliotheque" />
        Biblio<em>Univ</em>
      </a>

      <h1 class="form-title">Créer un compte</h1>
      <p class="form-subtitle">Inscription réservée aux étudiants</p>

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

      <?php if ($success): ?>
        <div class="success-msg">
          <svg viewBox="0 0 24 24" width="15" height="15" stroke="currentColor" fill="none" stroke-width="2">
            <path d="M20 6L9 17l-5-5"/>
          </svg>
          <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">

        <!-- Nom complet -->
        <div class="field">
          <svg viewBox="0 0 24 24">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
          <input type="text" name="nom" placeholder="Nom complet" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required autocomplete="name" />
        </div>

        <!-- Email -->
        <div class="field">
          <svg viewBox="0 0 24 24">
            <rect x="2" y="4" width="20" height="16" rx="2"/>
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
          </svg>
          <input type="email" name="email" placeholder="Adresse e-mail" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email" />
        </div>

        <!-- Mot de passe -->
        <div class="field">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <input type="password" name="password" id="password" placeholder="Mot de passe (min. 6 caractères)" required autocomplete="new-password" />
          <button type="button" class="eye-btn" onclick="togglePassword('password', 'eyePw')" aria-label="Afficher le mot de passe">
            <svg id="eyePw" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>

        <!-- Confirmation mot de passe -->
        <div class="field">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <input type="password" name="confirm_password" id="confirmPw" placeholder="Confirmer le mot de passe" required autocomplete="off" />
          <button type="button" class="eye-btn" onclick="togglePassword('confirmPw', 'eyeConfirm')" aria-label="Afficher la confirmation">
            <svg id="eyeConfirm" viewBox="0 0 24 24">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>

        <button type="submit" class="btn-submit">
          S'inscrire
          <svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </button>

      </form>

      <div class="divider"><span>ou</span></div>

      <p class="form-footer">
        Déjà inscrit ?
        <a href="login.php">Se connecter</a>
      </p>
      <p class="privacy-link">
        En vous inscrivant, vous acceptez notre
        <a href="/BiblioUniv_IL/pages/politique-confidentialite.php">Politique de confidentialite</a>.
      </p>

    </div>
  </div>

</div>

<script src="<?= BASE_URL ?>js/register.js"></script>
</body>
</html>