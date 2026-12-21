<?php

namespace MiniDrive;

class Database
{
    public static function connect()
    {
        static $pdo;
        if ($pdo === null) {
            $pdo = new \PDO('sqlite:' . Config::dbPath());
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec('CREATE TABLE IF NOT EXISTS files (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                original_name TEXT NOT NULL,
                size INTEGER,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )');
        }
        return $pdo;
    }
}
