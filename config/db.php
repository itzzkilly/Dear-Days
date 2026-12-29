<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'dear_days';
const DB_CREATE_DATABASE = true;

function db(): mysqli
{
    static $connection;
    if ($connection instanceof mysqli) {
        return $connection;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS);
    $connection->set_charset('utf8mb4');
    if (DB_CREATE_DATABASE) {
        $connection->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $connection->select_db(DB_NAME);

    $schema = file_get_contents(__DIR__ . '/../sql/schema.sql');
    if (is_string($schema) && $schema !== '') {
        $connection->multi_query($schema);
        do {
            if ($result = $connection->store_result()) {
                $result->free();
            }
        } while ($connection->more_results() && $connection->next_result());
        while ($connection->more_results()) {
            $connection->next_result();
        }
    }

    return $connection;
}
