<?php
// helpers/error_handler.php

error_reporting(E_ALL);
ini_set('display_errors', 0); // PENTING: jangan tampilkan langsung

function app_error($title, $message, $debug = null) {
    $_SESSION['app_error'] = [
        'title'   => $title,
        'message' => $message,
        'debug'   => $debug
    ];
}
