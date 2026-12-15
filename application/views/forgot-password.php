<!DOCTYPE html>
<html lang="en"<?= (trim(strtoupper($this->session->userdata('language'))) == 'ARABIC' || trim(strtoupper($this->session->userdata('language'))) == 'URDU') ? ' dir="rtl"' : ''; ?>>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?php print $SITE_TITLE; ?> | Forgot Password</title>
  <link rel='shortcut icon' href='<?php echo $theme_link; ?>images/bsh-favicon.ico?v=3' />
  <?php include __DIR__ . '/comman/preloader.php'; ?>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="<?php echo $theme_link; ?>css/bsh-auth.css?v=3">
</head>
<body>
  <div id="bsh-forgot-root"></div>

  <noscript>
    <div class="bsh-cine-viewport">
      <div class="bsh-bg-stage"><div class="bsh-bg-fallback"></div></div>
      <main class="bsh-cine-panel">
        <section class="bsh-login-card">
          <div class="bsh-card-accent-bar"></div>
          <header class="bsh-card-header">
            <h2 class="bsh-card-heading">Forgot password?</h2>
            <p class="bsh-card-subheading">Enter your email and we&apos;ll send you a link to reset your password.</p>
          </header>
          <form action="<?php echo $base_url; ?>login/send_otp" method="post" id="password-form">
            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
            <div class="bsh-card-field">
              <label for="email" class="bsh-card-label">Email</label>
              <div class="bsh-card-input-shell">
                <input type="email" id="email" name="email" class="bsh-card-input" placeholder="Email" required>
              </div>
            </div>
            <div class="bsh-card-submit-wrap">
              <button type="submit" class="bsh-card-submit-btn">Send reset link</button>
            </div>
            <div class="bsh-card-back-row">
              <a href="<?=base_url('login')?>" class="bsh-card-link">&larr; Back to Sign In</a>
            </div>
          </form>
        </section>
      </main>
    </div>
  </noscript>

  <script src="<?php echo $theme_link; ?>js/bsh-login-page.bundle.js?v=4"></script>
  <script>
    if (typeof window.mountBshForgotPasswordPage === 'function') {
      window.mountBshForgotPasswordPage(
        document.getElementById('bsh-forgot-root'),
        {
          sendOtpUrl: <?= json_encode($base_url . 'login/send_otp', JSON_UNESCAPED_SLASHES); ?>,
          csrfName: <?= json_encode($this->security->get_csrf_token_name()); ?>,
          csrfHash: <?= json_encode($this->security->get_csrf_hash()); ?>,
          logoUrl: <?= json_encode(base_url(get_site_logo()), JSON_UNESCAPED_SLASHES); ?>,
          signInUrl: <?= json_encode(base_url('login'), JSON_UNESCAPED_SLASHES); ?>,
          version: <?= json_encode((string) app_version()); ?>,
          failedMsg: <?= json_encode((string) $this->session->flashdata('failed')); ?>,
          successMsg: <?= json_encode((string) $this->session->flashdata('success')); ?>
        }
      );
    }
  </script>
</body>
</html>
