<?php
require_once '_init.php';
require_login();
$username = htmlspecialchars($_SESSION['username']);
$role     = $_SESSION['role'];
$db       = getDB();
$total    = $db->query('SELECT COUNT(*) FROM users')->fetch_row()[0] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Dashboard — PenTest Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet"/>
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
  --green:#3fb950;
  --orange:#f0883e;
  --text:#e6edf3;
  --muted:#7d8590;
  --radius:6px;
}
body{
  background:var(--bg);
  color:var(--text);
  font-family:'JetBrains Mono',monospace;
  min-height:100vh;
}
.sidebar{
  position:fixed;
  top:0;left:0;
  bottom:0;
  width:230px;
  background:var(--surface);
  border-right:1px solid var(--border);
  display:flex;
  flex-direction:column;
  z-index:100;
}
.s-logo{
  padding:1.5rem;
  border-bottom:1px solid var(--border);
  display:flex;
  align-items:center;
  gap:.6rem;
}
.li{
  width:32px;
  height:32px;
  border:1.5px solid var(--accent);
  display:grid;
  place-items:center;
  position:relative;
  flex-shrink:0;
}
.li::before,.li::after{
  content:'';
  position:absolute;
  width:5px;
  height:5px;
  background:var(--accent);border-radius:50%;
}
.li::before{
  top:-2.5px;
  left:-2.5px;
}
.li::after{
  bottom:-2.5px;
  right:-2.5px;
}
.li span{
  font-size:.55rem;
  color:var(--accent);
  font-weight:700;
}
.ln{
  font-family:'Syne',sans-serif;
  font-weight:800;
  font-size:1rem;
}
.ln span{
  color:var(--accent);
}
nav{
  flex:1;
  padding:1rem 0;
}
.ns{
  font-size:.58rem;
  letter-spacing:.14em;
  text-transform:uppercase;
  color:var(--muted);
  padding:.6rem 1.5rem .3rem;
}
.ni{
  display:flex;
  align-items:center;
  gap:.7rem;
  padding:.6rem 1.5rem;
  font-size:.75rem;
  color:var(--muted);
  text-decoration:none;
  transition:all .2s;
  border-left:2px solid transparent;
}
.ni:hover{
  color:var(--text);
  background:rgba(255,255,255,.03);
}
.ni.on{
  color:var(--accent);
  border-left-color:var(--accent);
  background:rgba(0,229,255,.05);
}
.sf{
  padding:1rem 1.5rem;
  border-top:1px solid var(--border);
}
.up{
  display:flex;
  align-items:
  center;
  gap:.7rem;
}
.av{
  width:32px;
  height:32px;
  background:linear-gradient(135deg,var(--accent),#0080ff);
  border-radius:50%;
  display:grid;
  place-items:center;
  font-size:.75rem;
  font-weight:700;
  color:#060a0f;
  flex-shrink:0;
}
.ui{
  flex:1;
  min-width:0;
}
.un{
  font-size:.75rem;
  color:var(--text);
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}
.ur{
  font-size:.6rem;
  color:var(--muted);
  text-transform:uppercase;
  letter-spacing:.06em
}
.lb{
  background:none;
  border:none;
  color:var(--muted);
  cursor:pointer;
  font-size:.8rem;
  transition:color .2s;
}
.lb:hover{
  color:#f85149;
}
.main{
  margin-left:230px;
  min-height:100vh;
  padding:2rem;
}
.tn{
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:2rem;
  padding-bottom:1rem;
  border-bottom:1px solid var(--border);
}
.pt{
  font-family:'Syne',sans-serif;
  font-size:1.4rem;
  font-weight:800;
}
.pt span{
  color:var(--accent);
}
.rb{
  background:rgba(0,229,255,.1);
  border:1px solid rgba(0,229,255,.3);
  color:var(--accent);
  font-size:.62rem;
  padding:.3rem .7rem;
  letter-spacing:.1em;
  text-transform:uppercase;
  border-radius:20px;
}
.sg{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
  gap:1rem;
  margin-bottom:2rem;
}
.sc{
  background:var(--surface);
  border:1px solid var(--border);
  padding:1.25rem;
  position:relative;
  overflow:hidden;
  border-radius:var(--radius)
}
.sc::before{
  content:'';
  position:absolute;
  top:0;
  left:0;
  right:0;
  height:2px
}
.sc.a::before{
  background:var(--accent)
}
.sc.b::before{
  background:var(--green)
}
.sc.c::before{
  background:var(--orange)
}
.sl{
  font-size:.62rem;
  letter-spacing:.1em;
  text-transform:uppercase;
  color:var(--muted);
  margin-bottom:.5rem
}
.sv{
  font-family:'Syne',sans-serif;
  font-size:2rem;
  font-weight:800;
  line-height:1
}
.sc.a .sv{
  color:var(--accent)
}
.sc.b .sv{
  color:var(--green)
}
.sc.c .sv{
  color:var(--orange)
}
.ss{
  font-size:.65rem;
  color:var(--muted);
  margin-top:.4rem;
}
.panels{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:1rem;
}
.panel{
  background:var(--surface);
  border:1px solid var(--border);
  padding:1.5rem;
  border-radius:var(--radius);
}
.ph{
  font-family:'Syne',sans-serif;
  font-size:.85rem;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:.08em;
  margin-bottom:1.25rem;
  display:flex;
  align-items:center;
  gap:.5rem;
}
.ph::before{
  content:'';
  width:3px;
  height:14px;
  background:var(--accent);
  border-radius:2px;
}
.ir{
  display:flex;
  justify-content:space-between;
  padding:.6rem 0;
  border-bottom:1px solid var(--border);
  font-size:.73rem}
.ir:last-child{
  border-bottom:none;
}
.ik{
  color:var(--muted);
}
.iv{
  color:var(--text);
}
.iv.g{
  color:var(--green);
}
.iv.b{
  color:var(--accent);
}
.tip{
  display:flex;
  gap:.75rem;
  align-items:flex-start;
  padding:.7rem 0;
  border-bottom:1px solid var(--border);
  font-size:.7rem;
}
.tip:last-child{
  border-bottom:none;
}
.ti{
  color:var(--green);
  flex-shrink:0;
}
.tt{
  color:var(--muted);
  line-height:1.5;
}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="s-logo"><div class="li"><span>PT</span></div><div class="ln"><span>Pen</span>Test</div></div>
  <nav>
    <div class="ns">Main</div>
    <a href="dashboard.php" class="ni on">⬡ &nbsp;Dashboard</a>
    <a href="#" class="ni">◈ &nbsp;My Profile</a>
    <a href="#" class="ni">◉ &nbsp;Activity Log</a>
    <div class="ns">Tools</div>
    <a href="#" class="ni">◎ &nbsp;Scanner</a>
    <a href="#" class="ni">◇ &nbsp;Reports</a>
    <?php if($role==='admin'): ?>
    <div class="ns">Admin</div>
    <a href="admin_dashboard.php" class="ni">★ &nbsp;Admin Panel</a>
    <?php endif; ?>
  </nav>
  <div class="sf">
    <div class="up">
      <div class="av"><?= strtoupper(substr($username,0,1)) ?></div>
      <div class="ui"><div class="un"><?= $username ?></div><div class="ur"><?= $role ?></div></div>
      <a href="logout.php" class="lb" title="Logout">⏻</a>
    </div>
  </div>
</aside>
<main class="main">
  <div class="tn">
    <div class="pt">Welcome back, <span><?= $username ?></span></div>
    <div class="rb">● <?= $role ?> access</div>
  </div>
  <div class="sg">
    <div class="sc a"><div class="sl">Total Users</div><div class="sv"><?= $total ?></div><div class="ss">Registered accounts</div></div>
    <div class="sc b"><div class="sl">Session</div><div class="sv">●</div><div class="ss">Active &amp; Authenticated</div></div>
    <div class="sc c"><div class="sl">Security</div><div class="sv">A+</div><div class="ss">CSRF · Bcrypt · Rate-limit</div></div>
  </div>
  <div class="panels">
    <div class="panel">
      <div class="ph">Account Info</div>
      <div class="ir"><span class="ik">Username</span><span class="iv b"><?= $username ?></span></div>
      <div class="ir"><span class="ik">Role</span><span class="iv g"><?= $role ?></span></div>
      <div class="ir"><span class="ik">Session ID</span><span class="iv"><?= substr(session_id(),0,12) ?>…</span></div>
      <div class="ir"><span class="ik">IP Address</span><span class="iv"><?= htmlspecialchars($_SERVER['REMOTE_ADDR']??'N/A') ?></span></div>
      <div class="ir"><span class="ik">Login Time</span><span class="iv"><?= date('H:i:s') ?></span></div>
    </div>
    <div class="panel">
      <div class="ph">Security Tips</div>
      <div class="tip"><span class="ti">✓</span><span class="tt">Use a unique strong password for every account.</span></div>
      <div class="tip"><span class="ti">✓</span><span class="tt">Enable 2FA wherever possible.</span></div>
      <div class="tip"><span class="ti">✓</span><span class="tt">Never share credentials or session tokens.</span></div>
      <div class="tip"><span class="ti">✓</span><span class="tt">Always log out when using shared devices.</span></div>
      <div class="tip"><span class="ti">✓</span><span class="tt">Report suspicious activity to admin immediately.</span></div>
    </div>
  </div>
</main>
</body>
</html>
