<?php
require __DIR__ . '/../inc/bootstrap.php';
$qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
go('profil.php' . $qs);
