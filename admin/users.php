<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/admin/login.php');

$db    = getDB();
$users = $db->query("SELECT u.*, (SELECT COUNT(*) FROM reservations WHERE user_id=u.id) AS res_count FROM users u ORDER BY created_at DESC")->fetchAll();
?>
<?php include 'partials/admin_header.php'; ?>

<div class="admin-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 style="font-family:var(--font-display);color:var(--blanc);">Gestion des Utilisateurs</h4>
    <span class="badge-or"><?= count($users) ?> utilisateur(s)</span>
  </div>

  <div class="stat-card" style="padding:0;overflow:hidden;">
    <div class="table-responsive">
      <table class="table-df">
        <thead>
          <tr><th>#</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Commandes</th><th>Inscription</th><th>Statut</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php if (empty($users)): ?>
          <tr><td colspan="8" class="text-center" style="padding:2rem;color:var(--texte-muted);">Aucun utilisateur inscrit.</td></tr>
          <?php endif; ?>
          <?php foreach ($users as $u): ?>
          <tr>
            <td style="color:var(--texte-muted);font-size:0.78rem;">#<?= $u['id'] ?></td>
            <td style="font-weight:600;color:var(--blanc-off);"><?= sanitize($u['full_name']) ?></td>
            <td style="font-size:0.82rem;color:var(--texte-muted);"><?= sanitize($u['email']) ?></td>
            <td style="font-size:0.82rem;"><?= sanitize($u['phone'] ?: '—') ?></td>
            <td><span class="badge-or"><?= $u['res_count'] ?></span></td>
            <td style="font-size:0.75rem;color:var(--texte-muted);"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['is_active']): ?>
              <span class="status-badge status-confirmee">Actif</span>
              <?php else: ?>
              <span class="status-badge status-annulee">Inactif</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="reservations.php" class="btn-outline-or" style="padding:0.3rem 0.7rem;font-size:0.72rem;">
                <i class="bi bi-eye"></i> Commandes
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
