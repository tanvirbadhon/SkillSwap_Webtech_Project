<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . "/../models/db.php";
require_once __DIR__ . "/../models/AccountModel.php";
require_once __DIR__ . "/../models/ListingModel.php";
require_once __DIR__ . "/../models/BookingModel.php";
require_once __DIR__ . "/../models/PaymentModel.php";
require_once __DIR__ . "/../models/AdminModel.php";

require_once __DIR__ . "/AuthController.php";
require_once __DIR__ . "/ListingController.php";
require_once __DIR__ . "/BookingController.php";
require_once __DIR__ . "/PaymentController.php";
require_once __DIR__ . "/AdminController.php";
require_once __DIR__ . "/PageController.php";
require_once __DIR__ . "/ApiController.php";

function problem(string $message, int $status): never
{
    throw new DomainException($message, $status);
}

function startSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name("SkillSwapSession");
        session_start([
            "use_strict_mode" => 1,
            "cookie_httponly" => true,
            "cookie_samesite" => "Lax",
            "cookie_secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        ]);
    }
}

function currentUser(): ?array
{
    if (!isset($_COOKIE["SkillSwapSession"]) && session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    startSession();
    if (empty($_SESSION["id"])) {
        return null;
    }

    $account = findAccountIdentity((int) $_SESSION["id"]);
    if (!$account || $account["is_suspended"]
        || (int) $account["session_version"] !== ($_SESSION["session_version"] ?? 0)
        || $account["role"] !== ($_SESSION["role"] ?? "member")) {
        $_SESSION = [];
        return null;
    }

    return ["id" => (int) $account["id"], "name" => $account["name"], "role" => $account["role"]];
}

function requireRole(string $role): array
{
    $user = currentUser();
    if (!$user) {
        problem("Please sign in first.", 401);
    }
    if ($user["role"] !== $role) {
        problem("This action requires " . ($role === "admin" ? "an admin" : "a member") . " account.", 403);
    }
    return $user;
}

function signIn(array $account): void
{
    startSession();
    if (!session_regenerate_id(true)) {
        problem("Could not start your session. Please try again.", 500);
    }
    $_SESSION = [
        "id" => (int) $account["id"],
        "role" => $account["role"],
        "session_version" => (int) $account["session_version"],
    ];
}

function sessionToken(string $name): string
{
    return $_SESSION[$name] ??= bin2hex(random_bytes(32));
}

function requireToken(string $name, mixed $value): void
{
    if (!is_string($value) || !isset($_SESSION[$name]) || !hash_equals($_SESSION[$name], $value)) {
        problem("Reload the page to continue.", 403);
    }
}

function text(mixed $value): string
{
    return is_string($value) ? trim($value) : "";
}

function itemId(mixed $value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;
}

function parsePrice(mixed $value): ?string
{
    $value = text($value);
    if (str_starts_with($value, ".")) {
        $value = "0" . $value;
    }
    if (!preg_match('/\A([0-9]{1,8})(?:\.([0-9]{1,2}))?\z/', $value, $parts)) {
        return null;
    }
    return (int) $parts[1] . "." . str_pad($parts[2] ?? "", 2, "0");
}

function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function assetUrl(string $file): string
{
    $path = "assets/" . $file;
    return $path . "?v=" . filemtime(__DIR__ . "/../" . $path);
}

function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . "/../views/$template.php";
}

function json(array $data, int $status = 200): void
{
    http_response_code($status);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
}

function redirect(string $location): never
{
    header("Location: " . $location);
    exit;
}

function showPage(mixed $page): void
{
    try {
        renderPage($page);
    } catch (DomainException $error) {
        http_response_code($error->getCode());
        render("layout", ["view" => "error", "title" => "SkillSwap", "message" => $error->getMessage()]);
    } catch (Throwable $error) {
        error_log((string) $error);
        http_response_code(500);
        render("layout", ["view" => "error", "title" => "SkillSwap", "message" => "Could not load this page."]);
    }
}
