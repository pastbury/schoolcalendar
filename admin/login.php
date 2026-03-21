<?php
require_once __DIR__ . '/../includes/helpers.php';
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
send_security_headers();
if (!empty($_SESSION['admin_user_id'])) { header('Location: /admin/dashboard.php'); exit; }
?><!doctype html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login · School Calendar</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>body{font-family:'Plus Jakarta Sans',sans-serif;}</style>
</head>
<body class="h-full bg-slate-50 flex items-center justify-center p-4">
  <div class="w-full max-w-sm">
    <div class="text-center mb-8">
      <div class="inline-flex items-center justify-center w-12 h-12 bg-indigo-600 rounded-2xl mb-4 shadow-lg">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      </div>
      <h1 class="text-2xl font-bold text-slate-900">School Calendar</h1>
      <p class="text-sm text-slate-500 mt-1">Admin access</p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
      <form id="loginForm" class="space-y-5">
        <div>
          <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Username</label>
          <input name="username" required autocomplete="username"
            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Password</label>
          <input name="password" type="password" required autocomplete="current-password"
            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all">
        </div>
        <div id="error" class="hidden text-sm text-red-600 bg-red-50 border border-red-200 rounded-xl px-4 py-3"></div>
        <button type="submit"
          class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md transition-colors">
          Sign in
        </button>
      </form>
    </div>
    <p class="text-center mt-6 text-sm text-slate-400">
      <a href="/index.php" class="text-indigo-600 hover:underline font-medium">← Back to calendar</a>
    </p>
  </div>
  <script>
  document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const errEl = document.getElementById('error');
    errEl.classList.add('hidden');
    const btn = e.target.querySelector('button[type=submit]');
    btn.disabled = true; btn.textContent = 'Signing in…';
    const form = new FormData(e.target);
    const body = {username: form.get('username'), password: form.get('password')};
    try {
      const res = await fetch('/api/admin/login.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body)});
      const data = await res.json();
      if (data.success) { location.href = '/admin/dashboard.php'; }
      else { errEl.textContent = data.error || 'Login failed'; errEl.classList.remove('hidden'); }
    } catch { errEl.textContent = 'Network error. Please try again.'; errEl.classList.remove('hidden'); }
    btn.disabled = false; btn.textContent = 'Sign in';
  });
  </script>
</body>
</html>
