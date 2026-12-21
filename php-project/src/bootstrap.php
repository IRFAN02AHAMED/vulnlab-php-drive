<?php

require __DIR__ . '/../vendor/autoload.php';

error_reporting(E_ALL);
ini_set('display_errors', '1');

foreach ([MiniDrive\Config::uploadDir(), dirname(MiniDrive\Config::dbPath())] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}
