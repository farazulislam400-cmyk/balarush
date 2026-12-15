<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?php print $SITE_TITLE; ?> | Log in</title>
  <link rel='shortcut icon' href='<?php echo $theme_link; ?>images/bsh-favicon.ico?v=3' />
  <?php include __DIR__ . '/comman/preloader.php'; ?>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="<?php echo $theme_link; ?>bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="<?php echo $theme_link; ?>dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="<?php echo $theme_link; ?>plugins/iCheck/square/blue.css">
  <?php 
      $lang = trim(strtoupper($this->session->userdata('language')));
      if($lang==strtoupper('arabic') || $lang==strtoupper('urdu')) {?>
  <link rel="stylesheet" href="<?php echo $theme_link; ?>bootstrap/css/bootstrap.rtl.min.css">
  <link rel="stylesheet" href="<?php echo $theme_link; ?>dist/css/AdminLTE.rtl.min.css">
  <?php } ?>
  
  <style>
    * {
      padding: 0;
      margin: 0;
    }
    html, body {
      height: 100%;
    }
    body {
      display: flex;
      justify-content: center;
      align-items: center;
    }
    svg {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      box-sizing: border-box;
      display: block;
      background-color: #0e4166;
      background-image: linear-gradient(to bottom, rgba(14, 65, 102, 0.86), #0e4166);
    }
    .login-box {
      z-index: 1;
      position: relative;
    }

    /* ===== POPUP STYLES ===== */
    .popup-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.65);
      z-index: 9999;
      display: flex;
      justify-content: center;
      align-items: center;
      opacity: 0;
      visibility: hidden;
      transition: all 0.4s ease;
    }
    .popup-overlay.active {
      opacity: 1;
      visibility: visible;
    }
    .popup-card {
      background: #ffffff;
      border-radius: 16px;
      width: 90%;
      max-width: 420px;
      overflow: hidden;
      transform: scale(0.85) translateY(30px);
      transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
      box-shadow: 0 25px 60px rgba(0,0,0,0.4);
    }
    .popup-overlay.active .popup-card {
      transform: scale(1) translateY(0);
    }
    .popup-header {
      background: linear-gradient(135deg, #0e4166, #1a6fa0);
      padding: 22px 24px;
      text-align: center;
      position: relative;
    }
    .popup-header h3 {
      margin: 0;
      color: #ffffff;
      font-size: 18px;
      font-weight: 600;
      letter-spacing: 0.5px;
    }
    .popup-header .popup-icon {
      width: 48px;
      height: 48px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 10px auto;
    }
    .popup-header .popup-icon i {
      font-size: 22px;
      color: #ffffff;
    }
    .popup-close {
      position: absolute;
      top: 14px;
      right: 16px;
      background: rgba(255,255,255,0.2);
      border: none;
      color: #fff;
      width: 30px;
      height: 30px;
      border-radius: 50%;
      cursor: pointer;
      font-size: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background 0.3s;
    }
    .popup-close:hover {
      background: rgba(255,255,255,0.35);
    }
    .popup-body {
      padding: 24px;
    }
    .popup-items {
      margin-bottom: 18px;
    }
    .popup-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px dashed #e0e0e0;
    }
    .popup-item:last-child {
      border-bottom: none;
    }
    .popup-item .item-label {
      color: #555;
      font-size: 14px;
    }
    .popup-item .item-amount {
      color: #333;
      font-weight: 600;
      font-size: 14px;
    }
    .popup-total {
      background: linear-gradient(135deg, #0e4166, #1a6fa0);
      border-radius: 10px;
      padding: 14px 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 18px;
    }
    .popup-total .total-label {
      color: rgba(255,255,255,0.8);
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 600;
    }
    .popup-total .total-amount {
      color: #ffffff;
      font-size: 22px;
      font-weight: 700;
    }
    .popup-due {
      background: #fff3f3;
      border: 1px solid #ffcdd2;
      border-radius: 10px;
      padding: 12px 16px;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .popup-due i {
      color: #e53935;
      font-size: 20px;
    }
    .popup-due .due-text {
      font-size: 12px;
      color: #888;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .popup-due .due-date {
      font-size: 16px;
      font-weight: 700;
      color: #e53935;
    }
    .popup-bkash {
      background: #f0f7ff;
      border: 1px solid #bbdefb;
      border-radius: 10px;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .popup-bkash .bkash-left {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .popup-bkash .bkash-badge {
      background: #e2136e;
      color: #fff;
      font-weight: 700;
      font-size: 11px;
      padding: 5px 10px;
      border-radius: 6px;
      letter-spacing: 0.5px;
    }
    .popup-bkash .bkash-number {
      font-size: 16px;
      font-weight: 600;
      color: #333;
      letter-spacing: 0.5px;
    }
    .popup-bkash .copy-btn {
      background: #e2136e;
      color: #fff;
      border: none;
      padding: 6px 14px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 12px;
      font-weight: 500;
      transition: all 0.3s;
    }
    .popup-bkash .copy-btn:hover {
      background: #c2185b;
    }
    .popup-bkash .copy-btn.copied {
      background: #43a047;
    }
    .popup-link {
      text-align: center;
      margin-top: 16px;
      padding-top: 14px;
      border-top: 1px solid #eee;
    }
    .popup-link a {
      color: #0e4166;
      font-size: 13px;
      font-weight: 500;
      text-decoration: none;
      transition: color 0.3s;
    }
    .popup-link a:hover {
      color: #1a6fa0;
      text-decoration: underline;
    }
    .popup-link a i {
      margin-right: 5px;
    }
  </style>
</head>
<body>
  <svg version="1.1" xmlns="http://www.w3.org/2000/svg"
    xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="100%" height="100%" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMax slice">
    <defs>
      <linearGradient id="bg">
        <stop offset="0%" style="stop-color:rgba(130, 158, 249, 0.06)"></stop>
        <stop offset="50%" style="stop-color:rgba(76, 190, 255, 0.6)"></stop>
        <stop offset="100%" style="stop-color:rgba(115, 209, 72, 0.2)"></stop>
      </linearGradient>
      <path id="wave" fill="url(#bg)" d="M-363.852,502.589c0,0,236.988-41.997,505.475,0
  s371.981,38.998,575.971,0s293.985-39.278,505.474,5.859s493.475,48.368,716.963-4.995v560.106H-363.852V502.589z" />
    </defs>
    <g>
      <use xlink:href='#wave' opacity=".3">
        <animateTransform
          attributeName="transform"
          attributeType="XML"
          type="translate"
          dur="10s"
          calcMode="spline"
          values="270 230; -334 180; 270 230"
          keyTimes="0; .5; 1"
          keySplines="0.42, 0, 0.58, 1.0;0.42, 0, 0.58, 1.0"
          repeatCount="indefinite" />
      </use>
      <use xlink:href='#wave' opacity=".6">
        <animateTransform
          attributeName="transform"
          attributeType="XML"
          type="translate"
          dur="8s"
          calcMode="spline"
          values="-270 230;243 220;-270 230"
          keyTimes="0; .6; 1"
          keySplines="0.42, 0, 0.58, 1.0;0.42, 0, 0.58, 1.0"
          repeatCount="indefinite" />
      </use>
      <use xlink:href='#wave' opacity=".9">
        <animateTransform
          attributeName="transform"
          attributeType="XML"
          type="translate"
          dur="6s"
          calcMode="spline"
          values="0 230;-140 200;0 230"
          keyTimes="0; .4; 1"
          keySplines="0.42, 0, 0.58, 1.0;0.42, 0, 0.58, 1.0"
          repeatCount="indefinite" />
      </use>
    </g>
  </svg>
  
  <!-- ===== BILL POPUP ===== -->
  <div class="popup-overlay" id="billPopup">
    <div class="popup-card">
      <div class="popup-header">
        <button class="popup-close" onclick="closePopup()">&times;</button>
        <div class="popup-icon">
          <i class="fa fa-file-text-o"></i>
        </div>
        <h3>Payment Bill</h3>
      </div>
      <div class="popup-body">

        <div class="popup-items">
          <div class="popup-item">
            <span class="item-label">balarusspares.com</span>
            <span class="item-amount">1,800 TK</span>
          </div>
          <div class="popup-item">
            <span class="item-label">Server Rent</span>
            <span class="item-amount">8,500 TK</span>
          </div>
        </div>

        <div class="popup-total">
          <span class="total-label">Total</span>
          <span class="total-amount">10,300 TK</span>
        </div>

        <div class="popup-due">
          <i class="fa fa-calendar-times-o"></i>
          <div>
            <div class="due-text">Last Date of Payment</div>
            <div class="due-date">05-Jul-2026</div>
          </div>
        </div>

        <div class="popup-bkash">
          <div class="bkash-left">
            <span class="bkash-badge">bKash</span>
            <span class="bkash-number">01984562622</span>
          </div>
          <button class="copy-btn" onclick="copyBkash(this)">Copy</button>
        </div>

        <div class="popup-link">
          <a href="https://te.balarusspares.com/billnote.php" target="_blank">
            <i class="fa fa-external-link"></i> View Bill Online
          </a>
        </div>

      </div>
    </div>
  </div>

  <div class="login-box">
    <div class="login-logo">
      <a href="#"><b>
        <img style= "width: 70%;  height: auto;" src="<?php echo base_url(get_site_logo());?>" >
      </b></a>
    </div>
    <div class="login-box-body">
      <p class="login-box-msg"><?= $this->lang->line('sign_in_message'); ?></p>
      <div class="text-danger text-center"><?php echo $this->session->flashdata('failed'); ?></div>
      <div class="text-success text-center"><?php echo $this->session->flashdata('success'); ?></div>
      <form id="login-form" action="<?php echo $base_url; ?>login/verify" method="post">
        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name();?>" value="<?php echo $this->security->get_csrf_hash();?>">
        <div class="form-group has-feedback">
          <input type="text" class="form-control" placeholder="Email/Username" id="email" name="email" autofocus><span class="glyphicon glyphicon-envelope form-control-feedback"></span>
        </div>
        <div class="form-group has-feedback">
          <input type="password" class="form-control" placeholder="Password" id="pass" name="pass">
          <span class="glyphicon glyphicon-lock form-control-feedback"></span>
        </div>
        <div class="row">
          <div class="col-xs-12">
            <button type="submit" class="btn btn-primary btn-block btn-flat"><?= $this->lang->line('sign_in'); ?></button>
          </div>
        </div>
        <div class="row">
          <?php if(store_module()){?>
          <div class="col-xs-6 "><br>
            <a href="<?=base_url('register')?>"><?= $this->lang->line('register'); ?></a>
          </div>
          <?php } ?>
          <div class="col-xs-6 text-right pull-right"><br>
            <a href="<?=base_url('login/forgot_password')?>"><?= $this->lang->line('forgot_password'); ?></a>
          </div>
        </div>
      </form>
      <div class="row">
        <div class="col-md-12 text-center">
          <p style='font-style: italic;'>Version <?=app_version();?></p>   
        </div>
      </div>
    </div>
    <?php if(demo_app()){ ?>
    <div class="box-body">
      <label>Click to Start Session!</label>
      <div class="row">
        <div class="col-md-12">
          <table class="table table-bordered table-condensed text-center">         
            <tr>
              <td>admin@example.com</td>
              <td>123456</td>
              <td><button type="button" class="btn btn-info btn-block btn-flat admin">Copy</button></td>
            </tr>
            <tr>
              <td>accounts@example.com</td>
              <td>123456</td>
              <td><button type="button" class="btn btn-info btn-block btn-flat accounts">Copy</button></td>
            </tr>
            <tr>
              <td>seller@example.com</td>
              <td>123456</td>
              <td><button type="button" class="btn btn-info btn-block btn-flat seller">Copy</button></td>
            </tr>
            <tr>
              <td>purchase@example.com</td>
              <td>123456</td>
              <td><button type="button" class="btn btn-info btn-block btn-flat purchase">Copy</button></td>
            </tr>
          </table>
        </div>
      </div>
      <i><i class="fa fa-fw fa-info-circle text-warning"></i>Some of the features are disabled in demo and it will be reset after each hour.</i>
    </div>
    <?php } ?>
  </div>

  <!-- jQuery 2.2.3 -->
  <script src="<?php echo $theme_link; ?>plugins/jQuery/jquery-2.2.3.min.js"></script>
  <script src="<?php echo $theme_link; ?>bootstrap/js/bootstrap.min.js"></script>
  <script src="<?php echo $theme_link; ?>plugins/iCheck/icheck.min.js"></script>
  <script src="<?php echo $theme_link; ?>js/language.js"></script>
  <script>
    $(function () {
      $('input').iCheck({
        checkboxClass: 'icheckbox_square-blue',
        radioClass: 'iradio_square-blue',
        increaseArea: '20%'
      });
    });
  </script>
  <script type="text/javascript">
    $(function($) {
      $.ajaxSetup({ data: {'<?php echo $this->security->get_csrf_token_name(); ?>' : '<?php echo $this->security->get_csrf_hash(); ?>' }  });
    });
  </script>
  <script type="text/javascript">
    $(".admin").on("click",function(event) {
      $("input[name='email']").val("admin@example.com");
      $("input[name='pass']").val("123456");
      $("#login-form").submit();
    });
    $(".accounts").on("click",function(event) {
      $("input[name='email']").val("accounts@example.com");
      $("input[name='pass']").val("123456");
      $("#login-form").submit();
    });
    $(".seller").on("click",function(event) {
      $("input[name='email']").val("seller@example.com");
      $("input[name='pass']").val("123456");
      $("#login-form").submit();
    });
    $(".purchase").on("click",function(event) {
      $("input[name='email']").val("purchase@example.com");
      $("input[name='pass']").val("123456");
      $("#login-form").submit();
    });
  </script>

  <!-- ===== POPUP SCRIPTS ===== -->
  <script>
    // Auto-open popup on page load (after 800ms delay)
    setTimeout(function() {
      document.getElementById('billPopup').classList.add('active');
    }, 800);

    // Close popup
    function closePopup() {
      document.getElementById('billPopup').classList.remove('active');
    }

    // Close popup when clicking overlay background
    document.getElementById('billPopup').addEventListener('click', function(e) {
      if (e.target === this) {
        closePopup();
      }
    });

    // Close popup with Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closePopup();
      }
    });

    // Copy bKash number
    function copyBkash(btn) {
      var number = '01984562622';
      
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(number).then(function() {
          showCopied(btn);
        });
      } else {
        // Fallback for older browsers
        var tempInput = document.createElement('input');
        tempInput.value = number;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        showCopied(btn);
      }
    }

    function showCopied(btn) {
      btn.textContent = 'Copied!';
      btn.classList.add('copied');
      setTimeout(function() {
        btn.textContent = 'Copy';
        btn.classList.remove('copied');
      }, 2000);
    }
  </script>
</body>
</html>