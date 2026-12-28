<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function handleLogin(): array
{
    $email = strtolower(text($_POST["email"] ?? null));
    $password = $_POST["password"] ?? null;
    if ($email === "" || !is_string($password) || $password === "") {
        problem("Please fill both fields.", 400);
    }
    $account = authenticateAccount($email, $password);
    signIn($account);
    return ["role" => $account["role"]];
}

function handleSignup(): array
{
    $name = text($_POST["name"] ?? null);
    $email = strtolower(text($_POST["email"] ?? null));
    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        problem("Enter your name and a valid email.", 400);
    }

    $account = registerAccount($name, $email, readNewPassword());
    signIn($account);
    return [];
}

function handleReset(): array
{
    $email = strtolower(text($_POST["email"] ?? null));
    if ($email === "") {
        problem("Enter your account email.", 400);
    }
    resetMemberPassword($email, readNewPassword());
    return [];
}

function handleCurrentUser(): array
{
    $account = currentUser();
    if (!$account) {
        return ["user" => null];
    }
    $user = findAccountProfile($account["id"]);
    if (!$user) {
        problem("Could not load your account.", 404);
    }
    $token = $account["role"] === "admin" ? "admin_token" : "payment_token";
    $user[$token] = sessionToken($token);
    return ["user" => $user];
}

function handleSaveProfile(): array
{
    $user = requireRole("member");
    $name = text($_POST["name"] ?? null);
    $photo = $_POST["photo"] ?? "";
    if ($name === "") {
        problem("Please enter your name.", 400);
    }
    if (!is_string($photo) || ($photo !== "" && !str_starts_with($photo, "data:image/"))) {
        problem("Please choose an image file.", 400);
    }
    if (strlen($photo) > 210000) {
        problem("Photo is too big. Choose an image under 150 KB.", 400);
    }
    return ["user" => saveAccountProfile($user["id"], [
        $name, text($_POST["bio"] ?? null), text($_POST["offered"] ?? null),
        text($_POST["wanted"] ?? null), $photo,
    ])];
}

function handleLogout(): array
{
    startSession();
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    unset($cookie["lifetime"]);
    setcookie(session_name(), "", ["expires" => time() - 3600, ...$cookie]);
    session_destroy();
    return [];
}

function readNewPassword(): string
{
    $password = $_POST["password"] ?? null;
    if (!is_string($password) || strlen($password) < 6) {
        problem("Password must be at least 6 characters.", 400);
    }
    if ($password !== ($_POST["confirm"] ?? null)) {
        problem("Passwords do not match.", 400);
    }
    return $password;
}
