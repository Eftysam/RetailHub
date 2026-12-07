<?php
/**
 * RetailHub - Central Bootstrap
 * Loads configuration, PDO connection, and core helpers in one include.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
