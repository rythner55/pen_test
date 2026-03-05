<?php
require_once '_init.php';
require_admin();

$db = getDB();
$users = $db->query(
    'SELECT u.id,u.username,u.email,u.role,u.created_at FROM users u ORDER BY u.id DESC'
)->fetch_all(MYSQLI_ASSOC);

$attempts24 = $db->query(
    "SELECT COUNT(*) FROM login_attempts WHERE attempted_at > NOW() - INTERVAL 24 HOUR"
)->fetch_row()[0] ?? 0;

$lockedIPs = $db->query(
    "SELECT ip_address,COUNT(*) as cnt FROM login_attempts
     WHERE attempted_at > NOW() - INTERVAL 15 MINUTE
     GROUP BY ip_address HAVING cnt >= " . MAX_ATTEMPTS
)->fetch_all(MYSQLI_ASSOC);

$adminName = htmlspecialchars($_SESSION['username']);


if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['toggle_role'])) {
    if (!csrf_verify()) die('Invalid CSRF');
    $uid = (int)$_POST['user_id'];
    if ($uid !== (int)$_SESSION['user_id']) {
        $st = $db->prepare("UPDATE users SET role=IF(role='admin','user','admin') WHERE id=?");
        $st->bind_param('i',$uid); $st->execute();
    }
    header('Location: admin_dashboard.php'); exit;
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_user'])) {
    if (!csrf_verify()) die('Invalid CSRF');
    $uid = (int)$_POST['user_id'];
    if ($uid !== (int)$_SESSION['user_id']) {
        $st = $db->prepare('DELETE FROM users WHERE id=?');
        $st->bind_param('i',$uid); $st->execute();
    }
    header('Location: admin_dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Admin — PenTest Portal</title>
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
  --accent:#ff6b35;
  --blue:#00e5ff;
  --text:#e6edf3;
  --muted:#7d8590;
  --error:#f85149;
  --green:#3fb950;
  --radius:6px;
}
body{
  background:var(--bg);
  color:var(--text);
  font-family:'JetBrains Mono',monospace;
  min-height:100vh;
}
body::before{
  content:'';
  position:fixed;
  inset:0;
  pointer-events:none;
  background:radial-gradient(ellipse 60% 50% at 80% 20%,rgba(255,107,53,.06),transparent 60%);
}
.sidebar{
  position:fixed;
  top:0;left:0;
  bottom:0;width:230px;
  background:var(--surface);
  border-right:1px solid var(--border);
  display:flex;
  flex-direction:column;
  z-index:100;
}
.s-logo{padding:1.5rem;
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
  background:var(--accent);
  border-radius:50%;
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
  font-family:'Syne',sans-serif;font-weight:800;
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
  background:rgba(255,107,53,.06);
}
.sf{
  padding:1rem 1.5rem;
  border-top:1px solid var(--border);
}
.up{
  display:flex;
  align-items:center;
  gap:.7rem;
}
.av{
  width:32px;h
  eight:32px;
  background:linear-gradient(135deg,var(--accent),#ff3333);
  border-radius:50%;
  display:grid;
  place-items:center;
  font-size:.75rem;
  font-weight:700;
  color:#fff;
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
  color:var(--accent);
  text-transform:uppercase;
  letter-spacing:.06em;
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
  color:var(--error);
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
  margin-bottom:2rem;padding-bottom:1rem;
  border-bottom:1px solid var(--border);
}
.pt{
  font-family:'Syne',sans-serif;font-size:1.4rem;
  font-weight:800}.pt span{color:var(--accent);
}
.ab{
  background:rgba(255,107,53,.15);
  border:1px solid rgba(255,107,53,.4);
  color:var(--accent);
  font-size:.62rem;
  padding:.3rem .8rem;
  letter-spacing:.1em;
  text-transform:uppercase;
  border-radius:20px;
}
.sg{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
  gap:1rem;
  margin-bottom:2rem;
}
.sc{
  background:var(--surface);
  border:1px solid var(--border);
  padding:1.25rem;
  position:relative;
  overflow:hidden;
  border-radius:var(--radius);
}
.sc::before{
  content:'';
  position:absolute;
  top:0;left:0;
  right:0;
  height:2px;
}
.sc.a::before{
  background:var(--blue);
}
.sc.b::before{
  background:var(--green);
}
.sc.c::before{
  background:var(--accent);
}
.sc.d::before{
  background:#e3b341
}
.sl{
  font-size:.6rem;
  letter-spacing:.1em;
  text-transform:uppercase;
  color:var(--muted);
  margin-bottom:.4rem;
}
.sv{
  font-family:'Syne',sans-serif;
  font-size:2rem;
  font-weight:800;
  line-height:1;
}
.sc.a .sv{
  color:var(--blue);
}
.sc.b .sv{
  color:var(--green);
}
.sc.c .sv{
  color:var(--accent);
}
.sc.d .sv{
  color:#e3b341
}
.ss{
  font-size:.62rem;
  color:var(--muted);
  margin-top:.35rem;
}
.panels{
  display:grid;
  grid-template-columns:2fr 1fr;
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
  font-size:.82rem;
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
table{
  width:100%;
  border-collapse:collapse;
  font-size:.72rem
}
thead th{
  text-align:left;
  font-size:.6rem;
  letter-spacing:.1em;
  text-transform:uppercase;
  color:var(--muted);
  padding:.6rem .75rem;
  border-bottom:1px solid var(--border)
}
tbody tr:hover{
  background:rgba(255,255,255,.02)
}
td{
  padding:.6rem .75rem;
  border-bottom:1px solid rgba(255,255,255,.04);
  vertical-align:middle
}
.badge{
  display:inline-block;
  font-size:.58rem;
  padding:.2rem .55rem;
  border-radius:20px;
  letter-spacing:.08em;text-transform:uppercase;font-weight:600;
}
.ba{
  background:rgba(255,107,53,.15);
  color:var(--accent);
  border:1px solid rgba(255,107,53,.3);
}
.bu{
  background:rgba(0,229,255,.1);
  color:var(--blue);
  border:1px solid rgba(0,229,255,.2);
}
.acts{
  display:flex;
  gap:.4rem;
}
.bs{
  background:none;
  border:1px solid var(--border);
  color:var(--muted);
  font-family:'JetBrains Mono',monospace;font-size:.6rem;
  padding:.28rem .6rem;
  cursor:pointer;
  transition:all .2s;
  border-radius:3px;
}
.bs.tg:hover{
  border-color:var(--blue);
  color:var(--blue);
}
.bs.dl:hover{
  border-color:var(--error);
  color:var(--error);
}
.bs:disabled{
  opacity:.3;
  cursor:not-allowed;
}
.lock-row{
  display:flex;
  justify-content:
    space-between;
    align-items:center;
  padding:.55rem 0;
  border-bottom:1px solid var(--border);
  font-size:.7rem;
}
.lock-row:last-child{
  border-bottom:none;
}
.lip{
  color:var(--error);
}.lct{
  font-size:.62rem;
  color:var(--muted);
}
.ok{
  color:var(--green);
  font-size:.72rem;
  padding:.5rem 0;
}
@media(max-width:900px){
  .panels{grid-template-columns:1fr}.sidebar{transform:translateX(-100%)}.main{margin-left:0};
  }
</style>
</head>
<body>
<aside class="sidebar">
  <div class="s-logo"><div class="li"><span>PT</span></div><div class="ln"><span>Pen</span>Test</div></div>
  <nav>
    <div class="ns">Main</div>
    <a href="dashboard.php" class="ni">⬡ &nbsp;Dashboard</a>
    <div class="ns">Admin</div>
    <a href="admin_dashboard.php" class="ni on">★ &nbsp;Admin Panel</a>
    <a href="#" class="ni">◈ &nbsp;System Logs</a>
    <a href="#" class="ni">◉ &nbsp;Settings</a>
  </nav>
  <div class="sf">
    <div class="up">
      <div class="av"><?= strtoupper(substr($adminName,0,1)) ?></div>
      <div class="ui"><div class="un"><?= $adminName ?></div><div class="ur">Administrator</div></div>
      <a href="logout.php" class="lb" title="Logout">⏻</a>
    </div>
  </div>
</aside>
<main class="main">
  <div class="tn">
    <div class="pt">Admin <span>Control Panel</span></div>
    <div class="ab">⚡ Admin Access</div>
  </div>
  <div class="sg">
    <div class="sc a"><div class="sl">Total Users</div><div class="sv"><?= count($users) ?></div><div class="ss">Registered accounts</div></div>
    <div class="sc b"><div class="sl">Admins</div><div class="sv"><?= count(array_filter($users,fn($u)=>$u['role']==='admin')) ?></div><div class="ss">Privileged accounts</div></div>
    <div class="sc c"><div class="sl">Attempts (24h)</div><div class="sv"><?= $attempts24 ?></div><div class="ss">Failed login tries</div></div>
    <div class="sc d"><div class="sl">Locked IPs</div><div class="sv"><?= count($lockedIPs) ?></div><div class="ss">Currently rate-limited</div></div>
  </div>
  <div class="panels">
    <div class="panel">
      <div class="ph">User Management</div>
      <table>
        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($users as $u): $self=($u['id']==$_SESSION['user_id']); ?>
        <tr>
          <td style="color:var(--muted)">#<?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['username']) ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="badge <?= $u['role']==='admin'?'ba':'bu' ?>"><?= $u['role'] ?></span></td>
          <td style="color:var(--muted)"><?= date('M d, Y',strtotime($u['created_at'])) ?></td>
          <td>
            <div class="acts">
              <form method="POST" style="display:inline" onsubmit="return confirm('Toggle this user\'s role?')">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <button type="submit" name="toggle_role" class="bs tg" <?= $self?'disabled':'' ?>>Toggle Role</button>
              </form>
              <form method="POST" style="display:inline" onsubmit="return confirm('Permanently delete this user?')">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"/>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                <button type="submit" name="delete_user" class="bs dl" <?= $self?'disabled':'' ?>>Delete</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="panel">
      <div class="ph">Locked IPs</div>
      <?php if(empty($lockedIPs)): ?>
        <div class="ok">✓ No IPs currently locked</div>
      <?php else: ?>
        <?php foreach($lockedIPs as $ip): ?>
        <div class="lock-row">
          <span class="lip"><?= htmlspecialchars($ip['ip_address']) ?></span>
          <span class="lct"><?= $ip['cnt'] ?> attempts</span>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</main>
</body>
</html>
