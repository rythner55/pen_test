<?php
require_once '_init.php';

if (!empty($_SESSION['logged_in'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
    exit;
}

$error = '';

// Only generate a fresh CAPTCHA on GET (page load).
// On POST we must NOT overwrite the session captcha before verifying it.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    generate_captcha();
}
$captcha = $_SESSION['captcha'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Invalid request. Refresh and try again.';
    } elseif (is_locked_out()) {
        $error = 'Too many failed attempts. Wait ' . LOCKOUT_MINUTES . ' minutes.';
    } elseif (!verify_captcha($_POST['captcha'] ?? '')) {
        record_attempt();
        $error = 'Incorrect verification code.';
        generate_captcha(); // replace with fresh code
        $captcha = $_SESSION['captcha'];
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember_me']);
        $user     = find_user_by_email($email);

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['captcha']); // consume captcha on success
            login_user($user, $remember);
            header('Location: ' . ($user['role'] === 'admin' ? 'admin_dashboard.php' : 'dashboard.php'));
            exit;
        } else {
            record_attempt();
            $left  = MAX_ATTEMPTS - count_recent_attempts();
            $error = "Invalid email or password. ($left attempt" . ($left === 1 ? '' : 's') . " left)";
            generate_captcha(); // generate fresh captcha after failed login
            $captcha = $_SESSION['captcha'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Login — PenTest Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{
  box-sizing:border-box;
  margin:0;
  padding:0;
}
:root{
  --bg:#060a0f;
  --surface:#0d1117;
  --border:#1e2d3d;
  --accent:#00e5ff;
  --accent2:#ff6b35;
  --text:#e6edf3;
  --muted:#7d8590;
  --error:#f85149;
  --radius:6px;
}
body{
  background:var(--bg);
  color:var(--text);
  font-family:'JetBrains Mono',monospace;
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:2rem;
  overflow:hidden;
}
.bg-canvas{
  position:fixed;
  inset:0;
  pointer-events:none;
}
.bg-canvas::before{
  content:'';
  position:absolute;
  inset:0;
  background:radial-gradient(ellipse 80% 50% at 20% 40%,rgba(0,229,255,.07),transparent 60%),
             radial-gradient(ellipse 60% 40% at 80% 70%,rgba(255,107,53,.05),transparent 60%);
            }
.grid{
  position:absolute;
  inset:0;
  background-image:linear-gradient(rgba(0,229,255,.04) 1px,transparent 1px),
                   linear-gradient(90deg,rgba(0,229,255,.04) 1px,transparent 1px);
  background-size:32px 32px;animation:sg 25s linear infinite;
}
@keyframes sg{
  to{transform:translateY(32px)};
}
.particles{position:absolute;inset:0}
.particle{position:absolute;width:2px;height:2px;background:var(--accent);border-radius:50%;
  animation:float linear infinite;opacity:0}
@keyframes float{
  0%{transform:translateY(100vh);opacity:0}10%{opacity:.6}90%{opacity:.3}
  100%{transform:translateY(-10vh) translateX(var(--dx,0px));opacity:0}}
.wrap{position:relative;width:100%;max-width:440px}
.topbar{display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem;
  animation:fu .5s ease forwards;opacity:0}
.dot{width:8px;height:8px;background:var(--accent);border-radius:50%;
  box-shadow:0 0 8px var(--accent);animation:blink 1.5s ease-in-out infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}
.topbar-text{font-size:.65rem;letter-spacing:.15em;text-transform:uppercase;color:var(--accent)}
.topbar-line{flex:1;height:1px;background:linear-gradient(90deg,var(--accent),transparent)}
.card{background:var(--surface);border:1px solid var(--border);padding:2.5rem;
  position:relative;animation:fu .5s .1s ease forwards;opacity:0}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,var(--accent),var(--accent2),transparent)}
@keyframes fu{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:none}}
.logo{display:flex;align-items:center;gap:.6rem;margin-bottom:1.75rem}
.logo-icon{width:36px;height:36px;border:1.5px solid var(--accent);display:grid;
  place-items:center;position:relative}
.logo-icon::before,.logo-icon::after{content:'';position:absolute;
  width:6px;height:6px;background:var(--accent);border-radius:50%}
.logo-icon::before{top:-3px;left:-3px}.logo-icon::after{bottom:-3px;right:-3px}
.logo-icon span{font-size:.6rem;color:var(--accent);font-weight:700}
.logo-text{font-family:'Syne',sans-serif;font-size:1.1rem;font-weight:800}
.logo-text span{color:var(--accent)}
h1{font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:800;line-height:1;margin-bottom:.4rem}
.sub{font-size:.7rem;color:var(--muted);letter-spacing:.08em;margin-bottom:2rem}
.error-box{background:rgba(248,81,73,.1);border:1px solid rgba(248,81,73,.4);
  color:var(--error);font-size:.72rem;padding:.65rem .9rem;margin-bottom:1.25rem;
  border-left:3px solid var(--error);letter-spacing:.04em}
.field{margin-bottom:1.1rem}
label{display:block;font-size:.65rem;letter-spacing:.12em;text-transform:uppercase;
  color:var(--muted);margin-bottom:.45rem}
input[type=email],input[type=password],input[type=text]{
  width:100%;background:#0a0f15;border:1px solid var(--border);color:var(--text);
  font-family:'JetBrains Mono',monospace;font-size:.85rem;padding:.7rem 1rem;
  outline:none;transition:border-color .2s,box-shadow .2s;border-radius:var(--radius)}
input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(0,229,255,.1)}
input::placeholder{color:#2d3748}
.pw-wrap{position:relative}
.pw-wrap input{padding-right:60px}
.pw-toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);
  background:none;border:none;color:var(--muted);cursor:pointer;
  font-family:'JetBrains Mono',monospace;font-size:.65rem;letter-spacing:.06em;
  text-transform:uppercase;padding:4px;transition:color .2s}
.pw-toggle:hover{color:var(--accent)}

/* ── SCRAMBLE CAPTCHA ── */
.captcha-display{background:#0a0f15;border:1px solid var(--border);padding:.6rem 1rem;
  margin-bottom:.6rem;display:flex;align-items:center;justify-content:space-between;
  border-radius:var(--radius)}
.captcha-chars{display:flex;gap:.4rem;align-items:center;
  background:repeating-linear-gradient(90deg,transparent,transparent 3px,rgba(0,229,255,.03) 3px,rgba(0,229,255,.03) 4px);
  padding:.2rem .4rem}
.cc{display:inline-block;font-family:'Syne',sans-serif;font-weight:800;font-size:1.4rem;
  color:var(--accent);text-shadow:0 0 12px rgba(0,229,255,.6);
  animation:sci .4s ease forwards;opacity:0;transform:var(--rot,none)}
@keyframes sci{
  0%{opacity:0;transform:var(--rot,none) translateY(-8px) scale(.8)}
  60%{opacity:1;transform:var(--rot,none) translateY(2px) scale(1.05)}
  100%{opacity:1;transform:var(--rot,none) scale(1)}}
.captcha-noise{position:relative}
.captcha-noise::after{content:'';position:absolute;inset:0;
  background:repeating-linear-gradient(45deg,transparent,transparent 2px,rgba(0,229,255,.04) 2px,rgba(0,229,255,.04) 3px);
  pointer-events:none}
.btn-refresh{background:none;border:1px solid var(--border);color:var(--muted);
  cursor:pointer;font-family:'JetBrains Mono',monospace;font-size:.65rem;
  padding:.3rem .7rem;letter-spacing:.06em;transition:all .2s;border-radius:var(--radius)}
.btn-refresh:hover{border-color:var(--accent);color:var(--accent)}

.row-check{display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem}
.cb-wrap{position:relative;width:18px;height:18px;flex-shrink:0}
.cb-wrap input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;margin:0}
.cb-box{position:absolute;inset:0;border:1px solid var(--border);background:#0a0f15;
  transition:.2s;border-radius:3px}
.cb-wrap input:checked+.cb-box{background:var(--accent);border-color:var(--accent)}
.cb-wrap input:checked+.cb-box::after{content:'';position:absolute;
  left:5px;top:2px;width:5px;height:9px;
  border:2px solid #060a0f;border-left:none;border-top:none;transform:rotate(45deg)}
.cb-label{font-size:.72rem;color:var(--muted);cursor:pointer;user-select:none}
.cb-label:hover{color:var(--text)}
.forgot{margin-left:auto;font-size:.65rem;color:var(--muted);text-decoration:none;transition:color .2s}
.forgot:hover{color:var(--accent)}

.btn{width:100%;background:var(--accent);color:#060a0f;border:none;
  font-family:'Syne',sans-serif;font-weight:800;font-size:.85rem;letter-spacing:.1em;
  text-transform:uppercase;padding:.85rem;cursor:pointer;transition:all .2s;
  border-radius:var(--radius);position:relative;overflow:hidden}
.btn::after{content:'';position:absolute;inset:0;
  background:rgba(255,255,255,.15);transform:translateX(-100%);transition:transform .3s}
.btn:hover::after{transform:translateX(0)}
.btn:hover{box-shadow:0 0 24px rgba(0,229,255,.4)}
.btn:active{transform:scale(.99)}
.footer-link{text-align:center;margin-top:1.25rem;font-size:.7rem;color:var(--muted)}
.footer-link a{color:var(--accent);text-decoration:none}
.footer-link a:hover{text-decoration:underline}
.sec-badge{display:flex;align-items:center;gap:.5rem;margin-top:1.5rem;
  padding:.6rem .85rem;border:1px solid #1e2d3d;font-size:.6rem;color:var(--muted);letter-spacing:.05em}
.sec-badge::before{content:'🔒'}
</style>
</head>
<body>
<div class="bg-canvas">
  <div class="grid"></div>
  <div class="particles" id="parts"></div>
</div>
<div class="wrap">
  <div class="topbar">
    <div class="dot"></div>
    <span class="topbar-text">Secure Access Portal</span>
    <div class="topbar-line"></div>
  </div>
  <div class="card">
    <div class="logo">
      <div class="logo-icon"><span>PT</span></div>
      <div class="logo-text"><span>Pen</span>Test</div>
    </div>
    <h1>Sign In</h1>
    <p class="sub">// Authorized personnel only — all access is logged</p>

    <?php if ($error): ?>
    <div class="error-box"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"/>

      <div class="field">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               placeholder="user@domain.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" placeholder="••••••••••" required/>
          <button type="button" class="pw-toggle" id="pwt">show</button>
        </div>
      </div>

      <!-- SCRAMBLE CAPTCHA -->
      <div class="field">
        <label>Verification Code — type what you see below</label>
        <div class="captcha-display captcha-noise">
          <div class="captcha-chars" id="cap">
            <?php
              $rots = [-10,-5,0,6,-7,4];
              foreach (str_split($captcha) as $i => $ch):
                $r = $rots[$i % count($rots)];
            ?>
            <span class="cc" style="--rot:rotate(<?=$r?>deg);animation-delay:<?=($i*.07)?>s"><?=$ch?></span>
            <?php endforeach; ?>
          </div>
          <button type="button" class="btn-refresh" id="rcap">↻ New Code</button>
        </div>
        <input type="text" name="captcha" id="capInput"
               placeholder="Enter the 6 characters shown above"
               maxlength="6" autocomplete="off" required
               style="letter-spacing:.2em;font-size:1rem;text-transform:uppercase"/>
      </div>

      <div class="row-check">
        <div class="cb-wrap">
          <input type="checkbox" id="rem" name="remember_me"/>
          <div class="cb-box"></div>
        </div>
        <label for="rem" class="cb-label">Remember Me</label>
        <a href="#" class="forgot">Forgot password?</a>
      </div>

      <button type="submit" class="btn">Sign In →</button>
    </form>

    <div class="footer-link">No account? <a href="register.php">Register here</a></div>
    <div class="sec-badge">SSL · CSRF Protected · Rate Limited · Bcrypt Hashed</div>
  </div>
</div>
<script>
// Password toggle
document.getElementById('pwt').onclick = function(){
  const i = document.getElementById('password');
  const h = i.type === 'password';
  i.type = h ? 'text' : 'password';
  this.textContent = h ? 'hide' : 'show';
};

// Refresh CAPTCHA via AJAX
document.getElementById('rcap').onclick = async function(){
  try {
    const r = await fetch('captcha_refresh.php?csrf=<?= urlencode(csrf_token()) ?>');
    const d = await r.json();
    if (d.chars) {
      const rots = [-10,-5,0,6,-7,4];
      document.getElementById('cap').innerHTML = d.chars.map((c,i) =>
        `<span class="cc" style="--rot:rotate(${rots[i%6]}deg);animation-delay:${i*.07}s">${c}</span>`
      ).join('');
      const inp = document.getElementById('capInput');
      inp.value = '';
      inp.focus();
    }
  } catch(e) { console.error(e); }
};

// Particles
(function(){
  const c = document.getElementById('parts');
  for (let i = 0; i < 18; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.cssText = `left:${Math.random()*100}%;--dx:${Math.random()*60-30}px;`
      + `animation-duration:${8+Math.random()*12}s;animation-delay:${Math.random()*15}s`;
    c.appendChild(p);
  }
})();
</script>
</body>
</html>
