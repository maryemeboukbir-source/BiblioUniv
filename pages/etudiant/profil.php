<?php
require_once __DIR__ . '/_common.php';

$userId = etu_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pwd = trim($_POST['new_password'] ?? '');
    $pwd2 = trim($_POST['confirm_password'] ?? '');

    if ($nom === '' || $email === '') {
        etu_set_flash('error', 'Nom et email obligatoires.');
        header('Location: profil.php');
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        etu_set_flash('error', 'Email invalide.');
        header('Location: profil.php');
        exit;
    }
    if ($pwd !== '' && $pwd !== $pwd2) {
        etu_set_flash('error', 'Confirmation du mot de passe incorrecte.');
        header('Location: profil.php');
        exit;
    }

    $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id <> ?");
    $check->execute([$email, $userId]);
    if ($check->fetchColumn()) {
        etu_set_flash('error', 'Cet email est deja utilise.');
        header('Location: profil.php');
        exit;
    }

    try {
        if ($pwd !== '') {
            $hash = password_hash($pwd, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ?, password = ? WHERE id = ?");
            $stmt->execute([$nom, $email, $hash, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ? WHERE id = ?");
            $stmt->execute([$nom, $email, $userId]);
        }
    } catch (PDOException $e) {
        etu_set_flash('error', 'Erreur lors de la mise a jour du profil.');
        header('Location: profil.php');
        exit;
    }

    $_SESSION['user']['nom'] = $nom;
    $_SESSION['user']['email'] = $email;
    etu_set_flash('success', 'Profil mis a jour avec succes.');
    header('Location: profil.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nom, email FROM utilisateurs WHERE id = ?");
$stmt->execute([$userId]);
$profil = $stmt->fetch(PDO::FETCH_ASSOC);

$extra_css = [BASE_URL . 'css/etudiant-profil.css'];
$pageTitle = 'Mon profil';
include __DIR__ . '/_layout_top.php';
?>

<div class="etu-profile-wrap">
  <section class="etu-panel">
    <h2>Informations du compte</h2>
    <table class="etu-info-table">
      <tbody>
        <tr><th>Nom</th><td><?= htmlspecialchars($profil['nom'] ?? '') ?></td></tr>
        <tr><th>Email</th><td><?= htmlspecialchars($profil['email'] ?? '') ?></td></tr>
        <tr><th>Role</th><td>etudiant</td></tr>
        <tr><th>ID</th><td><?= (int) $userId ?></td></tr>
      </tbody>
    </table>
  </section>

  <section class="etu-panel">
    <h2>Modifier le profil</h2>
    <form method="POST" class="etu-form-grid">
      <div>
        <label class="etu-label">Nom complet</label>
        <input class="etu-input" type="text" name="nom" value="<?= htmlspecialchars($profil['nom'] ?? '') ?>" required>
      </div>
      <div>
        <label class="etu-label">Email</label>
        <input class="etu-input" type="email" name="email" value="<?= htmlspecialchars($profil['email'] ?? '') ?>" required>
      </div>
      <div>
        <label class="etu-label">Nouveau mot de passe (optionnel)</label>
        <input class="etu-input" type="password" name="new_password" minlength="6">
      </div>
      <div>
        <label class="etu-label">Confirmer le mot de passe</label>
        <input class="etu-input" type="password" name="confirm_password" minlength="6">
      </div>
      <div class="full">
        <button class="etu-btn primary" type="submit">Enregistrer les modifications</button>
        <a class="etu-btn danger etu-logout-inline" href="logout.php">Deconnexion</a>
      </div>
    </form>
  </section>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
