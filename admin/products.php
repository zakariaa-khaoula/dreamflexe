<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/admin/login.php');

$db = getDB();
$errors = [];
$success_msg = '';

// Suppression
if (isset($_GET['delete']) && verifyCSRF($_GET['csrf'] ?? '')) {
    $db->prepare("UPDATE products SET is_active=0 WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('success', 'Produit supprimé.');
    redirect(SITE_URL . '/admin/products.php');
}

// Ajout / modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Erreur CSRF.';
    } else {
        $id          = (int)($_POST['id'] ?? 0);
        $cat_id      = (int)$_POST['category_id'];
        $name        = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);
        $stock       = (int)($_POST['stock'] ?? 0);
        $image       = sanitize($_POST['image'] ?? '');
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $slug        = strtolower(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $name)));

        if (empty($name)) $errors[] = 'Le nom est requis.';
        if ($price <= 0)  $errors[] = 'Le prix doit être positif.';

        if (empty($errors)) {
            if ($id) {
                $db->prepare("UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,stock=?,image=?,is_featured=? WHERE id=?")
                   ->execute([$cat_id,$name,$slug,$description,$price,$stock,$image,$is_featured,$id]);
                setFlash('success', 'Produit mis à jour.');
            } else {
                $db->prepare("INSERT INTO products (category_id,name,slug,description,price,stock,image,is_featured) VALUES (?,?,?,?,?,?,?,?)")
                   ->execute([$cat_id,$name,$slug,$description,$price,$stock,$image,$is_featured]);
                setFlash('success', 'Produit ajouté.');
            }
            redirect(SITE_URL . '/admin/products.php');
        }
    }
}

$products    = $db->query("SELECT p.*,c.name AS cat_name FROM products p JOIN categories c ON p.category_id=c.id ORDER BY c.sort_order,p.name")->fetchAll();
$categories  = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();
$edit_product = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_product = $stmt->fetch();
}
?>
<?php include 'partials/admin_header.php'; ?>

<div class="admin-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 style="font-family:var(--font-display);color:var(--blanc);">Gestion des Produits</h4>
    <button onclick="document.getElementById('productForm').style.display='block'" class="btn-or">
      <i class="bi bi-plus-lg"></i> Nouveau produit
    </button>
  </div>

  <?php $flash = getFlash(); if ($flash): ?>
  <div class="alert-df alert-<?= $flash['type'] ?> mb-3"><?= sanitize($flash['message']) ?></div>
  <?php endif; ?>

  <!-- Formulaire Ajout / Edit -->
  <div id="productForm" style="display:<?= $edit_product || !empty($errors) ? 'block':'none' ?>;" class="stat-card mb-4">
    <h5 style="font-family:var(--font-display);color:var(--blanc);margin-bottom:1.5rem;">
      <?= $edit_product ? 'Modifier le produit' : 'Ajouter un produit' ?>
    </h5>

    <?php if (!empty($errors)): ?>
    <div class="alert-df alert-danger mb-3">
      <?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="products.php">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
      <input type="hidden" name="id" value="<?= $edit_product['id'] ?? '' ?>">
      <div class="row g-3">
        <div class="col-sm-8">
          <label class="form-label-df">Nom du produit *</label>
          <input type="text" name="name" class="form-control-df w-100"
                 value="<?= sanitize($edit_product['name'] ?? $_POST['name'] ?? '') ?>" required>
        </div>
        <div class="col-sm-4">
          <label class="form-label-df">Catégorie *</label>
          <select name="category_id" class="form-control-df">
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($edit_product['category_id'] ?? 0)==$cat['id'] ? 'selected':'' ?>>
              <?= sanitize($cat['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-4">
          <label class="form-label-df">Prix (MAD) *</label>
          <input type="number" name="price" step="0.01" class="form-control-df w-100"
                 value="<?= $edit_product['price'] ?? $_POST['price'] ?? '' ?>" required>
        </div>
        <div class="col-sm-4">
          <label class="form-label-df">Stock</label>
          <input type="number" name="stock" class="form-control-df w-100"
                 value="<?= $edit_product['stock'] ?? $_POST['stock'] ?? 0 ?>">
        </div>
        <div class="col-sm-4">
          <label class="form-label-df">En vedette</label>
          <div style="display:flex;align-items:center;height:46px;">
            <input type="checkbox" name="is_featured" id="is_featured"
                   <?= ($edit_product['is_featured'] ?? 0) ? 'checked':'' ?>
                   style="width:18px;height:18px;accent-color:var(--or);">
            <label for="is_featured" style="margin-left:0.5rem;font-size:0.85rem;color:var(--blanc-off);">Afficher en vedette</label>
          </div>
        </div>
        <div class="col-12">
          <label class="form-label-df">URL Image</label>
          <input type="text" name="image" class="form-control-df w-100"
                 value="<?= sanitize($edit_product['image'] ?? $_POST['image'] ?? '') ?>"
                 placeholder="https://... ou images/nom-fichier.jpg">
        </div>
        <div class="col-12">
          <label class="form-label-df">Description</label>
          <textarea name="description" class="form-control-df" rows="3"><?= sanitize($edit_product['description'] ?? $_POST['description'] ?? '') ?></textarea>
        </div>
        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn-or"><i class="bi bi-check-lg"></i> Enregistrer</button>
          <button type="button" onclick="document.getElementById('productForm').style.display='none'" class="btn-outline-or">Annuler</button>
        </div>
      </div>
    </form>
  </div>

  <!-- Tableau produits -->
  <div class="stat-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
      <table class="table-df">
        <thead>
          <tr><th>Image</th><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Vedette</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($products)): ?>
          <tr><td colspan="7" class="text-center" style="padding:2rem;color:var(--texte-muted);">Aucun produit.</td></tr>
          <?php endif; ?>
          <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <?php if ($p['image']): ?>
              <img src="<?= sanitize($p['image']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid rgba(201,168,76,0.2);">
              <?php else: ?>
              <div style="width:48px;height:48px;background:var(--gris);border-radius:6px;display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-image" style="color:var(--texte-muted);"></i>
              </div>
              <?php endif; ?>
            </td>
            <td>
              <div style="font-weight:600;color:var(--blanc);font-size:0.85rem;"><?= sanitize($p['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--texte-muted);"><?= sanitize(substr($p['description'],0,50)) ?>…</div>
            </td>
            <td><span class="badge-or" style="font-size:0.65rem;"><?= sanitize($p['cat_name']) ?></span></td>
            <td style="color:var(--or);font-weight:600;"><?= number_format($p['price'],2,',',' ') ?> MAD</td>
            <td><?= $p['stock'] ?></td>
            <td>
              <?php if ($p['is_featured']): ?>
              <span style="color:var(--or);"><i class="bi bi-star-fill"></i></span>
              <?php else: ?>
              <span style="color:var(--texte-muted);"><i class="bi bi-star"></i></span>
              <?php endif; ?>
            </td>
            <td>
              <a href="products.php?edit=<?= $p['id'] ?>" class="btn-outline-or" style="padding:0.3rem 0.7rem;font-size:0.72rem;margin-right:0.3rem;">
                <i class="bi bi-pencil"></i>
              </a>
              <a href="products.php?delete=<?= $p['id'] ?>&csrf=<?= generateCSRF() ?>"
                 onclick="return confirm('Confirmer la suppression ?')"
                 class="btn-or" style="padding:0.3rem 0.7rem;font-size:0.72rem;background:var(--danger);">
                <i class="bi bi-trash"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include 'partials/admin_footer.php'; ?>
