<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function renderPage(mixed $page): void
{
    $pages = [
        "browse" => ["Browse skills", "browse", null],
        "login" => ["Sign in", "auth", null],
        "signup" => ["Create an account", "auth", null],
        "reset" => ["Reset password", "auth", null],
        "dashboard" => ["Dashboard", "dashboard", "member"],
        "myskills" => ["My skills", "myskills", "member"],
        "profile" => ["My profile", "profile", "member"],
        "book" => ["Request a session", "book", "member"],
        "admin" => ["Admin dashboard", "admin", "admin"],
        "payment" => ["Payment checkout", "payment", "member"],
    ];

    if (!is_string($page) || !isset($pages[$page])) {
        problem("Page not found.", 404);
    }

    [$title, $script, $role] = $pages[$page];
    $user = currentUser();

    if ($role && !$user) {
        redirect("index.php?page=login");
    }
    if ($role && $role !== $user["role"]) {
        redirect("index.php?page=" . ($user["role"] === "admin" ? "admin" : "dashboard"));
    }

    $data = ["view" => $page, "title" => $title, "script" => $script, "user" => $user];
    if ($page === "admin") {
        $data["user"]["admin_token"] = sessionToken("admin_token");
    } elseif ($page === "profile") {
        $data["user"] = findAccountProfile($user["id"]) ?? $user;
    } elseif ($page === "book") {
        $id = itemId($_GET["id"] ?? null);
        $listing = $id ? findAvailableListing($id) : null;
        $data["listing"] = $listing && (int) $listing["owner_id"] !== $user["id"] ? $listing : null;
    } elseif ($page === "payment") {
        $booking = findPaymentCheckout(itemId($_GET["session"] ?? null), $user["id"]);
        if (!$booking) {
            problem("Booking not found.", 404);
        }
        $data["booking"] = $booking;
        $data["token"] = sessionToken("payment_token");
    }
    header("Cache-Control: no-store");
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    render("layout", $data);
}
