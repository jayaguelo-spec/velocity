<?php
/**
 * config/db.php — kept only so older pages can still write
 *
 *     require_once 'config/db.php';
 *
 * The real connection, installer and error handling now live in php/db.php,
 * which reads its credentials from the config file outside the web root.
 */

require_once dirname(__DIR__) . '/php/db.php';
