<?php
require_once __DIR__ . '/../../includes/admin_common.php';

$user = requireAdminAccess();
$editingBook = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $titre = trim($_POST['titre'] ?? '');
        $auteur = trim($_POST['auteur'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $editeur = trim($_POST['editeur'] ?? '');
        $annee = trim($_POST['annee_publication'] ?? '');
        $categorie = trim($_POST['categorie'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $couverture = trim($_POST['couverture'] ?? '');
        $disponible = isset($_POST['disponible']) ? 1 : 0;

        if ($titre === '' || $auteur === '') {
            adminFlash('Le titre et l auteur sont obligatoires.', 'error');
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE livres
                        SET titre = ?, auteur = ?, isbn = ?, editeur = ?, annee_publication = ?, categorie = ?, description = ?, couverture = ?, disponible = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$titre, $auteur, $isbn ?: null, $editeur ?: null, $annee ?: null, $categorie ?: 'general', $description ?: null, $couverture ?: null, $disponible, $id]);
                    adminLog('Modification livre', "Livre #$id modifie: $titre");
                    adminFlash('Livre modifie avec succes.');
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO livres (titre, auteur, isbn, editeur, annee_publication, categorie, description, couverture, disponible)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$titre, $auteur, $isbn ?: null, $editeur ?: null, $annee ?: null, $categorie ?: 'general', $description ?: null, $couverture ?: null, $disponible]);
                    adminLog('Ajout livre', "Livre ajoute: $titre");
                    adminFlash('Livre ajoute avec succes.');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    adminFlash('ISBN deja utilise. Merci de saisir un ISBN unique.', 'error');
                } else {
                    adminFlash('Erreur technique pendant l enregistrement du livre.', 'error');
                }
            }
        }

        header('Location: ' . BASE_URL . 'pages/admin/livres.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("SELECT titre FROM livres WHERE id = ?");
            $stmt->execute([$id]);
            $titre = (string) $stmt->fetchColumn();

            $pdo->prepare("DELETE FROM livres WHERE id = ?")->execute([$id]);
            adminLog('Suppression livre', "Livre supprime: #$id $titre");
            adminFlash('Livre supprime avec succes.');
        }

        header('Location: ' . BASE_URL . 'pages/admin/livres.php');
        exit;
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM livres WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editingBook = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$books = $pdo->query("SELECT * FROM livres ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

renderAdminPageStart('Gestion des livres', 'livres', $user);
?>

<section class="panel" style="margin-bottom: 24px;">
  <h2><?= $editingBook ? 'Modifier un livre' : 'Ajouter un livre' ?></h2>
  <form method="POST">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) ($editingBook['id'] ?? 0) ?>">
    <div class="form-grid">
      <div>
        <label>Titre</label>
        <input type="text" name="titre" required value="<?= htmlspecialchars($editingBook['titre'] ?? '') ?>">
      </div>
      <div>
        <label>Auteur</label>
        <input type="text" name="auteur" required value="<?= htmlspecialchars($editingBook['auteur'] ?? '') ?>">
      </div>
      <div>
        <label>ISBN</label>
        <input type="text" name="isbn" value="<?= htmlspecialchars($editingBook['isbn'] ?? '') ?>">
      </div>
      <div>
        <label>Editeur</label>
        <input type="text" name="editeur" value="<?= htmlspecialchars($editingBook['editeur'] ?? '') ?>">
      </div>
      <div>
        <label>Annee de publication</label>
        <input type="number" name="annee_publication" value="<?= htmlspecialchars((string) ($editingBook['annee_publication'] ?? '')) ?>">
      </div>
      <div>
        <label>Categorie</label>
        <input type="text" name="categorie" value="<?= htmlspecialchars($editingBook['categorie'] ?? 'general') ?>">
      </div>
      <div class="full">
        <label>Description</label>
        <textarea name="description"><?= htmlspecialchars($editingBook['description'] ?? '') ?></textarea>
      </div>
      <div class="full">
        <label>URL de l'image de couverture</label>
        <input type="url" name="couverture" placeholder="https://..." value="<?= htmlspecialchars($editingBook['couverture'] ?? '') ?>">
      </div>
      <div>
        <label><input type="checkbox" name="disponible" <?= !isset($editingBook['disponible']) || (int) $editingBook['disponible'] === 1 ? 'checked' : '' ?>> Livre disponible</label>
      </div>
    </div>
    <div class="actions" style="margin-top: 16px;">
      <button type="submit"><?= $editingBook ? 'Enregistrer les modifications' : 'Ajouter le livre' ?></button>
      <?php if ($editingBook): ?>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>pages/admin/livres.php">Annuler</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <h2>Liste des livres</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Titre</th><th>Auteur</th><th>Categorie</th><th>Disponible</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($books as $book): ?>
        <tr>
          <td><?= (int) $book['id'] ?></td>
          <td><?= htmlspecialchars($book['titre']) ?></td>
          <td><?= htmlspecialchars($book['auteur']) ?></td>
          <td><?= htmlspecialchars($book['categorie'] ?: 'general') ?></td>
          <td>
            <span class="status <?= (int) $book['disponible'] === 1 ? 'success' : 'danger' ?>">
              <?= (int) $book['disponible'] === 1 ? 'Oui' : 'Non' ?>
            </span>
          </td>
          <td>
            <div class="actions">
              <a class="btn btn-secondary" href="<?= BASE_URL ?>pages/admin/livres.php?edit=<?= (int) $book['id'] ?>">Modifier</a>
              <form method="POST" class="inline" onsubmit="return confirm('Supprimer ce livre ?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                <button type="submit" class="btn-danger">Supprimer</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php renderAdminPageEnd(); ?>
