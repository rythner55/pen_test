<?php
require_once '_init.php';

if (!empty($_SESSION['logged_in'])) { header('Location: dashboard.php'); exit; }

$errors  = [];
$success = false;

// Generate CAPTCHA only on GET. On POST, keep session value intact for verify_captcha().
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    generate_captcha();
}
$captcha = $_SESSION['captcha'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Invalid request token.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $cap      = $_POST['captcha'] ?? '';

        $captchaOk = verify_captcha($cap);
        if (!$captchaOk)                              { $errors[] = 'Verification code is incorrect.'; }
        if (strlen($username) < 3 || strlen($username) > 30) { $errors[] = 'Username must be 3–30 characters.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))       { $errors[] = 'Invalid email address.'; }
        if (!password_strong($password))              { $errors[] = 'Password needs 8+ chars, upper, lower, digit & symbol.'; }
        if ($password !== $confirm)                   { $errors[] = 'Passwords do not match.'; }

        if (empty($errors)) {
            $r = register_user($username, $email, $password);
            if ($r['ok']) { $success = true; }
            else          { $errors[] = $r['msg']; }
        }
        if (!$success) {
            generate_captcha(); // fresh captcha after any error
            $captcha = $_SESSION['captcha'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Register — PenTest Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#060a0f;--surface:#0d1117;--border:#1e2d3d;--accent:#3fb950;
  --accent2:#00e5ff;--text:#e6edf3;--muted:#7d8590;--error:#f85149;--radius:6px}
body{background:var(--bg);color:var(--text);font-family:'JetBrains Mono',monospace;
  min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;overflow-x:hidden}
body::before{content:'';position:fixed;inset:0;pointer-events:none;
  background:radial-gradient(ellipse 70% 50% at 30% 50%,rgba(63,185,80,.06),transparent 60%)}
.grid{position:fixed;inset:0;pointer-events:none;
  background-image:linear-gradient(rgba(63,185,80,.04) 1px,transparent 1px),
                   linear-gradient(90deg,rgba(63,185,80,.04) 1px,transparent 1px);
  background-size:32px 32px;animation:sg 25s linear infinite}
@keyframes sg{to{transform:translateY(32px)}}
.wrap{position:relative;width:100%;max-width:460px}
.card{background:var(--surface);border:1px solid var(--border);padding:2.5rem;
  position:relative;animation:fu .5s ease forwards;opacity:0}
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
.logo-text{font-family:'Syne',sans-serif;font-weight:800;font-size:1.1rem}
.logo-text span{color:var(--accent)}
h1{font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:.3rem}
.sub{font-size:.68rem;color:var(--muted);letter-spacing:.07em;margin-bottom:1.75rem}
.errors{background:rgba(248,81,73,.1);border:1px solid rgba(248,81,73,.4);
  border-left:3px solid var(--error);padding:.65rem .9rem;margin-bottom:1.2rem;list-style:none}
.errors li{color:var(--error);font-size:.7rem;margin-bottom:.25rem}
.errors li::before{content:'✖ '}
.success-box{background:rgba(63,185,80,.1);border:1px solid rgba(63,185,80,.4);
  border-left:3px solid var(--accent);padding:1.2rem;text-align:center}
.success-box p{color:var(--accent);font-size:.85rem;margin-bottom:.75rem}
.success-box a{color:var(--accent2);text-decoration:none;font-size:.75rem}
.field{margin-bottom:1rem}
label{display:block;font-size:.63rem;letter-spacing:.12em;text-transform:uppercase;
  color:var(--muted);margin-bottom:.4rem}
input[type=text],input[type=email],input[type=password]{
  width:100%;background:#0a0f15;border:1px solid var(--border);color:var(--text);
  font-family:'JetBrains Mono',monospace;font-size:.83rem;padding:.68rem 1rem;
  outline:none;transition:border-color .2s,box-shadow .2s;border-radius:var(--radius)}
input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(63,185,80,.12)}
input::placeholder{color:#2d3748}
.pw-wrap{position:relative}
.pw-wrap input{padding-right:60px}
.pw-toggle{position:absolute;right:10px;top:50%;transform:translateY(-50%);
  background:none;border:none;color:var(--muted);cursor:pointer;
  font-family:'JetBrains Mono',monospace;font-size:.63rem;letter-spacing:.06em;
  text-transform:uppercase;transition:color .2s}
.pw-toggle:hover{color:var(--accent)}
.bar{height:3px;background:var(--border);margin-top:.4rem;border-radius:2px;overflow:hidden}
.bar-fill{height:100%;width:0;transition:width .3s,background .3s;border-radius:2px}
.bar-txt{font-size:.6rem;color:var(--muted);margin-top:.25rem;letter-spacing:.05em}
.cap-box{background:#0a0f15;border:1px solid var(--border);padding:.55rem .9rem;
  display:flex;align-items:center;justify-content:space-between;margin-bottom:.6rem;border-radius:var(--radius)}
.cap-chars{display:flex;gap:.3rem}
.cc{font-family:'Syne',sans-serif;font-weight:800;font-size:1.2rem;color:var(--accent);
  text-shadow:0 0 8px rgba(63,185,80,.5);display:inline-block;
  animation:sc .4s ease forwards;opacity:0;transform:var(--rot,none)}
@keyframes sc{from{opacity:0;transform:var(--rot,none) translateY(-6px) scale(.85)}
               to{opacity:1;transform:var(--rot,none) scale(1)}}
.btn-ref{background:none;border:1px solid var(--border);color:var(--muted);
  cursor:pointer;font-family:'JetBrains Mono',monospace;font-size:.63rem;
  padding:.3rem .65rem;transition:all .2s;border-radius:var(--radius)}
.btn-ref:hover{border-color:var(--accent);color:var(--accent)}
.btn{width:100%;background:var(--accent);color:#060a0f;border:none;
  font-family:'Syne',sans-serif;font-weight:800;font-size:.85rem;letter-spacing:.1em;
  text-transform:uppercase;padding:.85rem;cursor:pointer;transition:all .2s;
  border-radius:var(--radius);margin-top:.5rem}
.btn:hover{box-shadow:0 0 20px rgba(63,185,80,.4)}
.btn:active{transform:scale(.99)}
.footer-link{text-align:center;margin-top:1.2rem;font-size:.7rem;color:var(--muted)}
.footer-link a{color:var(--accent2);text-decoration:none}
.footer-link a:hover{text-decoration:underline}
</style>
</head>
<body>
<div class="grid"></div>
<div class="wrap">
<div class="card">
  <div class="logo">
    <div class="logo-icon"><span>PT</span></div>
    <div class="logo-text"><span>Pen</span>Test</div>
  </div>
  <h1>Create Account</h1>
  <p class="sub">// Fill in your details to register</p>

  <?php if (!empty($errors)): ?>
  <ul class="errors"><?php foreach($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?></ul>
  <?php endif; ?>

  <?php if ($success): ?>
  <div class="success-box">
    <p>✓ Account created successfully!</p>
    <a href="login.php">→ Go to Login</a>
  </div>
  <?php else: ?>
  <form method="POST" action="register.php" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"/>
    <div class="field">
      <label>Username</label>
      <input type="text" name="username" placeholder="e.g. johndoe"
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" minlength="3" maxlength="30" required/>
    </div>
    <div class="field">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
    </div>
    <div class="field">
      <label>Password</label>
      <div class="pw-wrap">
        <input type="password" id="pw1" name="password" placeholder="Min 8 chars + upper/lower/digit/symbol" required/>
        <button type="button" class="pw-toggle" onclick="tpw('pw1',this)">show</button>
      </div>
      <div class="bar"><div class="bar-fill" id="bf"></div></div>
      <div class="bar-txt" id="bt">Enter a password</div>
    </div>
    <div class="field">
      <label>Confirm Password</label>
      <div class="pw-wrap">
        <input type="password" id="pw2" name="confirm_password" placeholder="Repeat your password" required/>
        <button type="button" class="pw-toggle" onclick="tpw('pw2',this)">show</button>
      </div>
    </div>
    <div class="field">
      <label>Verification Code</label>
      <div class="cap-box">
        <div class="cap-chars" id="rcap">
          <?php
          $rots=[-8,-4,0,5,8,-3];
          foreach(str_split($captcha) as $i=>$ch):
            $r=$rots[$i%count($rots)];
          ?><span class="cc" style="--rot:rotate(<?=$r?>deg);animation-delay:<?=($i*.06)?>s"><?=$ch?></span><?php endforeach;?>
        </div>
        <button type="button" class="btn-ref" id="rref">↻ New</button>
      </div>
      <input type="text" name="captcha" placeholder="Type the 6-character code"
             maxlength="6" autocomplete="off" required
             style="letter-spacing:.2em;text-transform:uppercase"/>
    </div>
    <button type="submit" class="btn">Create Account →</button>
  </form>
  <?php endif; ?>
  <div class="footer-link">Already have an account? <a href="login.php">Sign in</a></div>
</div>
</div>
<script>
function tpw(id,btn){
  const i=document.getElementById(id);
  const h=i.type==='password';
  i.type=h?'text':'password';btn.textContent=h?'hide':'show';
}
document.getElementById('pw1')?.addEventListener('input',function(){
  const pw=this.value,bf=document.getElementById('bf'),bt=document.getElementById('bt');
  let s=0;
  if(pw.length>=8)s++;if(/[A-Z]/.test(pw))s++;if(/[a-z]/.test(pw))s++;
  if(/[0-9]/.test(pw))s++;if(/[\W_]/.test(pw))s++;
  const c=['','#f85149','#f0883e','#e3b341','#3fb950','#58a6ff'];
  const l=['','Weak','Fair','Good','Strong','Excellent'];
  bf.style.width=(s/5*100)+'%';bf.style.background=c[s]||'';
  bt.textContent=l[s]||'';bt.style.color=c[s]||'var(--muted)';
});
document.getElementById('rref')?.addEventListener('click',async function(){
  const r=await fetch('captcha_refresh.php?csrf=<?= urlencode(csrf_token()) ?>');
  const d=await r.json();
  if(d.chars){
    const rots=[-8,-4,0,5,8,-3];
    document.getElementById('rcap').innerHTML=d.chars.map((c,i)=>
      `<span class="cc" style="--rot:rotate(${rots[i%6]}deg);animation-delay:${i*.06}s">${c}</span>`
    ).join('');
  }
});
</script>
</body>
</html>
