<?php
$bsh_logo_url = function_exists('base_url')
  ? base_url('uploads/site/bsh-official-logo.png')
  : './uploads/site/bsh-official-logo.png';
$bsh_bundle_url = function_exists('base_url')
  ? base_url('theme/js/bsh-loading-screen.bundle.js?v=4')
  : './theme/js/bsh-loading-screen.bundle.js?v=4';
?>
<!-- BSH Warm Heritage Splash Screen (Framer Motion) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Inter:wght@400;500;600&display=swap">
<style id="bsh-preloader-style">
  html.bsh-preloading,
  html.bsh-preloading body {
    overflow: hidden !important;
  }

  #bsh-preloader-mount {
    position: fixed;
    inset: 0;
    z-index: 2147483000;
    background: radial-gradient(circle at 50% 44%, #FFFDF8 0%, #FAF6EE 68%, #FAF6EE 100%);
  }

  .bsh-heritage-root {
    position: fixed;
    inset: 0;
    z-index: 2147483000;
    display: flex;
    align-items: center;
    justify-content: center;
    background: radial-gradient(circle at 50% 44%, #FFFDF8 0%, #FAF6EE 68%, #FAF6EE 100%);
    color: #2B1D14;
    overflow: hidden;
    user-select: none;
    -webkit-font-smoothing: antialiased;
  }

  /* Neutralize login.php's global `svg { background-color: #0e4166; ... }` rule inside splash */
  #bsh-preloader-mount svg,
  .bsh-heritage-root svg {
    background: none !important;
    background-color: transparent !important;
    background-image: none !important;
    display: block;
  }

  .bsh-corner-ornament svg {
    position: relative !important;
    width: 100% !important;
    height: 100% !important;
  }

  .bsh-grain-layer {
    position: absolute;
    inset: 0;
    opacity: 0.04;
    background-repeat: repeat;
    background-size: 96px 96px;
    pointer-events: none;
    transform: translateZ(0);
  }

  .bsh-corner-ornament {
    position: absolute;
    width: 240px;
    height: 240px;
    pointer-events: none;
    will-change: transform, opacity;
  }

  .bsh-corner-tl {
    top: -86px;
    left: -86px;
  }

  .bsh-corner-br {
    bottom: -86px;
    right: -86px;
  }

  .bsh-heritage-stage {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px 20px;
    max-width: 92vw;
    text-align: center;
  }

  .bsh-seal-wrapper {
    position: relative;
    width: 232px;
    height: 232px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
  }

  .bsh-crimson-halo {
    position: absolute;
    inset: 14px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(179, 18, 46, 0.18) 0%, rgba(184, 146, 74, 0.08) 54%, rgba(250, 246, 238, 0) 76%);
    pointer-events: none;
  }

  .bsh-warm-shadow {
    position: absolute;
    bottom: 14px;
    width: 112px;
    height: 16px;
    border-radius: 50%;
    background: radial-gradient(ellipse at center, rgba(43, 29, 20, 0.22) 0%, rgba(43, 29, 20, 0) 72%);
    pointer-events: none;
  }

  .bsh-gold-ring-turn,
  .bsh-gold-ring-svg,
  .bsh-gold-dotted-svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    will-change: transform, opacity;
  }

  .bsh-logo-holder {
    position: relative;
    z-index: 3;
    width: 176px;
    height: 176px;
    border-radius: 50%;
    overflow: hidden;
    background-color: #B3122E;
    box-shadow: 0 10px 28px rgba(179, 18, 46, 0.18);
    display: flex;
    align-items: center;
    justify-content: center;
    will-change: transform, opacity;
    backface-visibility: hidden;
  }

  .bsh-exact-logo-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: scale(1.01);
    border-radius: 50%;
    display: block;
  }

  .bsh-title-shine-wrap {
    position: relative;
    display: inline-block;
    overflow: hidden;
    padding: 2px 6px;
  }

  .bsh-heritage-title {
    margin: 0;
    font-family: "Cinzel", Georgia, "Times New Roman", serif;
    font-size: 22px;
    font-weight: 700;
    letter-spacing: 0.12em;
    line-height: 1.28;
    color: #B3122E;
    text-transform: uppercase;
  }

  .bsh-title-char {
    display: inline-block;
    will-change: transform, opacity;
  }

  .bsh-title-sheen {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 42%;
    background: linear-gradient(110deg, rgba(255, 253, 248, 0) 0%, rgba(217, 192, 138, 0.62) 50%, rgba(255, 253, 248, 0) 100%);
    pointer-events: none;
    will-change: transform, opacity;
  }

  .bsh-ornament-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 220px;
    max-width: 82vw;
    margin: 10px auto 8px;
  }

  .bsh-ornament-line {
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, rgba(184, 146, 74, 0.15), #B8924A);
  }

  .bsh-ornament-line-left {
    transform-origin: right center;
  }

  .bsh-ornament-line-right {
    background: linear-gradient(90deg, #B8924A, rgba(184, 146, 74, 0.15));
    transform-origin: left center;
  }

  .bsh-ornament-diamond {
    font-size: 9px;
    line-height: 1;
    color: #B8924A;
  }

  .bsh-heritage-subtitle {
    margin: 0;
    font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #7A6A5C;
  }

  .bsh-progress-block {
    width: 220px;
    max-width: 84vw;
  }

  .bsh-heritage-track {
    position: relative;
    width: 100%;
    height: 3px;
    border-radius: 999px;
    background: rgba(43, 29, 20, 0.08);
    overflow: hidden;
  }

  .bsh-heritage-fill {
    position: relative;
    width: 100%;
    height: 100%;
    border-radius: 999px;
    transform-origin: left center;
    background: linear-gradient(90deg, #D9C08A 0%, #B8924A 45%, #B3122E 100%);
    overflow: hidden;
    will-change: transform;
  }

  .bsh-progress-shimmer {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 44%;
    background: linear-gradient(90deg, rgba(255, 253, 248, 0) 0%, rgba(255, 253, 248, 0.78) 50%, rgba(255, 253, 248, 0) 100%);
    will-change: transform;
  }

  .bsh-status-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 9px;
    min-height: 16px;
    font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    font-size: 11px;
    font-weight: 500;
    color: #7A6A5C;
  }

  .bsh-status-text-slot {
    text-align: left;
  }

  .bsh-status-label {
    display: inline-block;
  }

  .bsh-status-percent {
    font-variant-numeric: tabular-nums;
    color: #2B1D14;
    font-weight: 600;
  }

  @media (max-width: 640px) {
    .bsh-corner-ornament {
      width: 170px;
      height: 170px;
    }
    .bsh-corner-tl {
      top: -64px;
      left: -64px;
    }
    .bsh-corner-br {
      bottom: -64px;
      right: -64px;
    }
    .bsh-seal-wrapper {
      width: 184px;
      height: 184px;
      margin-bottom: 18px;
    }
    .bsh-logo-holder {
      width: 140px;
      height: 140px;
    }
    .bsh-heritage-title {
      font-size: 16px;
      letter-spacing: 0.1em;
    }
    .bsh-heritage-subtitle {
      font-size: 10px;
      letter-spacing: 0.12em;
    }
  }

  @media print {
    #bsh-preloader-mount,
    .bsh-heritage-root {
      display: none !important;
      opacity: 0 !important;
      visibility: hidden !important;
    }
  }
</style>
<script>
(function () {
  if (window.__bshPreloaderInit) { return; }
  window.__bshPreloaderInit = true;

  var navType = '';
  try {
    var navEntries = window.performance && window.performance.getEntriesByType
      ? window.performance.getEntriesByType('navigation')
      : [];
    if (navEntries && navEntries.length) {
      navType = navEntries[0].type || '';
    } else if (window.performance && window.performance.navigation) {
      navType = (window.performance.navigation.type === 1) ? 'reload' : 'navigate';
    }
  } catch (e) {}

  var isReload = (navType === 'reload');
  var isBackForward = (navType === 'back_forward');
  var hasSeenSplash = false;
  try {
    hasSeenSplash = (window.sessionStorage && window.sessionStorage.getItem('bsh_splash_seen') === '1');
  } catch (e) {}

  var openedFromInternalTab = false;
  try {
    openedFromInternalTab = !!(window.opener && document.referrer && document.referrer.indexOf(window.location.origin) === 0);
  } catch (e) {}

  // Keep exact existing trigger logic: initial site entry or explicit reload only
  if (!(isReload || (!isBackForward && !hasSeenSplash && !openedFromInternalTab))) {
    return;
  }

  try {
    if (window.sessionStorage) {
      window.sessionStorage.setItem('bsh_splash_seen', '1');
    }
  } catch (e) {}

  document.documentElement.classList.add('bsh-preloading');
  var mountNode = document.createElement('div');
  mountNode.id = 'bsh-preloader-mount';
  (document.body || document.documentElement).appendChild(mountNode);

  function teardown() {
    document.documentElement.classList.remove('bsh-preloading');
    if (mountNode && mountNode.parentNode) {
      mountNode.parentNode.removeChild(mountNode);
    }
  }

  window.addEventListener('pageshow', function (ev) {
    if (ev.persisted) {
      teardown();
    }
  });

  var scriptEl = document.createElement('script');
  scriptEl.src = <?= json_encode($bsh_bundle_url, JSON_UNESCAPED_SLASHES); ?>;
  scriptEl.async = false;
  scriptEl.onload = function () {
    if (typeof window.mountBshLoadingScreen === 'function') {
      window.mountBshLoadingScreen({
        container: mountNode,
        logoUrl: <?= json_encode($bsh_logo_url, JSON_UNESCAPED_SLASHES); ?>,
        onComplete: teardown
      });
    } else {
      teardown();
    }
  };
  scriptEl.onerror = teardown;
  (document.head || document.documentElement).appendChild(scriptEl);
})();
</script>
