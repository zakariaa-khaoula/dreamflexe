<?php
require_once '../includes/config.php';
$page_title = 'Administration';

// Déjà connecté admin
if (isAdmin()) redirect(SITE_URL . '/admin/dashboard.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Erreur de sécurité.';
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $errors[] = 'Tous les champs sont requis.';
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM admin WHERE username=? LIMIT 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            // Mot de passe par défaut: Admin@DreamFlex2024
            // Hash mis à jour via: password_hash('Admin@DreamFlex2024', PASSWORD_BCRYPT, ['cost'=>12])
            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['is_admin']   = true;

                $db->prepare("UPDATE admin SET last_login=NOW() WHERE id=?")->execute([$admin['id']]);

                redirect(SITE_URL . '/admin/dashboard.php');
            } else {
                // Délai anti-brute-force
                sleep(1);
                $errors[] = 'Identifiants incorrects.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administration | Dream Flexe</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--noir);padding:2rem;">

  <!-- Décoration -->
  <div style="position:fixed;inset:0;background:radial-gradient(ellipse at center, rgba(30,20,60,0.6) 0%, transparent 70%);pointer-events:none;"></div>

  <div style="position:relative;z-index:1;width:100%;max-width:400px;">
    <div class="auth-card">

      <!-- Icône admin -->
      <div class="text-center mb-4">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,var(--or-sombre),var(--or));border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.8rem;color:var(--noir);">
          <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h2 class="auth-title">Administration</h2>
        <p class="auth-subtitle">Accès réservé à l'administrateur</p>
      </div>

      <?php if (!empty($errors)): ?>
      <div class="alert-df alert-danger">
        <?php foreach ($errors as $e): ?>
        <div><i class="bi bi-exclamation-triangle me-1"></i><?= $e ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

        <div class="mb-3">
          <label class="form-label-df">Identifiant</label>
          <input type="text" name="username" class="form-control-df w-100"
                 value="<?= sanitize($_POST['username'] ?? '') ?>"
                 placeholder="Nom d'utilisateur admin" required autofocus>
        </div>

        <div class="mb-4">
          <label class="form-label-df">Mot de passe</label>
          <input type="password" name="password" class="form-control-df w-100"
                 placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn-or w-100" style="padding:0.9rem;justify-content:center;">
          <i class="bi bi-shield-check"></i> Accéder au panneau
        </button>
      </form>

      <div class="hr-or"></div>

      <p class="text-center">
        <a href="<?= SITE_URL ?>/index.php" style="font-size:0.8rem;color:var(--texte-muted);">
          <i class="bi bi-arrow-left me-1"></i>Retour au site
        </a>
      </p>

      <!-- Note sécurité -->
      <div style="background:rgba(231,76,60,0.08);border:1px solid rgba(231,76,60,0.2);border-radius:var(--radius-sm);padding:0.75rem;margin-top:1rem;font-size:0.75rem;color:var(--texte-muted);text-align:center;">
        <i class="bi bi-lock-fill me-1" style="color:var(--danger);"></i>
        Zone sécurisée. Accès non autorisé interdit.
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
