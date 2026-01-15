<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$errors = [];
$success = '';

// Only attempt DB actions if config exists
$db_available = file_exists(__DIR__ . '/config.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
        $errors[] = 'Invalid CSRF token.';
    }
    if ($username === '') {
        $errors[] = 'Username is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (empty($errors)) {
        if (!$db_available) {
            $errors[] = 'Database configuration not found. Create `config.php` in the project root.';
        } else {
            require __DIR__ . '/config.php'; // expects $pdo
            // Check username uniqueness
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'Username is already taken.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
                $ins->execute([$username, $hash]);
                // Auto-login after registration
                $_SESSION['user_id'] = $pdo->lastInsertId();
                // Regenerate CSRF token after success
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register</title>
  <style>
    :root{--bg:#071023;--card:#071b23;--accent:#00c0ff}
    html,body{height:100%}
    body{
      font-family:Arial,Helvetica,sans-serif;
      margin:0;
      min-height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      background:
        radial-gradient(ellipse at 20% 10%, rgba(0, 200, 77, 0.02), transparent 18%);
        linear-gradient(180deg,#0b2c36 0%, #072a1b 100%);
      padding:1rem;
      color:#e6f7ff;
      background-attachment: fixed;
      overflow:hidden;
    }
    /* darker scanlines / static layer (stronger) */
    body::before{
      content:'';
      position:fixed;
      inset:0;
      z-index:0;
      pointer-events:none;
      background-image:
        repeating-linear-gradient(transparent, rgba(0,0,0,0.10) 2px, transparent 4px),
        repeating-linear-gradient(to bottom, rgba(0,0,0,0.14) 0, rgba(0,0,0,0.14) 1px, transparent 3px),
        radial-gradient(circle at 50% 10%, rgba(0,0,0,0.12), transparent 25%);
      mix-blend-mode:multiply;
      opacity:0.98;
      animation:tv-flicker 3.6s infinite;
      transform: translateZ(0);
      transition: opacity 200ms linear;
    }
    @keyframes tv-flicker {
      0%{opacity:0.99;filter:brightness(1)}
      20%{opacity:0.7;filter:brightness(0.9) contrast(1.08)}
      40%{opacity:0.45;filter:brightness(0.7) contrast(1.1)}
      60%{opacity:0.55;filter:brightness(0.8) contrast(1.05)}
      80%{opacity:0.75;filter:brightness(0.9) contrast(1.02)}
      100%{opacity:0.99;filter:brightness(1)}
    }
    .card{
      position:relative;
      z-index:2;
      background: linear-gradient(180deg, rgba(10,28,36,0.92), rgba(8,20,26,0.9));
      padding:2rem;
      border-radius:10px;
      box-shadow:0 8px 30px rgba(0,0,0,0.6), 0 0 40px rgba(0,160,200,0.06) inset;
      max-width:420px;
      width:100%;
      border: 1px solid rgba(255,255,255,0.03);
    }
    h1{margin-top:0;margin-bottom:1rem;font-size:1.25rem;color:#bfefff;text-align:center}
    label{display:block;margin:0.5rem 0}
    input[type="text"],input[type="password"]{
      width:100%;
      padding:0.5rem;
      margin-top:0.25rem;
      box-sizing:border-box;
      border:1px solid rgba(255,255,255,0.08);
      background:rgba(255,255,255,0.02);
      color:#dff7ff;
      border-radius:4px;
    }
    input::placeholder{color:rgba(255,255,255,0.4)}
    button{
      margin-top:1rem;
      padding:0.6rem 1rem;
      background:linear-gradient(90deg,var(--accent),#00a2d6);
      color:#012;
      border:none;
      border-radius:4px;
      cursor:pointer;
      font-weight:600;
    }
    .error{color:#ffb3b3;margin:0.5rem 0;text-align:center}
    .success{color:#b3ffb3;margin:0.5rem 0;text-align:center}
    .note{color:#ffb366;margin:0.5rem 0;text-align:center}
    .links{margin-top:0.75rem;font-size:0.9rem;text-align:center}
    .links a{color:var(--accent)}
    @media (max-width:420px){ .card{padding:1rem} h1{font-size:1.1rem} }

    /* Scene: enhanced glassmorphic panels + soft particles (slow, premium motion) */
    .scene{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}

    :root{--panel-blur:12px;--panel-radius:14px;--panel-border:rgba(255,255,255,0.04);--glass-shade:rgba(255,255,255,0.03);--particle:rgba(140,220,255,0.06);--bloom-color:rgba(60,160,180,0.08)}

    /* very slow ambient bloom behind panels */
    .scene::after{
      content:'';position:absolute;inset:-20% -10% auto -10%;height:60%;pointer-events:none;filter:blur(80px);background:radial-gradient(closest-side, var(--bloom-color), transparent 40%);opacity:0.35;animation:bloomSlow 28s ease-in-out infinite;mix-blend-mode:screen;z-index:0}

    .panel{
      position:absolute;
      border-radius:var(--panel-radius);
      backdrop-filter: blur(var(--panel-blur)) saturate(110%);
      -webkit-backdrop-filter: blur(var(--panel-blur)) saturate(110%);
      background: linear-gradient(135deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border:1px solid var(--panel-border);
      box-shadow:0 18px 60px rgba(2,10,20,0.5), inset 0 1px 0 rgba(255,255,255,0.02);
      transform-style:preserve-3d;
      transform:translate3d(var(--tx,0px),var(--ty,0px),0) translateZ(0);
      opacity:0.95;
      overflow:hidden;
      will-change:transform, opacity;
    }

    .panel::before{
      content:'';
      position:absolute;inset:0;
      background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.00));
      pointer-events:none;
      mix-blend-mode:overlay;
    }

    /* soft moving sheen across each panel for premium polish */
    .panel::after{
      content:'';position:absolute;inset:0;pointer-events:none;z-index:2;opacity:0.12;background:linear-gradient(90deg, rgba(255,255,255,0.00) 0%, rgba(255,255,255,0.04) 40%, rgba(255,255,255,0.00) 70%);transform:skewX(-18deg) translateX(-120%);filter:blur(6px);animation:sheen 16s linear infinite;
    }

    /* faint icons / content hint inside panels */
    .panel .hint{position:absolute;inset:14px;color:rgba(255,255,255,0.9);font-size:14px;opacity:0.06;filter:blur(0.6px)}

    /* very subtle drifting animation with depth + per-panel scale */
    @keyframes drift{
      0%{transform:translate3d(calc(var(--tx,0px) + var(--dx,0px)),calc(var(--ty,0px) + var(--dy,0px)),0) rotate(var(--r,0deg)) scale(calc(1 + var(--s,0))) }
      50%{transform:translate3d(calc(var(--tx,0px) + var(--dx2, -6px)),calc(var(--ty,0px) + var(--dy2,-8px)),0) rotate(calc(var(--r,0deg) + 1deg)) scale(calc(1 + var(--s,0.01))) }
      100%{transform:translate3d(calc(var(--tx,0px) + var(--dx,0px)),calc(var(--ty,0px) + var(--dy,0px)),0) rotate(var(--r,0deg)) scale(calc(1 + var(--s,0))) }
    }

    /* panel sizes and gentle stagger (same sizing but slower, smoother) */
    .panel.p1{width:360px;height:220px;left:8%;top:8%;--dx:0px;--dy:0px;--dx2:6px;--dy2:-6px;--r:-6deg;--s:0.006;animation:drift 22s ease-in-out -1s infinite}
    .panel.p2{width:280px;height:160px;right:6%;top:14%;--dx:0px;--dy:0px;--dx2:-6px;--dy2:8px;--r:8deg;--s:0.005;animation:drift 24s ease-in-out -3s infinite}
    .panel.p3{width:220px;height:140px;left:6%;top:34%;--dx:0px;--dy:0px;--dx2:4px;--dy2:-5px;--r:-4deg;--s:0.004;animation:drift 21s ease-in-out -2s infinite}
    .panel.p4{width:300px;height:180px;left:46%;top:10%;--dx:0px;--dy:0px;--dx2:-8px;--dy2:6px;--r:6deg;--s:0.006;animation:drift 26s ease-in-out -4s infinite}
    .panel.p5{width:220px;height:120px;right:22%;bottom:10%;--dx:0px;--dy:0px;--dx2:6px;--dy2:-6px;--r:6deg;--s:0.004;animation:drift 23s ease-in-out -5s infinite}
    .panel.p6{width:260px;height:150px;left:12%;bottom:18%;--dx:0px;--dy:0px;--dx2:-4px;--dy2:6px;--r:-10deg;--s:0.005;animation:drift 28s ease-in-out -6s infinite}
    .panel.p7{width:200px;height:120px;left:6%;top:50%;--dx:0px;--dy:0px;--dx2:6px;--dy2:4px;--r:2deg;--s:0.003;animation:drift 20s ease-in-out -2.5s infinite}
    .panel.p8{width:260px;height:160px;right:10%;bottom:36%;--dx:0px;--dy:0px;--dx2:-6px;--dy2:4px;--r:12deg;--s:0.006;animation:drift 25s ease-in-out -1.6s infinite}
    .panel.p9{width:200px;height:120px;left:40%;top:62%;--dx:0px;--dy:0px;--dx2:6px;--dy2:-4px;--r:-6deg;--s:0.004;animation:drift 22s ease-in-out -2.2s infinite}
    .panel.p10{width:180px;height:110px;right:40%;top:38%;--dx:0px;--dy:0px;--dx2:-6px;--dy2:4px;--r:-2deg;--s:0.003;animation:drift 29s ease-in-out -2.8s infinite}
    .panel.p11{width:220px;height:140px;bottom:6%;left:40%;--dx:0px;--dy:0px;--dx2:4px;--dy2:-6px;--r:4deg;--s:0.004;animation:drift 27s ease-in-out -3.2s infinite}
    .panel.p12{width:300px;height:170px;top:52%;right:58%;--dx:0px;--dy:0px;--dx2:6px;--dy2:-8px;--r:6deg;--s:0.007;animation:drift 30s ease-in-out -4.4s infinite}

    /* particles: add layered slow horizontal drift and size variety */
    .particles{position:absolute;inset:0;z-index:0;pointer-events:none;overflow:visible}
    .particle{position:absolute;border-radius:50%;background:var(--particle);box-shadow:0 0 18px rgba(100,220,255,0.06),0 0 6px rgba(100,220,255,0.04);opacity:0;transform:translate3d(0,0,0);animation:floatParticle 10s ease-in-out infinite}
    .particle.small{width:5px;height:5px}
    .particle.medium{width:8px;height:8px}
    .particle.large{width:14px;height:14px;opacity:0.04;filter:blur(2px);box-shadow:0 0 36px rgba(100,220,255,0.04)}
    .particle.p1{left:12%;top:24%;animation-delay:-1s}
    .particle.p2{left:34%;top:12%;animation-delay:-2s;transform:scale(1.2)}
    .particle.p3{left:60%;top:28%;animation-delay:-3s}
    .particle.p4{left:80%;top:48%;animation-delay:-4s;transform:scale(0.9)}
    .particle.p5{left:24%;top:68%;animation-delay:-5s}
    .particle.p6{left:52%;top:78%;animation-delay:-6s}
    .particle.p7{left:70%;top:18%;animation-delay:-6.5s}
    .particle.p8{left:48%;top:44%;animation-delay:-7.2s}

    @keyframes floatParticle{0%{opacity:0;transform:translate3d(0,0,0) scale(1)}20%{opacity:0.45;transform:translate3d(-6px,-6px,0) scale(1)}50%{opacity:0.22;transform:translate3d(0,-12px,0) scale(1.05)}80%{opacity:0.45;transform:translate3d(6px,-6px,0) scale(0.98)}100%{opacity:0;transform:translate3d(0,0,0) scale(1)} }

    @keyframes sheen{0%{transform:skewX(-18deg) translateX(-120%)}100%{transform:skewX(-18deg) translateX(120%)}}
    @keyframes bloomSlow{0%{opacity:0.28}50%{opacity:0.4}100%{opacity:0.28}}

    /* make sure login card stays above scene; refined UI */
    .card{
      z-index:12;
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      background:linear-gradient(180deg, rgba(9,22,28,0.96), rgba(7,16,20,0.92));
      border:1px solid rgba(255,255,255,0.04);
      padding:2.25rem;
      border-radius:12px;
      max-width:440px;
      width:100%;
      box-shadow:0 18px 50px rgba(2,6,10,0.6), inset 0 0 40px rgba(0,120,140,0.02);
      transition: transform 220ms cubic-bezier(.2,.9,.2,1), box-shadow 220ms ease;
    }

    .brand{display:flex;align-items:center;gap:12px;justify-content:center;margin-bottom:0.5rem}
    .brand .logo{width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg, rgba(0,192,220,0.14), rgba(0,120,160,0.06));display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,120,150,0.06) inset}
    .brand .logo svg{width:22px;height:22px;fill:rgba(255,255,255,0.9);opacity:0.98}
    .brand .brand-text{display:flex;flex-direction:column;text-align:left}
    .brand .brand-title{font-weight:700;color:#dff7ff;font-size:1rem}
    .brand .brand-sub{font-size:12px;color:rgba(255,255,255,0.55);margin-top:2px}

    h1{margin-top:0;margin-bottom:0.6rem;font-size:1.2rem;color:#bfefff;text-align:center}

    /* form field modern styles */
    .field{display:block;margin:0.6rem 0;position:relative}
    .field .label-text{display:block;color:rgba(255,255,255,0.78);font-size:13px;margin-bottom:6px}
    input[type="text"],input[type="password"]{
      width:100%;
      padding:0.65rem 0.75rem;
      box-sizing:border-box;
      border:1px solid rgba(255,255,255,0.06);
      background:linear-gradient(180deg, rgba(255,255,255,0.016), rgba(255,255,255,0.01));
      color:#e9fbff;
      border-radius:8px;
      transition: box-shadow 180ms ease, transform 180ms ease, border-color 180ms ease;
      outline:none;
    }
    input::placeholder{color:rgba(255,255,255,0.32)}

    input:focus{box-shadow:0 6px 30px rgba(0,160,200,0.06), 0 0 0 4px rgba(0,192,255,0.06);border-color:rgba(0,192,255,0.18)}
    input:focus-visible{outline:2px solid rgba(0,192,255,0.08)}

    button{margin-top:1rem;padding:0.8rem 1rem;background:linear-gradient(90deg,var(--accent),#0096c5);color:#012;border:none;border-radius:8px;cursor:pointer;font-weight:700;font-size:15px;box-shadow:0 10px 30px rgba(0,140,180,0.08);transition:transform 140ms ease, box-shadow 140ms ease}
    button:hover{transform:translateY(-2px);box-shadow:0 18px 50px rgba(0,140,180,0.12)}
    button:active{transform:translateY(0);box-shadow:0 8px 18px rgba(0,100,140,0.08)}

    .links{margin-top:0.9rem;font-size:13px;text-align:center}
    .links a{color:var(--accent);text-decoration:none}

    /* focus visible for accessibility */
    :focus{outline-offset:2px}

    /* subtle hover on card */
    .card:hover{transform:translateY(-4px)}

    /* accessibility: reduce motion - remove advanced effects */
    @media (prefers-reduced-motion: reduce){
      .panel, .particle, .scene::after, .panel::after, .card, button{animation: none !important;transition:none!important;transform:none!important}
      body::before{animation:none !important}
    }
  </style>
</head>
<body>
  <div class="scene" aria-hidden="true">
    <div class="panel p1"><div class="hint">Sales Chart</div></div>
    <div class="panel p2"><div class="hint">Invoice</div></div>
    <div class="panel p3"><div class="hint">TV</div></div>
    <div class="panel p4"><div class="hint">Payments</div></div>
    <div class="panel p5"><div class="hint">Inventory</div></div>
    <div class="panel p6"><div class="hint">Overview</div></div>
    <div class="panel p7"><div class="hint">Alerts</div></div>
    <div class="panel p8"><div class="hint">Stats</div></div>
    <div class="panel p9"><div class="hint">Orders</div></div>
    <div class="panel p10"><div class="hint">Devices</div></div>
    <div class="panel p11"><div class="hint">Customers</div></div>
    <div class="panel p12"><div class="hint">Reports</div></div>
    <div class="particles" aria-hidden="true">
      <div class="particle p1"></div>
      <div class="particle p2"></div>
      <div class="particle p3"></div>
      <div class="particle p4"></div>
      <div class="particle p5"></div>
      <div class="particle p6"></div>
      <div class="particle p7"></div>
      <div class="particle p8"></div>
    </div>
  </div>
  <main class="center">
    <div class="card" role="region" aria-labelledby="register-title">
      <div class="brand" aria-hidden="true">
        <div class="logo" aria-hidden="true">
          <!-- simple TV/shop SVG -->
          <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M3 5a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h7v1H6v2h12v-2h-4v-1h7a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H3zm2 3h14v6H5V8z"/></svg>
        </div>
        <div class="brand-text">
          <div class="brand-title">TV Shop Manager</div>
          <div class="brand-sub">Create your account</div>
        </div>
      </div>

      <h1 id="register-title">Register</h1>
      <?php if ($errors): ?>
        <?php foreach ($errors as $e): ?>
          <p class="error"><?php echo htmlspecialchars($e); ?></p>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if ($success): ?>
        <p class="success"><?php echo $success; ?></p>
      <?php endif; ?>

      <form action="register.php" method="post" aria-describedby="register-help">
        <label class="field"><span class="label-text">Username</span><input type="text" name="username" required autofocus autocomplete="username" placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"></label>
        <label class="field"><span class="label-text">Password</span><input type="password" name="password" required autocomplete="new-password" placeholder="••••••••"></label>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <button type="submit" class="primary">Register</button>
      </form>

      <p class="links">Already have an account? <a href="login.php">Sign in</a></p>
      <?php if (!$db_available): ?>
        <p class="note">Note: `config.php` not found. Create it so users are saved to the database.</p>
      <?php endif; ?>
    </div>
  </main>
  <script>
    // Gentle pointer parallax (very subtle; disabled with prefers-reduced-motion)
    (function(){
      if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      const scene = document.querySelector('.scene');
      const panels = Array.from(document.querySelectorAll('.panel'));
      let raf = null;
      window.addEventListener('pointermove', (e)=>{
        const w = window.innerWidth, h = window.innerHeight;
        const nx = (e.clientX - w/2)/w; // -0.5..0.5
        const ny = (e.clientY - h/2)/h;
        panels.forEach((p, i)=>{
          const depth = (i % 12) / 12; // 0..1
          const tx = (nx * (6 + depth * 12)).toFixed(2) + 'px';
          const ty = (ny * (4 + depth * 8)).toFixed(2) + 'px';
          p.style.setProperty('--tx', tx);
          p.style.setProperty('--ty', ty);
        });
      }, {passive:true});
      // idle breathing subtle nudge so things don't feel static
      let t = 0;
      function idle(){
        t += 0.0025;
        panels.forEach((p,i)=>{
          const depth = (i % 12) / 12;
          p.style.setProperty('--tx', (Math.sin(t*(1+depth))*(3+depth*6)).toFixed(2)+'px');
          p.style.setProperty('--ty', (Math.cos(t*(1+depth))*(2+depth*4)).toFixed(2)+'px');
        });
        raf = requestAnimationFrame(idle);
      }
      raf = requestAnimationFrame(idle);
    })();
  </script>
</body>
</html>