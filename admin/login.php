<?php
require_once __DIR__ . '/../includes/helpers.php';
// Issue #4: Secure cookie params before session_start
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
// Issue #17: Security headers
send_security_headers();
if (!empty($_SESSION['admin_user_id'])) { header('Location: /admin/dashboard.php'); exit; }
?><!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Admin Login</title><link rel="stylesheet" href="/assets/css/style.css"></head><body>
<div class="auth-shell"><h1>Admin Login</h1><form id="loginForm"><label>Username<input name="username" required></label><label>Password<input name="password" type="password" required></label><button type="submit" class="btn">Login</button><div id="error" class="error"></div></form></div>
<script>
document.getElementById('loginForm').addEventListener('submit', async (e)=>{e.preventDefault(); const form = new FormData(e.target); const body = {username: form.get('username'), password: form.get('password')}; const res = await fetch('/api/admin/login.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)}); const data=await res.json(); if(data.success){location.href='/admin/dashboard.php';} else {document.getElementById('error').textContent=data.error||'Login failed';}});
</script></body></html>
