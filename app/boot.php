<?php
declare(strict_types=1);

require_once __DIR__ . '/Core/helpers.php';

use App\Config\Config;
Config::loadEnv(__DIR__ . '/../.env');
session_start();
