<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function handleMySessions(): array
{
    $user = requireRole("member");
    session_write_close();
    return getMemberDashboard($user["id"]);
}

function handleBookSession(): array
{
    $user = requireRole("member");
    $id = itemId($_POST["listing_id"] ?? null);
    $date = text($_POST["date"] ?? null);
    $time = text($_POST["time"] ?? null);
    $quote = parsePrice($_POST["quoted_price"] ?? "0");
    if (!$id || $quote === null) {
        problem("Please choose a skill and confirm its price.", 400);
    }
    if (!preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts)
        || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        || !preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?\z/', $time)) {
        problem("Please choose a valid date and time.", 400);
    }
    if (strtotime("$date $time") <= time()) {
        problem("Please choose a time in the future.", 400);
    }
    requestBooking($id, $user["id"], $date, $time, text($_POST["note"] ?? null), $quote);
    return [];
}

function handleChangeStatus(): array
{
    $user = requireRole("member");
    $id = itemId($_POST["id"] ?? null);
    if (!$id) {
        problem("Choose a valid session.", 400);
    }
    updateBookingStatus($id, $user["id"], text($_POST["status"] ?? null));
    return [];
}

function handleAddReview(): array
{
    $user = requireRole("member");
    $id = itemId($_POST["session_id"] ?? null);
    $rating = itemId($_POST["rating"] ?? null);
    if (!$id || $rating < 1 || $rating > 5) {
        problem("Please choose a session and rating.", 400);
    }
    saveBookingReview($id, $user["id"], $rating, text($_POST["comment"] ?? null));
    return [];
}
