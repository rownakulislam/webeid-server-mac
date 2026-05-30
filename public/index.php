<?php
header("Content-Type: text/html; charset=utf-8");
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
$confArr = require __DIR__ . '/../src/app.conf.php';
$config  = Config::fromArray($confArr)->overrideFromEnv();
$router  = new Router($config);
$router->init();
