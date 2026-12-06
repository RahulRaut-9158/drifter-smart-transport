<?php
require_once __DIR__ . '/config.php';
$qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: ' . BASE . '/front/signup.php' . $qs);
exit;
