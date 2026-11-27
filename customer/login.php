<?php
require_once __DIR__ . '/../config/config.php';
if (current_user()) redirect('../admin/dashboard.php');
if (current_customer()) redirect('profil.php');
redirect('../login.php');
