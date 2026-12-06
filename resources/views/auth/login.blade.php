<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Koop FK</title>
<style>
:root {
  --teal-900: #064b50;
  --teal-800: #075f66;
  --teal-600: #067f85;
  --teal-700: #056a70;
  --yellow: #f8d008;
  --ink: #12282a;
  --muted: #667b7d;
  --line: #d9e8e8;
  --bg: #f1f7f7;
  --red: #c52d2d;
}
* { box-sizing: border-box; }
html, body { height: 100%; }
body {
  margin: 0; color: var(--ink); background: #fff;
  font: 15px/1.5 "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
}
button, input { font: inherit; }

.login-screen { min-height: 100vh; display: grid; grid-template-columns: 1.05fr 1fr; }

/* ---------- Left: brand panel ---------- */
.hero {
  position: relative; overflow: hidden; color: #fff;
  display: flex; flex-direction: column; justify-content: space-between;
  padding: 44px 52px;
  background: #075f66 url("{{ asset('images/Logo.jpg') }}") center / cover no-repeat;
}
.hero::before {
  content: ""; position: absolute; inset: 0;
  background: linear-gradient(180deg, rgba(6,75,80,.30) 0%, rgba(6,75,80,.55) 40%, rgba(5,60,65,.92) 100%);
}
.hero::after {
  content: ""; position: absolute; right: -140px; bottom: -140px; width: 420px; height: 420px;
  border-radius: 50%; border: 60px solid rgba(248,208,8,.16);
}
.hero > * { position: relative; z-index: 1; }
.hero-copy, .hero-brand { text-shadow: 0 1px 12px rgba(0,0,0,.35); }
.hero-brand { display: flex; align-items: center; gap: 12px; }
.hero-brand img { width: 50px; height: 50px; padding: 3px; border-radius: 12px; background: #fff; object-fit: contain; }
.hero-brand span { font-size: 21px; font-weight: 700; letter-spacing: .2px; }
.hero-copy { max-width: 480px; }
.eyebrow {
  display: inline-block; margin-bottom: 18px; padding: 5px 12px; border-radius: 999px;
  background: rgba(248,208,8,.18); color: var(--yellow);
  font-size: 12px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase;
}
.hero h2 { margin: 0 0 14px; font-size: 38px; line-height: 1.15; letter-spacing: -.8px; }
.hero p { margin: 0 0 28px; color: #d6efef; font-size: 16px; }
.points { margin: 0; padding: 0; list-style: none; display: grid; gap: 13px; }
.points li { display: flex; align-items: center; gap: 12px; color: #effafa; }
.points .tick {
  flex: none; width: 24px; height: 24px; display: grid; place-items: center;
  border-radius: 50%; background: var(--yellow); color: var(--teal-900);
}
.hero-foot { color: #a9dcdc; font-size: 13px; }

/* ---------- Right: form ---------- */
.form-side {
  display: flex; align-items: center; justify-content: center; padding: 40px 28px;
  background:
    radial-gradient(circle at 100% 0, rgba(6,127,133,.07), transparent 40%),
    var(--bg);
}
.panel { width: 100%; max-width: 410px; }
.card {
  padding: 40px 36px 34px; background: #fff; border: 1px solid var(--line);
  border-radius: 18px; box-shadow: 0 18px 50px rgba(7,95,102,.12);
}
.card-logo { display: flex; justify-content: center; margin-bottom: 18px; }
.card-logo img { width: 74px; height: 74px; object-fit: contain; }
.card h1 { margin: 0 0 6px; text-align: center; font-size: 25px; letter-spacing: -.4px; }
.card .sub { margin: 0 0 28px; text-align: center; color: var(--muted); font-size: 14px; }

.field { margin-bottom: 18px; }
.field label { display: block; margin-bottom: 7px; font-size: 13px; font-weight: 600; color: #2b4547; }
.input-wrap { position: relative; }
.input-wrap .icon {
  position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
  width: 18px; height: 18px; color: #7e9496; pointer-events: none;
}
.input-wrap input {
  width: 100%; height: 48px; padding: 0 44px 0 42px; color: var(--ink);
  background: #f8fbfb; border: 1.5px solid var(--line); border-radius: 10px; outline: none;
  transition: border-color .15s, box-shadow .15s, background .15s;
}
.input-wrap input::placeholder { color: #9ab0b1; }
.input-wrap input:focus { background: #fff; border-color: var(--teal-600); box-shadow: 0 0 0 4px rgba(6,127,133,.14); }
.input-wrap input.invalid { border-color: var(--red); box-shadow: 0 0 0 4px rgba(197,45,45,.10); }
.toggle {
  position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
  width: 36px; height: 36px; display: grid; place-items: center;
  border: 0; border-radius: 8px; background: transparent; color: #7e9496; cursor: pointer;
}
.toggle:hover { color: var(--teal-800); background: #eef6f6; }
.toggle svg { width: 19px; height: 19px; }
.error { min-height: 18px; margin-top: 6px; color: var(--red); font-size: 12.5px; }

.row { display: flex; align-items: center; justify-content: space-between; margin: 2px 0 22px; font-size: 13px; }
.remember { display: flex; align-items: center; gap: 8px; color: #3c5456; cursor: pointer; }
.remember input { width: 16px; height: 16px; accent-color: var(--teal-600); }
.forgot { color: var(--teal-600); font-weight: 600; text-decoration: none; }
.forgot:hover { text-decoration: underline; }

.submit {
  width: 100%; height: 48px; border: 0; border-radius: 10px; cursor: pointer;
  color: #fff; font-weight: 700; font-size: 15px; letter-spacing: .3px;
  background: linear-gradient(135deg, var(--teal-600), var(--teal-800));
  box-shadow: 0 8px 20px rgba(6,127,133,.28);
  transition: transform .12s, box-shadow .12s, filter .12s;
}
.submit:hover { filter: brightness(1.06); box-shadow: 0 10px 24px rgba(6,127,133,.36); }
.submit:active { transform: translateY(1px); }
.submit:focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }
.card-foot { margin-top: 24px; padding-top: 18px; border-top: 1px solid #eaf2f2; text-align: center; color: var(--muted); font-size: 12.5px; }
.legal { margin-top: 18px; text-align: center; color: #86999b; font-size: 12px; }

/* ---------- Responsive ---------- */
@media (max-width: 960px) {
  .login-screen { grid-template-columns: 1fr; }
  .hero { display: none; }
  .form-side { min-height: 100vh; background: linear-gradient(180deg, var(--teal-800) 0, var(--teal-800) 210px, var(--bg) 210px); align-items: flex-start; padding-top: 48px; }
  .card { padding: 32px 24px 28px; }
}
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>
</head>
<body>
<div class="login-screen">

  <section class="hero" aria-hidden="true">
    <div class="hero-copy">
      <span class="eyebrow">Faculty of Computing, UMPSA</span>
      <h2>Retail Store Inventory Management System</h2>
      <p>Keep the coop shelves stocked and organised, from the first delivery to the last sale.</p>
      <ul class="points">
        <li><span class="tick"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Record stock in and stock out</li>
        <li><span class="tick"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Spot low stock and expiry dates early</li>
        <li><span class="tick"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Manage products and suppliers in one place</li>
      </ul>
    </div>
    <div class="hero-foot">Universiti Malaysia Pahang Al-Sultan Abdullah</div>
  </section>

  <section class="form-side">
    <div class="panel">
      <div class="card">
        <h1>Welcome back</h1>
        <p class="sub">Log in to the Koop FK inventory system</p>

        <form id="loginForm" novalidate>
          <div class="field">
            <label for="username">Username</label>
            <div class="input-wrap">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
              <input id="username" name="username" autocomplete="username" placeholder="Enter your username">
            </div>
            <div class="error" id="userError"></div>
          </div>

          <div class="field">
            <label for="password">Password</label>
            <div class="input-wrap">
              <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password">
              <button class="toggle" type="button" id="togglePw" aria-label="Show password">
                <svg id="eyeOn" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg id="eyeOff" class="hidden" style="display:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
              </button>
            </div>
            <div class="error" id="pwError"></div>
          </div>

          <div class="row">
            <label class="remember"><input type="checkbox" id="remember"> Remember me</label>
            <a href="#" class="forgot">Forgot password?</a>
          </div>

          <button class="submit" type="submit">Log in</button>
        </form>

        <div class="card-foot">Koop FK · Faculty of Computing, UMPSA</div>
      </div>
      <div class="legal">&copy; 2026 Koop FK. All rights reserved.</div>
    </div>
  </section>

</div>
<script>
(function () {
  var form = document.getElementById("loginForm");
  var user = document.getElementById("username");
  var pw = document.getElementById("password");
  var userError = document.getElementById("userError");
  var pwError = document.getElementById("pwError");
  var eyeOn = document.getElementById("eyeOn");
  var eyeOff = document.getElementById("eyeOff");
  var toggle = document.getElementById("togglePw");

  try {
    var saved = localStorage.getItem("fk-koopRemember");
    if (saved) { user.value = saved; document.getElementById("remember").checked = true; }
  } catch (e) {}

  toggle.addEventListener("click", function () {
    var show = pw.type === "password";
    pw.type = show ? "text" : "password";
    eyeOn.style.display = show ? "none" : "";
    eyeOff.style.display = show ? "" : "none";
    toggle.setAttribute("aria-label", show ? "Hide password" : "Show password");
  });

  function check(input, errorBox, message) {
    var bad = !input.value.trim();
    input.classList.toggle("invalid", bad);
    errorBox.textContent = bad ? message : "";
    return !bad;
  }
  user.addEventListener("input", function () { if (user.classList.contains("invalid")) check(user, userError, "Please enter your username."); });
  pw.addEventListener("input", function () { if (pw.classList.contains("invalid")) check(pw, pwError, "Please enter your password."); });

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    var okUser = check(user, userError, "Please enter your username.");
    var okPw = check(pw, pwError, "Please enter your password.");
    if (!okUser) { user.focus(); return; }
    if (!okPw) { pw.focus(); return; }
    try {
      sessionStorage.setItem("fk-koopUser", user.value.trim());
      if (document.getElementById("remember").checked) localStorage.setItem("fk-koopRemember", user.value.trim());
      else localStorage.removeItem("fk-koopRemember");
    } catch (e) {}
    window.location.href = "{{ route('dashboard') }}";
  });
})();
</script>
</body>
</html>
