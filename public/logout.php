<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Src\Core\Auth;

Auth::logout();

header('Location: index.php');
exit;
