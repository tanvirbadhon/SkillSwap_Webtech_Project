<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function findAccountIdentity(int $id): ?array
{
    return dbRow("SELECT id, name, role, is_suspended, session_version FROM users WHERE id=?", [$id]);
}

function findAccountProfile(int $id): ?array
{
    return dbRow("SELECT id, name, email, bio, photo, offered, wanted, role FROM users WHERE id=?", [$id]);
}

function authenticateAccount(string $email, string $password): array
{
    $account = dbRow(
        "SELECT id, password, role, is_suspended, session_version FROM users WHERE email=?",
        [$email]
    );
    if (!$account) {
        problem("Wrong email or password.", 401);
    }

    $stored = $account["password"];
    $hashed = password_get_info($stored)["algo"] !== null;
    $matches = $hashed ? password_verify($password, $stored)
        : $account["role"] === "member" && hash_equals($stored, $password);
    if (!$matches) {
        problem("Wrong email or password.", 401);
    }
    if ($account["is_suspended"]) {
        problem("This account is suspended.", 403);
    }

    if (!$hashed) {
        dbQuery(
            "UPDATE users SET password=? WHERE id=? AND password=? AND session_version=?",
            [password_hash($password, PASSWORD_ARGON2ID), $account["id"], $stored, $account["session_version"]]
        );
        if (mysqli_affected_rows(database()) !== 1) {
            problem("Please try signing in again.", 409);
        }
    }
    return $account;
}

function registerAccount(string $name, string $email, string $password): array
{
    try {
        dbQuery(
            "INSERT INTO users (name, email, password, bio, photo) VALUES (?, ?, ?, '', '')",
            [$name, $email, password_hash($password, PASSWORD_ARGON2ID)]
        );
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            problem("An account with this email already exists.", 409);
        }
        throw $error;
    }
    return ["id" => mysqli_insert_id(database()), "role" => "member", "session_version" => 0];
}

function resetMemberPassword(string $email, string $password): void
{
    dbQuery(
        "UPDATE users SET password=?, session_version=session_version+1
         WHERE email=? AND role='member' AND is_suspended=0",
        [password_hash($password, PASSWORD_ARGON2ID), $email]
    );
    if (mysqli_affected_rows(database()) !== 1) {
        problem("Password reset is unavailable for this account.", 404);
    }
}

function saveAccountProfile(int $id, array $values): array
{
    dbQuery("UPDATE users SET name=?, bio=?, offered=?, wanted=?, photo=? WHERE id=?", [...$values, $id]);
    return findAccountProfile($id) ?? [];
}
