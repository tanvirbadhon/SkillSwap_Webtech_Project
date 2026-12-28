<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function database(): mysqli
{
    static $conn;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = mysqli_connect(
            getenv("SKILLSWAP_DB_HOST") ?: "127.0.0.1",
            getenv("SKILLSWAP_DB_USER") ?: "root",
            getenv("SKILLSWAP_DB_PASSWORD") ?: "",
            getenv("SKILLSWAP_DB_NAME") ?: "skillswap",
            (int) (getenv("SKILLSWAP_DB_PORT") ?: 3306)
        );
        mysqli_set_charset($conn, "utf8mb4");
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        problem("The database is temporarily unavailable.", 503);
    }
    return $conn;
}

function dbQuery(string $sql, array $params = []): mysqli_result|bool
{
    return mysqli_execute_query(database(), $sql, $params);
}

function dbRow(string $sql, array $params = []): ?array
{
    return mysqli_fetch_assoc(dbQuery($sql, $params));
}

function dbRows(string $sql, array $params = []): array
{
    return mysqli_fetch_all(dbQuery($sql, $params), MYSQLI_ASSOC);
}
