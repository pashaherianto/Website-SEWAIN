<?php
require __DIR__ . '/includes/bootstrap.php';
App\Auth::logout();
App\Helper::redirect('index.php');
