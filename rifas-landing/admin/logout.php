<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/functions.php';

unset($_SESSION['hub_admin_id']);
session_regenerate_id(true);
redirect('login.php');
