<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? sanitize($page_title).' | ' : '' ?>Admin Dream Flexe</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>

<!-- SIDEBAR -->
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

  <?php
  $db_local   = getDB();
  $pending    = $db_local->query("SELECT COUNT(*) FROM reservations WHERE status='en_attente'")->fetchColumn();
  $unread_msg = $db_local->query("SELECT COUNT(*) FROM contacts WHERE is_read=0")->fetchColumn();
  $current    = basename($_SERVER['PHP_SELF'], '.php');
  ?>

  <nav class="admin-nav">
    <a href="dashboard.php" class="admin-nav-item <?= $current==='dashboard'?'active':'' ?>">
      <i class="bi bi-grid-1x2"></i> Tableau de bord
    </a>
    <a href="reservations.php" class="admin-nav-item <?= $current==='reservations'?'active':'' ?>">
      <i class="bi bi-calendar-check"></i> Réservations
      <?php if ($pending > 0): ?><span style="margin-left:auto;background:var(--or);color:var(--noir);font-size:0.62rem;font-weight:700;padding:0.1rem 0.45rem;border-radius:10px;"><?= $pending ?></span><?php endif; ?>
    </a>
    <a href="products.php" class="admin-nav-item <?= $current==='products'?'active':'' ?>">
      <i class="bi bi-box-seam"></i> Produits
    </a>
    <a href="categories.php" class="admin-nav-item <?= $current==='categories'?'active':'' ?>">
      <i class="bi bi-tags"></i> Catégories
    </a>
    <a href="users.php" class="admin-nav-item <?= $current==='users'?'active':'' ?>">
      <i class="bi bi-people"></i> Utilisateurs
    </a>
    <a href="contacts.php" class="admin-nav-item <?= $current==='contacts'?'active':'' ?>">
      <i class="bi bi-envelope"></i> Messages
      <?php if ($unread_msg > 0): ?><span style="margin-left:auto;background:var(--danger);color:#fff;font-size:0.62rem;font-weight:700;padding:0.1rem 0.45rem;border-radius:10px;"><?= $unread_msg ?></span><?php endif; ?>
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
      <i class="bi bi-shield-check me-1"></i><?= sanitize($_SESSION['admin_name'] ?? 'Admin') ?>
    </div>
  </div>
</aside>

<!-- CONTENU -->
<main class="admin-main">
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
      <button onclick="document.getElementById('adminSidebar').classList.toggle('open')"
              style="background:none;border:none;color:var(--or);font-size:1.2rem;cursor:pointer;" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <h5 style="color:var(--blanc);margin:0;font-family:var(--font-display);"><?= $page_title ?? 'Administration' ?></h5>
    </div>
    <span style="font-size:0.78rem;color:var(--texte-muted);"><?= date('d/m/Y H:i') ?></span>
  </div>
