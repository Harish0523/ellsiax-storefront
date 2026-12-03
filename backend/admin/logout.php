<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Session;

Session::start('admin');
Session::destroy();
header('Location: /admin/login.php');
exit;
