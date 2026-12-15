<!DOCTYPE html>
<html lang="en"<?= (trim(strtoupper($this->session->userdata('language'))) == 'ARABIC' || trim(strtoupper($this->session->userdata('language'))) == 'URDU') ? ' dir="rtl"' : ''; ?>>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?php print $SITE_TITLE; ?> | Log in</title>
  <link rel='shortcut icon' href='<?php echo $theme_link; ?>images/bsh-favicon.ico?v=3' />
  <?php include __DIR__ . '/comman/preloader.php'; ?>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="<?php echo $theme_link; ?>css/bsh-auth.css?v=3">
</head>
<body>
  <div id="bsh-login-root"></div>

  <noscript>
    <div class="bsh-cine-viewport">
      <div class="bsh-bg-stage"><div class="bsh-bg-fallback"></div></div>
      <main class="bsh-cine-panel">
        <section class="bsh-login-card">
          <div class="bsh-card-accent-bar"></div>
          <header class="bsh-card-header">
            <h2 class="bsh-card-heading">Welcome back</h2>
            <p class="bsh-card-subheading"><?= htmlspecialchars($this->lang->line('sign_in_message') ?: 'Sign in to start your session', ENT_QUOTES, 'UTF-8'); ?></p>
          </header>
          <form id="login-form" action="<?php echo $base_url; ?>login/verify" method="post">
            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
            <div class="bsh-card-field">
              <label for="email" class="bsh-card-label">Email or Username</label>
              <div class="bsh-card-input-shell">
                <input type="text" id="email" name="email" class="bsh-card-input" placeholder="Email/Username" required>
              </div>
            </div>
            <div class="bsh-card-field bsh-card-field-pass">
              <label for="pass" class="bsh-card-label">Password</label>
              <div class="bsh-card-input-shell">
                <input type="password" id="pass" name="pass" class="bsh-card-input" placeholder="Password" required>
              </div>
            </div>
            <div class="bsh-card-submit-wrap">
              <button type="submit" class="bsh-card-submit-btn"><?= htmlspecialchars($this->lang->line('sign_in') ?: 'Sign In', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
          </form>
        </section>
      </main>
    </div>
  </noscript>

  <script src="<?php echo $theme_link; ?>js/bsh-login-page.bundle.js?v=4"></script>
  <script>
    if (typeof window.mountBshLoginPage === 'function') {
      window.mountBshLoginPage(
        document.getElementById('bsh-login-root'),
        {
          verifyUrl: <?= json_encode($base_url . 'login/verify', JSON_UNESCAPED_SLASHES); ?>,
          csrfName: <?= json_encode($this->security->get_csrf_token_name()); ?>,
          csrfHash: <?= json_encode($this->security->get_csrf_hash()); ?>,
          logoUrl: <?= json_encode(base_url(get_site_logo()), JSON_UNESCAPED_SLASHES); ?>,
          forgotUrl: <?= json_encode(base_url('login/forgot_password'), JSON_UNESCAPED_SLASHES); ?>,
          registerUrl: <?= json_encode(base_url('register'), JSON_UNESCAPED_SLASHES); ?>,
          showRegister: <?= store_module() ? 'true' : 'false'; ?>,
          version: <?= json_encode((string) app_version()); ?>,
          failedMsg: <?= json_encode((string) $this->session->flashdata('failed')); ?>,
          successMsg: <?= json_encode((string) $this->session->flashdata('success')); ?>,
          signInLabel: <?= json_encode((string) ($this->lang->line('sign_in') ?: 'Sign In')); ?>,
          forgotLabel: <?= json_encode((string) ($this->lang->line('forgot_password') ?: 'Forgot Password?')); ?>,
          registerLabel: <?= json_encode((string) ($this->lang->line('register') ?: 'Register')); ?>,
          welcomeSubtitle: <?= json_encode((string) ($this->lang->line('sign_in_message') ?: 'Sign in to start your session')); ?>
        }
      );
    }
  </script>
</body>
</html>
