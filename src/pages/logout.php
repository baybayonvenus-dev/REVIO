<?php
// POST only (CSRF-checked in the front controller).
if (!is_post()) redirect('/');
if ($user['role'] === 'admin') audit('Signed out');
logout_user();
redirect($user['role'] === 'admin' ? '/admin/login' : '/login');
