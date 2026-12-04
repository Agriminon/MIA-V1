<?php
// Connexion à MySQL et petites fonctions pour les requêtes.
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', config('db_hote'), config('db_nom'));
        $pdo = new PDO($dsn, config('db_user'), config('db_mdp'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

function requete(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function ligne(string $sql, array $params = []): ?array
{
    $r = requete($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function lignes(string $sql, array $params = []): array
{
    return requete($sql, $params)->fetchAll();
}

function valeur(string $sql, array $params = []): mixed
{
    $v = requete($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Insère une ligne et renvoie son id. */
function inserer(string $table, array $donnees): int
{
    $cols = array_keys($donnees);
    $sql = sprintf(
        'INSERT INTO `%s` (%s) VALUES (%s)',
        $table,
        implode(', ', array_map(fn($c) => "`$c`", $cols)),
        implode(', ', array_map(fn($c) => ":$c", $cols))
    );
    requete($sql, $donnees);
    return (int)db()->lastInsertId();
}

function mettre_a_jour(string $table, int $id, array $donnees): void
{
    if (!$donnees) return;
    $sets = implode(', ', array_map(fn($c) => "`$c` = :$c", array_keys($donnees)));
    $donnees['__id'] = $id;
    requete("UPDATE `$table` SET $sets WHERE id = :__id", $donnees);
}

function transaction(callable $fn): mixed
{
    $pdo = db();
    if ($pdo->inTransaction()) return $fn();   // déjà dans une transaction : elle englobe tout
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
