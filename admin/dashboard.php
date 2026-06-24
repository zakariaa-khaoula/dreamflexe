<?php
require_once '../includes/config.php';
if (!isAdmin()) redirect(SITE_URL . '/admin/login.php');

$db = getDB();

// Statistiques
$stats = [
    'reservations' => $db->query("SELECT COUNT(*) FROM reservations")->fetchColumn(),
    'en_attente'   => $db->query("SELECT COUNT(*) FROM reservations WHERE status='en_attente'")->fetchColumn(),
    'users'        => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'products'     => $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
    'contacts'     => $db->query("SELECT COUNT(*) FROM contacts WHERE is_read=0")->fetchColumn(),
    'revenue'      => $db->query("SELECT SUM(total_price) FROM reservations WHERE status IN ('confirmee','livree')")->fetchColumn(),
];

// Dernières réservations
$latest = $db->query("SELECT r.*, p.name AS pname FROM reservations r LEFT JOIN products p ON r.product_id=p.id ORDER BY r.created_at DESC LIMIT 8")->fetchAll();

// Derniers messages contact non lus
$messages = $db->query("SELECT * FROM contacts WHERE is_read=0 ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin | Dream Flexe</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="admin-sidebar" id="adminSidebar">
  <div class="admin-sidebar-brand">
    <div class="d-flex align-items-center gap-2">
      <div class="logo-icon" style="width:36px;height:36px;font-size:1rem;">DF</div>
      <div>
        <div style="font-family:var(--font-display);color:var(--blanc);font-size:1rem;font-weight:700;">Dream Flexe</div>
        <div style="font-size:0.6rem;color:var(--or);letter-spacing:0.15em;text-transform:uppercase;">Administration</div>
      </div>
    </div>
  </div>

  <nav class="admin-nav">
    <a href="dashboard.php" class="admin-nav-item active">
      <i class="bi bi-grid-1x2"></i> Tableau de bord
    </a>
    <a href="reservations.php" class="admin-nav-item">
      <i class="bi bi-calendar-check"></i> Réservations
      <?php if ($stats['en_attente'] > 0): ?>
      <span style="margin-left:auto;background:var(--or);color:var(--noir);font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:10px;"><?= $stats['en_attente'] ?></span>
      <?php endif; ?>
    </a>
    <a href="products.php" class="admin-nav-item">
      <i class="bi bi-box-seam"></i> Produits
    </a>
    <a href="categories.php" class="admin-nav-item">
      <i class="bi bi-tags"></i> Catégories
    </a>
    <a href="users.php" class="admin-nav-item">
      <i class="bi bi-people"></i> Utilisateurs
    </a>
    <a href="contacts.php" class="admin-nav-item">
      <i class="bi bi-envelope"></i> Messages
      <?php if ($stats['contacts'] > 0): ?>
      <span style="margin-left:auto;background:var(--danger);color:#fff;font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:10px;"><?= $stats['contacts'] ?></span>
      <?php endif; ?>
    </a>

    <div style="height:1px;background:rgba(201,168,76,0.1);margin:0.75rem 1.5rem;"></div>

    <a href="<?= SITE_URL ?>/index.php" target="_blank" class="admin-nav-item">
      <i class="bi bi-box-arrow-up-right"></i> Voir le site
    </a>
    <a href="logout.php" class="admin-nav-item" style="color:var(--danger)!important;">
      <i class="bi bi-box-arrow-right"></i> Déconnexion
    </a>
  </nav>

  <div style="padding:1.25rem;border-top:1px solid rgba(201,168,76,0.1);">
    <div style="font-size:0.72rem;color:var(--texte-muted);">Connecté en tant que</div>
    <div style="font-size:0.85rem;color:var(--or);font-weight:600;margin-top:0.2rem;">
      <i class="bi bi-shield-check me-1"></i><?= sanitize($_SESSION['admin_name']) ?>
    </div>
  </div>
</aside>

<!-- ══ CONTENU PRINCIPAL ══ -->
<main class="admin-main">

  <!-- Topbar -->
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
      <button onclick="toggleSidebar()" style="background:none;border:none;color:var(--or);font-size:1.2rem;cursor:pointer;display:none;" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <div>
        <h5 style="color:var(--blanc);margin:0;font-family:var(--font-display);">Tableau de bord</h5>
        <div style="font-size:0.75rem;color:var(--texte-muted);"><?= date('l d F Y') ?></div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span style="font-size:0.8rem;color:var(--texte-muted);">
        <i class="bi bi-circle-fill me-1" style="color:var(--success);font-size:0.5rem;"></i>Système actif
      </span>
    </div>
  </div>

  <div class="admin-content">

    <!-- Cartes stats -->
    <div class="row g-3 mb-4">
      <?php
      $cards = [
        ['Réservations totales', $stats['reservations'], 'bi-calendar-check', 'or'],
        ['En attente', $stats['en_attente'], 'bi-clock-history', 'warning'],
        ['Utilisateurs', $stats['users'], 'bi-people', 'or'],
        ['Produits actifs', $stats['products'], 'bi-box-seam', 'or'],
        ['Messages non lus', $stats['contacts'], 'bi-envelope', 'danger'],
        ['Revenus confirmés', number_format((float)$stats['revenue'], 0, ',', ' ').' MAD', 'bi-cash-coin', 'success'],
      ];
      foreach ($cards as [$label, $value, $icon, $color]):
        $clr = $color === 'or' ? 'var(--or)' : ($color === 'warning' ? 'var(--warning)' : ($color === 'danger' ? 'var(--danger)' : 'var(--success)'));
      ?>
      <div class="col-lg-2 col-sm-4 col-6">
        <div class="stat-card">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.75rem;">
            <div style="width:38px;height:38px;background:rgba(201,168,76,0.1);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;color:<?= $clr ?>;"></div>
            <i class="bi <?= $icon ?>" style="font-size:1.1rem;color:<?= $clr ?>;opacity:0.6;"></i>
          </div>
          <div class="stat-card-number" style="color:<?= $clr ?>;font-size:1.6rem;"><?= $value ?></div>
          <div class="stat-card-label"><?= $label ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-4">

      <!-- Dernières réservations -->
      <div class="col-lg-8">
        <div class="stat-card" style="padding:0;overflow:hidden;">
          <div style="padding:1.25rem 1.5rem;border-bottom:1px solid rgba(201,168,76,0.1);display:flex;justify-content:space-between;align-items:center;">
            <h6 style="color:var(--blanc);margin:0;font-family:var(--font-display);">Dernières Réservations</h6>
            <a href="reservations.php" class="btn-or" style="padding:0.4rem 1rem;font-size:0.75rem;">Tout voir</a>
          </div>
          <div class="table-responsive">
            <table class="table-df">
              <thead>
                <tr>
                  <th>N° Réf.</th>
                  <th>Client</th>
                  <th>Produit</th>
                  <th>Statut</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($latest)): ?>
                <tr><td colspan="5" class="text-center py-3" style="color:var(--texte-muted);">Aucune réservation</td></tr>
                <?php endif; ?>
                <?php foreach ($latest as $r):
                  $status_map = [
                    'en_attente' => ['En attente','status-attente'],
                    'confirmee'  => ['Confirmée','status-confirmee'],
                    'en_cours'   => ['En cours','status-en_cours'],
                    'livree'     => ['Livrée','status-livree'],
                    'annulee'    => ['Annulée','status-annulee'],
                  ];
                  [$slabel, $scls] = $status_map[$r['status']] ?? ['—',''];
                ?>
                <tr>
                  <td><span style="color:var(--or);font-size:0.78rem;font-weight:600;"><?= sanitize($r['reservation_number']) ?></span></td>
                  <td>
                    <div style="font-size:0.85rem;color:var(--blanc-off);"><?= sanitize($r['full_name']) ?></div>
                    <div style="font-size:0.72rem;color:var(--texte-muted);"><?= sanitize($r['email']) ?></div>
                  </td>
                  <td style="font-size:0.82rem;"><?= $r['product_name'] ? sanitize($r['product_name']) : '<span style="color:var(--texte-muted)">Demande spéciale</span>' ?></td>
                  <td><span class="status-badge <?= $scls ?>"><?= $slabel ?></span></td>
                  <td style="font-size:0.78rem;color:var(--texte-muted);"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Messages non lus -->
      <div class="col-lg-4">
        <div class="stat-card" style="padding:0;overflow:hidden;height:100%;">
          <div style="padding:1.25rem 1.5rem;border-bottom:1px solid rgba(201,168,76,0.1);display:flex;justify-content:space-between;align-items:center;">
            <h6 style="color:var(--blanc);margin:0;font-family:var(--font-display);">Messages</h6>
            <a href="contacts.php" class="btn-outline-or" style="padding:0.35rem 0.8rem;font-size:0.72rem;">Voir tout</a>
          </div>
          <div style="padding:1rem;">
            <?php if (empty($messages)): ?>
            <div class="text-center py-3">
              <i class="bi bi-check-circle" style="font-size:2rem;color:var(--success);"></i>
              <p style="color:var(--texte-muted);font-size:0.82rem;margin-top:0.5rem;">Aucun message non lu</p>
            </div>
            <?php endif; ?>
            <?php foreach ($messages as $msg): ?>
            <div style="padding:0.85rem;background:var(--gris);border-radius:var(--radius-sm);margin-bottom:0.5rem;border-left:3px solid var(--or);">
              <div style="font-size:0.82rem;font-weight:600;color:var(--blanc);"><?= sanitize($msg['full_name']) ?></div>
              <div style="font-size:0.72rem;color:var(--texte-muted);margin-bottom:0.3rem;"><?= sanitize($msg['email']) ?></div>
              <div style="font-size:0.78rem;color:var(--blanc-off);"><?= sanitize(substr($msg['message'],0,60)) ?>…</div>
              <div style="font-size:0.68rem;color:var(--texte-muted);margin-top:0.3rem;"><?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
  document.getElementById('adminSidebar').classList.toggle('open');
}
window.addEventListener('resize', function() {
  document.getElementById('sidebarToggle').style.display = window.innerWidth < 992 ? 'block' : 'none';
});
window.dispatchEvent(new Event('resize'));
</script>
</body>
</html>
