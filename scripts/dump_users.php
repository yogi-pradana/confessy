<?php
$db = new SQLite3(__DIR__ . '/../database/database.sqlite');
$res = $db->query('SELECT id,name,email,share_slug FROM users');
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
