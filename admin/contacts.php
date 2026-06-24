<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/admin/login.php');

$db = getDB();

// Marquer comme lu
if (isset($_GET['read'])) {
    $db->prepare("UPDATE contacts SET is_read=1 WHERE id=?")->execute([(int)$_GET['read']]);
    redirect(SITE_URL . '/admin/contacts.php');
}

$contacts = $db->query("SELECT * FROM contacts ORDER BY is_read ASC, created_at DESC")->fetchAll();
?>
<?php include 'partials/admin_header.php'; ?>

<div class="admin-content">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 style="font-family:var(--font-display);color:var(--blanc);">Messages de Contact</h4>
    <span class="badge-or"><?= count(array_filter($contacts, fn($c) => !$c['is_read'])) ?> non lu(s)</span>
  </div>

  <div class="row g-4">
    <?php if (empty($contacts)): ?>
    <div class="col-12 text-center py-5">
      <i class="bi bi-inbox" style="font-size:3rem;color:var(--gris-mid);"></i>
      <p style="color:var(--texte-muted);margin-top:1rem;">Aucun message reçu.</p>
    </div>
    <?php endif; ?>

    <?php foreach ($contacts as $msg): ?>
    <div class="col-lg-6">
      <div class="stat-card" style="border-left:3px solid <?= $msg['is_read'] ? 'rgba(201,168,76,0.2)' : 'var(--or)' ?>;">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <div style="font-weight:600;color:var(--blanc);font-size:0.9rem;"><?= sanitize($msg['full_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--texte-muted);"><?= sanitize($msg['email']) ?><?= $msg['phone'] ? ' · '.$msg['phone'] : '' ?></div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <?php if (!$msg['is_read']): ?>
            <span class="status-badge status-attente">Nouveau</span>
            <?php else: ?>
            <span class="status-badge status-livree">Lu</span>
            <?php endif; ?>
            <div style="font-size:0.72rem;color:var(--texte-muted);"><?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?></div>
          </div>
        </div>
        <?php if ($msg['subject']): ?>
        <div style="font-size:0.78rem;font-weight:600;color:var(--or);margin-bottom:0.5rem;"><?= sanitize($msg['subject']) ?></div>
        <?php endif; ?>
        <p style="font-size:0.85rem;color:var(--blanc-off);line-height:1.6;margin-bottom:1rem;"><?= nl2br(sanitize($msg['message'])) ?></p>
        <div class="d-flex gap-2">
          <a href="mailto:<?= sanitize($msg['email']) ?>?subject=Re: <?= urlencode($msg['subject'] ?: 'Votre message') ?>"
             class="btn-or" style="padding:0.4rem 0.9rem;font-size:0.75rem;">
            <i class="bi bi-reply"></i> Répondre
          </a>
          <?php if (!$msg['is_read']): ?>
          <a href="?read=<?= $msg['id'] ?>" class="btn-outline-or" style="padding:0.4rem 0.9rem;font-size:0.75rem;">
            <i class="bi bi-check"></i> Marquer lu
          </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include 'partials/admin_footer.php'; ?>
