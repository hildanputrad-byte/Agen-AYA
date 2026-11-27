<?php
require_once __DIR__ . '/../config/config.php';
require_customer('login.php');
redirect('profil.php?tab=wishlist');
