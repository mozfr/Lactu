<?php

require_once __DIR__.'/../../app/app.php';

$_SESSION = [];
session_destroy();

header('Location: login.php');
die();
