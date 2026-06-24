<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/admin/login.php');

$db = getDB();
$errors = [];

// Suppression
if (isset($_GET['delete']) && verifyCSRF($_GET['csrf'] ?? '')) {
    $db->prepare("UPDATE categories SET is_active=0 WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('success', 'Catégorie désactivée.');
    redirect(SITE_URL . '/admin/categories.php');
}

// Ajout / modif
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Erreur CSRF.';
    } else {
        $id          = (int)($_POST['id'] ?? 0);
        $name        = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $image       = sanitize($_POST['image'] ?? '');
        $sort_order  = (int)($_POST['sort_order'] ?? 0);
        $slug        = strtolower(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $name)));

        if (empty($name)) $errors[] = 'Le nom est requis.';

        if (empty($errors)) {
            if ($id) {
                $db->prepare("UPDATE categories SET name=?,slug=?,description=?,image=?,sort_order=? WHERE id=?")
                   ->execute([$name,$slug,$description,$image,$sort_order,$id]);
                setFlash('success', 'Catégorie mise à jour.');
            } else {
                $db->prepare("INSERT INTO categories (name,slug,description,image,sort_order) VALUES (?,?,?,?,?)")
                   ->execute([$name,$slug,$description,$image,$sort_order]);
                setFlash('success', 'Catégorie ajoutée.');
            }
            redirect(SITE_URL . '/admin/categories.php');
        }
    }
}

$categories  = $db->query("SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id=c.id AND is_active=1) AS prod_count FROM categories c ORDER BY sort_order")->fetchAll();
$edit_cat    = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_cat = $stmt->fetch();
}
?>
<?php include 'partials/admin_header.php'; ?>

<div class="admin-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 style="font-family:var(--font-display);color:var(--blanc);">Gestion des Catégories</h4>
    <button onclick="document.getElementById('catForm').style.display='block'" class="btn-or">
      <i class="bi bi-plus-lg"></i> Nouvelle catégorie
    </button>
  </div>

  <?php $flash = getFlash(); if ($flash): ?>
  <div class="alert-df alert-<?= $flash['type'] ?> mb-3"><?= sanitize($flash['message']) ?></div>
  <?php endif; ?>

  <!-- Formulaire -->
  <div id="catForm" style="display:<?= $edit_cat || !empty($errors) ? 'block':'none' ?>;" class="stat-card mb-4">
    <h5 style="font-family:var(--font-display);color:var(--blanc);margin-bottom:1.5rem;">
      <?= $edit_cat ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?>
    </h5>
    <?php if (!empty($errors)): ?>
    <div class="alert-df alert-danger mb-3"><?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="POST" action="categories.php">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
      <input type="hidden" name="id" value="<?= $edit_cat['id'] ?? '' ?>">
      <div class="row g-3">
        <div class="col-sm-6">
          <label class="form-label-df">Nom *</label>
          <input type="text" name="name" class="form-control-df w-100" value="<?= sanitize($edit_cat['name'] ?? '') ?>" required>
        </div>
        <div class="col-sm-3">
          <label class="form-label-df">Ordre d'affichage</label>
          <input type="number" name="sort_order" class="form-control-df w-100" value="<?= $edit_cat['sort_order'] ?? 0 ?>">
        </div>
        <div class="col-sm-3">
          <label class="form-label-df">Statut</label>
          <div style="padding:0.9rem;color:var(--texte-muted);font-size:0.85rem;">Active par défaut</div>
        </div>
        <div class="col-12">
          <label class="form-label-df">URL Image</label>
          <input type="text" name="image" class="form-control-df w-100" value="<?= sanitize($edit_cat['image'] ?? '') ?>" placeholder="https://... ou images/...">
        </div>
        <div class="col-12">
          <label class="form-label-df">Description</label>
          <textarea name="description" class="form-control-df" rows="2"><?= sanitize($edit_cat['description'] ?? '') ?></textarea>
        </div>
        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn-or"><i class="bi bi-check-lg"></i> Enregistrer</button>
          <button type="button" onclick="document.getElementById('catForm').style.display='none'" class="btn-outline-or">Annuler</button>
        </div>
      </div>
    </form>
  </div>

  <!-- Tableau -->
  <div class="stat-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
      <table class="table-df">
        <thead>
          <tr><th>Image</th><th>Nom</th><th>Slug</th><th>Produits</th><th>Statut</th><th>Ordre</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $cat): ?>
          <tr>
            <td>
              <?php if ($cat['image']): ?>
              <img src="<?= sanitize($cat['image']) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
              <?php else: ?>
              <div style="width:44px;height:44px;background:var(--gris);border-radius:6px;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image" style="color:var(--texte-muted);"></i></div>
              <?php endif; ?>
            </td>
            <td style="font-weight:600;color:var(--blanc);"><?= sanitize($cat['name']) ?></td>
            <td style="font-size:0.75rem;color:var(--texte-muted);"><?= sanitize($cat['slug']) ?></td>
            <td><span class="badge-or"><?= $cat['prod_count'] ?> produit(s)</span></td>
            <td>
              <?php if ($cat['is_active']): ?>
              <span class="status-badge status-confirmee">Active</span>
              <?php else: ?>
              <span class="status-badge status-annulee">Inactive</span>
              <?php endif; ?>
            </td>
            <td><?= $cat['sort_order'] ?></td>
            <td>
              <a href="categories.php?edit=<?= $cat['id'] ?>" class="btn-outline-or" style="padding:0.3rem 0.7rem;font-size:0.72rem;margin-right:0.3rem;"><i class="bi bi-pencil"></i></a>
              <a href="categories.php?delete=<?= $cat['id'] ?>&csrf=<?= generateCSRF() ?>"
                 onclick="return confirm('Désactiver cette catégorie ?')"
                 class="btn-or" style="padding:0.3rem 0.7rem;font-size:0.72rem;background:var(--danger);"><i class="bi bi-eye-slash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'partials/admin_footer.php'; ?>
