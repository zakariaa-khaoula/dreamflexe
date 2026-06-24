<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/admin/login.php');

$db = getDB();

// Mise à jour du statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (verifyCSRF($_POST['csrf_token'] ?? '')) {
        $id     = (int)$_POST['reservation_id'];
        $status = sanitize($_POST['status']);
        $valid  = ['en_attente','confirmee','en_cours','livree','annulee'];
        if (in_array($status, $valid)) {
            $stmt = $db->prepare("UPDATE reservations SET status=?, admin_notes=? WHERE id=?");
            $stmt->execute([$status, sanitize($_POST['admin_notes'] ?? ''), $id]);
            setFlash('success', 'Statut mis à jour avec succès.');
        }
    }
    redirect(SITE_URL . '/admin/reservations.php');
}

// Filtre statut
$filter = sanitize($_GET['status'] ?? '');
$where  = $filter ? "WHERE r.status='$filter'" : '';
$reservations = $db->query("
    SELECT r.*, p.name AS pname FROM reservations r
    LEFT JOIN products p ON r.product_id=p.id
    $where ORDER BY r.created_at DESC
")->fetchAll();

$status_map = [
    'en_attente' => ['En attente','status-attente'],
    'confirmee'  => ['Confirmée','status-confirmee'],
    'en_cours'   => ['En cours','status-en_cours'],
    'livree'     => ['Livrée','status-livree'],
    'annulee'    => ['Annulée','status-annulee'],
];
?>
<?php include 'partials/admin_header.php'; ?>

<div class="admin-content">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 style="font-family:var(--font-display);color:var(--blanc);">Gestion des Réservations</h4>
      <p style="color:var(--texte-muted);font-size:0.85rem;margin:0;"><?= count($reservations) ?> réservation(s)</p>
    </div>
  </div>

  <!-- Filtres -->
  <div class="d-flex gap-2 mb-4 flex-wrap">
    <a href="reservations.php" class="<?= !$filter ? 'btn-or' : 'btn-outline-or' ?>" style="padding:0.45rem 1rem;font-size:0.78rem;">Toutes</a>
    <?php foreach ($status_map as $key => [$label, $cls]): ?>
    <a href="?status=<?= $key ?>" class="<?= $filter===$key ? 'btn-or' : 'btn-outline-or' ?>" style="padding:0.45rem 1rem;font-size:0.78rem;"><?= $label ?></a>
    <?php endforeach; ?>
  </div>

  <?php $flash = getFlash(); if ($flash): ?>
  <div class="alert-df alert-<?= $flash['type'] ?> mb-3"><?= sanitize($flash['message']) ?></div>
  <?php endif; ?>

  <!-- Tableau -->
  <div class="stat-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
      <table class="table-df">
        <thead>
          <tr>
            <th>N° Réservation</th>
            <th>Client</th>
            <th>Contact</th>
            <th>Produit</th>
            <th>Qté</th>
            <th>Montant</th>
            <th>Statut</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reservations)): ?>
          <tr><td colspan="9" class="text-center" style="padding:2rem;color:var(--texte-muted);">Aucune réservation trouvée.</td></tr>
          <?php endif; ?>
          <?php foreach ($reservations as $r):
            [$slabel, $scls] = $status_map[$r['status']] ?? ['—',''];
          ?>
          <tr>
            <td><span style="color:var(--or);font-weight:700;font-size:0.78rem;"><?= sanitize($r['reservation_number']) ?></span></td>
            <td>
              <div style="font-size:0.85rem;color:var(--blanc-off);font-weight:500;"><?= sanitize($r['full_name']) ?></div>
            </td>
            <td>
              <div style="font-size:0.75rem;color:var(--texte-muted);"><?= sanitize($r['email']) ?></div>
              <div style="font-size:0.75rem;color:var(--texte-muted);"><?= sanitize($r['phone']) ?></div>
            </td>
            <td style="font-size:0.82rem;">
              <?= $r['product_name'] ? sanitize($r['product_name']) : '<span style="color:var(--texte-muted)">Demande spéciale</span>' ?>
              <?php if ($r['custom_message']): ?>
              <div style="font-size:0.72rem;color:var(--texte-muted);margin-top:2px;">📝 Note client</div>
              <?php endif; ?>
            </td>
            <td style="text-align:center;"><?= $r['quantity'] ?></td>
            <td style="color:var(--or);font-weight:600;font-size:0.85rem;"><?= $r['total_price'] ? number_format($r['total_price'],2,',',' ').' MAD' : '—' ?></td>
            <td><span class="status-badge <?= $scls ?>"><?= $slabel ?></span></td>
            <td style="font-size:0.75rem;color:var(--texte-muted);"><?= date('d/m/Y<br\>H:i', strtotime($r['created_at'])) ?></td>
            <td>
              <button onclick="openModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)"
                      class="btn-or" style="padding:0.35rem 0.8rem;font-size:0.72rem;">
                <i class="bi bi-pencil"></i> Gérer
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal édition statut -->
<div id="statusModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.7);align-items:center;justify-content:center;">
  <div style="background:var(--anthracite);border:1px solid rgba(201,168,76,0.2);border-radius:var(--radius-lg);padding:2rem;max-width:520px;width:90%;max-height:85vh;overflow-y:auto;position:relative;">
    <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--or-sombre),var(--or));border-radius:var(--radius-lg) var(--radius-lg) 0 0;"></div>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 style="font-family:var(--font-display);color:var(--blanc);margin:0;">Gérer la Réservation</h5>
      <button onclick="closeModal()" style="background:none;border:none;color:var(--texte-muted);font-size:1.3rem;cursor:pointer;">&times;</button>
    </div>

    <!-- Infos client (lecture seule) -->
    <div id="modalInfo" style="background:var(--gris);border-radius:var(--radius-sm);padding:1rem;margin-bottom:1.25rem;font-size:0.82rem;"></div>

    <form method="POST" action="reservations.php">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
      <input type="hidden" name="update_status" value="1">
      <input type="hidden" name="reservation_id" id="modalResId">

      <div class="mb-3">
        <label class="form-label-df">Changer le statut</label>
        <select name="status" id="modalStatus" class="form-control-df">
          <?php foreach ($status_map as $key => [$label, $cls]): ?>
          <option value="<?= $key ?>"><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label-df">Notes admin (internes)</label>
        <textarea name="admin_notes" id="modalNotes" class="form-control-df" rows="3"
                  placeholder="Notes internes visibles uniquement par l'admin…"></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn-or flex-fill" style="justify-content:center;">
          <i class="bi bi-check-lg"></i> Enregistrer
        </button>
        <button type="button" onclick="closeModal()" class="btn-outline-or flex-fill" style="justify-content:center;">
          Annuler
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(r) {
  document.getElementById('modalResId').value    = r.id;
  document.getElementById('modalStatus').value   = r.status;
  document.getElementById('modalNotes').value    = r.admin_notes || '';
  document.getElementById('modalInfo').innerHTML =
    `<div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
      <div><span style="color:var(--or);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;">Réf.</span><div style="color:var(--blanc);font-weight:700;">${r.reservation_number}</div></div>
      <div><span style="color:var(--or);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;">Client</span><div style="color:var(--blanc-off);">${r.full_name}</div></div>
      <div><span style="color:var(--or);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;">Email</span><div style="color:var(--blanc-off);">${r.email}</div></div>
      <div><span style="color:var(--or);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;">Tél.</span><div style="color:var(--blanc-off);">${r.phone}</div></div>
      ${r.product_name ? `<div style="grid-column:span 2"><span style="color:var(--or);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;">Produit</span><div style="color:var(--blanc-off);">${r.product_name} × ${r.quantity}</div></div>` : ''}
      ${r.custom_message ? `<div style="grid-column:span 2"><span style="color:var(--or);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;">Message client</span><div style="color:var(--blanc-off);font-size:0.82rem;margin-top:0.25rem;">${r.custom_message}</div></div>` : ''}
    </div>`;
  const m = document.getElementById('statusModal');
  m.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closeModal() {
  document.getElementById('statusModal').style.display = 'none';
  document.body.style.overflow = '';
}
document.getElementById('statusModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>

<?php include 'partials/admin_footer.php'; ?>
