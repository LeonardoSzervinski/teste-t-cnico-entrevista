<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    public const ARQUIVO = __DIR__ . '/../storage/parcelamentos.sqlite';

    public static function conectar(): PDO
    {
        $pdo = new PDO('sqlite:' . self::ARQUIVO);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }
}
