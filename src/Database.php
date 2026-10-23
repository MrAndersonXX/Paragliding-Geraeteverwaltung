<?php

namespace Glider;

class Database
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'db',
            (int) (getenv('DB_PORT') ?: 3306),
            getenv('DB_DATABASE') ?: 'glider_tracker'
        );

        // Beim Stack-Start ist die Datenbank oft noch einige Sekunden nicht erreichbar.
        $attempts = 15;
        while (true) {
            try {
                $pdo = new \PDO($dsn, (string) (getenv('DB_USERNAME') ?: 'glider'), (string) getenv('DB_PASSWORD'), [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                break;
            } catch (\PDOException $e) {
                if (--$attempts <= 0) {
                    throw $e;
                }
                sleep(2);
            }
        }

        self::createSchema($pdo);
        return self::$pdo = $pdo;
    }

    private static function createSchema(\PDO $pdo): void
    {
        // Listen mit id je Eintrag: ein Datensatz pro Zeile (JSON im Feld data).
        $pdo->exec('CREATE TABLE IF NOT EXISTS data_records (
            collection VARCHAR(100) NOT NULL,
            record_id BIGINT NOT NULL,
            position INT NOT NULL DEFAULT 0,
            data LONGTEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (collection, record_id),
            KEY idx_collection_position (collection, position)
        ) DEFAULT CHARSET=utf8mb4');

        // Einzelobjekte (z. B. Einstellungen) und leere Listen.
        $pdo->exec('CREATE TABLE IF NOT EXISTS data_objects (
            name VARCHAR(100) NOT NULL PRIMARY KEY,
            data LONGTEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) DEFAULT CHARSET=utf8mb4');
    }
}
