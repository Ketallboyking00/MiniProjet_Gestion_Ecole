<?php
// =====================================================================
//  Initialisation commune à toutes les pages
// =====================================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/configuration.php';
require_once __DIR__ . '/icons.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
