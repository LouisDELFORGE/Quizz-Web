
<?php
$db = new PDO('sqlite:' . dirname(__DIR__) . '/database.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
?>