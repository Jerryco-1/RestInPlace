<?php
// Ad popup — included by footer.php so it appears on every logged-in page.
// Only render when a user is actually logged in (session already started by header.php).
if (empty($_SESSION['user_id'])) return;
?>
<!-- ═══════════════════════════════════════════════════════════
     POPUP AD
═══════════════════════════════════════════════════════════ -->
<div id="ad-overlay" style="display:none;position:fixed;inset:0;z-index:999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;animation:fadeInBg .3s ease;">
  <div id="ad-box" style="background:#fff;border-radius:16px;overflow:hidden;width:100%;max-width:480px;box-shadow:0 24px 64px rgba(0,0,0,.45);position:relative;animation:slideUp .35s ease;">

    <!-- Close button -->
    <button id="ad-close" title="Close"
      style="position:absolute;top:10px;right:12px;z-index:10;border:none;background:rgba(0,0,0,.35);color:#fff;width:30px;height:30px;border-radius:50%;font-size:16px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;">
      ✕
    </button>

    <!-- Ad header banner -->
    <div style="background:linear-gradient(135deg,#1a3a2a 0%,#2d6a4f 60%,#40916c 100%);padding:32px 28px 24px;text-align:center;position:relative;overflow:hidden;">
      <div style="position:absolute;top:-30px;left:-30px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.06);"></div>
      <div style="position:absolute;bottom:-20px;right:-20px;width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,.06);"></div>
      <div style="font-size:40px;margin-bottom:10px;">⚰</div>
      <h2 style="color:#fff;font-size:20px;font-weight:800;margin:0 0 6px;letter-spacing:.01em;">Funeral Homes</h2>
      <p style="color:#a7f3d0;font-size:13px;margin:0;">A place of peace, dignity, and remembrance.</p>
    </div>

    <!-- Ad body -->
    <div style="padding:24px 28px;">
      <div style="display:inline-block;background:#fef3c7;color:#92400e;font-size:11px;font-weight:700;padding:4px 12px;border-radius:20px;margin-bottom:14px;letter-spacing:.04em;text-transform:uppercase;">
        🎉 Limited Time Offer
      </div>
      <h3 style="font-size:17px;font-weight:800;color:#1a3a2a;margin:0 0 8px;">Reserve Your Plot Today</h3>
      <p style="font-size:13px;color:#4b5563;margin:0 0 16px;line-height:1.6;">
        Secure a resting place for your loved ones with our <strong>flexible payment plans</strong>
        and exclusive section pricing. Limited plots available.
      </p>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:20px;">
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 12px;font-size:12px;color:#166534;">✅ Ground Lots from <strong>₱15,000</strong></div>
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 12px;font-size:12px;color:#166534;">✅ Lawn Lots from <strong>₱20,000</strong></div>
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 12px;font-size:12px;color:#166534;">✅ Apartment Niches from <strong>₱25,000</strong></div>
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 12px;font-size:12px;color:#166534;">✅ Bone Vaults from <strong>₱35,000</strong></div>
      </div>
      <!-- CTA buttons -->
      <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>/manager/plots.php"
          style="flex:1;background:linear-gradient(135deg,#2d6a4f,#40916c);color:#fff;text-align:center;padding:11px 16px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;display:block;">
          🗺 View Available Plots
        </a>
        <a href="<?= BASE_URL ?>/manager/reservations.php?action=new"
          style="flex:1;background:#1a3a2a;color:#fff;text-align:center;padding:11px 16px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;display:block;">
          📋 New Reservation
        </a>
      </div>
      <!-- Timer bar -->
      <div style="margin-top:16px;display:flex;align-items:center;gap:8px;">
        <div style="flex:1;height:4px;background:#e5e7eb;border-radius:2px;overflow:hidden;">
          <div id="ad-timer-bar" style="height:100%;background:linear-gradient(90deg,#2d6a4f,#40916c);border-radius:2px;width:100%;transition:width linear;"></div>
        </div>
        <span id="ad-timer-text" style="font-size:11px;color:#9ca3af;white-space:nowrap;">Auto-closing…</span>
      </div>
    </div>

  </div>
</div>

<style>
@keyframes fadeInBg  { from { opacity:0 } to { opacity:1 } }
@keyframes slideUp   { from { transform:translateY(40px);opacity:0 } to { transform:translateY(0);opacity:1 } }
@keyframes slideDown { from { transform:translateY(0);opacity:1 }   to { transform:translateY(40px);opacity:0 } }
</style>

<script>
(function () {
  const INTERVAL   = 20000;  // ms between popups  — change here to adjust
  const AUTO_CLOSE = 8000;   // ms until auto-close — change here to adjust

  const overlay   = document.getElementById('ad-overlay');
  const box       = document.getElementById('ad-box');
  const closeBtn  = document.getElementById('ad-close');
  const timerBar  = document.getElementById('ad-timer-bar');
  const timerText = document.getElementById('ad-timer-text');

  let autoCloseTimer    = null;
  let countdownInterval = null;

  function showAd() {
    overlay.style.display = 'flex';
    box.style.animation = 'slideUp .35s ease';

    // Reset and animate the progress bar
    timerBar.style.transition = 'none';
    timerBar.style.width = '100%';
    requestAnimationFrame(function () {
      timerBar.style.transition = 'width ' + AUTO_CLOSE + 'ms linear';
      timerBar.style.width = '0%';
    });

    // Countdown label
    var remaining = Math.round(AUTO_CLOSE / 1000);
    timerText.textContent = 'Closes in ' + remaining + 's';
    countdownInterval = setInterval(function () {
      remaining--;
      timerText.textContent = remaining > 0 ? 'Closes in ' + remaining + 's' : 'Closing…';
    }, 1000);

    autoCloseTimer = setTimeout(closeAd, AUTO_CLOSE);
  }

  function closeAd() {
    clearTimeout(autoCloseTimer);
    clearInterval(countdownInterval);
    box.style.animation = 'slideDown .3s ease forwards';
    setTimeout(function () { overlay.style.display = 'none'; }, 300);
  }

  closeBtn.addEventListener('click', closeAd);
  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) closeAd();
  });

  // First popup after INTERVAL ms, then repeat every INTERVAL ms
  setTimeout(function loop() {
    showAd();
    setTimeout(loop, INTERVAL);
  }, INTERVAL);
})();
</script>