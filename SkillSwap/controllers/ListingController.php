<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function handleListings(): array
{
    return ["listings" => listingsFromFilters()];
}

function handleBrowse(): void
{
    $viewer = currentUser();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header("Content-Type: text/html; charset=UTF-8");
    render("listing-cards", ["listings" => listingsFromFilters(), "viewer" => $viewer]);
}

function handleGetListing(): array
{
    $listing = findAvailableListing(itemId($_GET["id"] ?? null));
    if (!$listing) {
        problem("Listing not found.", 404);
    }
    return ["listing" => $listing];
}

function handleMyListings(): array
{
    $user = requireRole("member");
    return ["listings" => findOwnedListings($user["id"])];
}

function handleSaveListing(): array
{
    $user = requireRole("member");
    $inputId = $_POST["id"] ?? "0";
    $id = itemId($inputId);
    if (!$id && $inputId !== "0" && $inputId !== "") {
        problem("Choose a valid listing.", 400);
    }
    $title = text($_POST["title"] ?? null);
    $category = text($_POST["category"] ?? null);
    $level = text($_POST["level"] ?? null);
    $description = text($_POST["description"] ?? null);
    $availability = text($_POST["availability"] ?? null);
    $details = [$title, $category, $level, $description, $availability];
    if ($title === "" || $description === "" || $availability === "") {
        problem("Please fill title, description and availability.", 400);
    }
    if (!in_array($category, SKILL_CATEGORIES, true) || !in_array($level, SKILL_LEVELS, true)) {
        problem("Please choose a category and level.", 400);
    }
    if (mb_strlen($title) > 150 || mb_strlen($availability) > 150) {
        problem("Title and availability must be at most 150 characters.", 400);
    }
    $price = parsePrice($_POST["price"] ?? null);
    if (array_key_exists("price", $_POST) && $price === null) {
        problem("Enter a price from 0 to 99,999,999.99 with up to two decimal places.", 400);
    }
    saveSkillListing($user["id"], $id, $details, $price);
    return [];
}

function handleDeleteListing(): array
{
    $user = requireRole("member");
    removeSkillListing(itemId($_POST["id"] ?? null), $user["id"]);
    return [];
}

function listingsFromFilters(): array
{
    $rating = filter_var($_GET["rating"] ?? 0, FILTER_VALIDATE_FLOAT);
    return searchListings(
        text($_GET["search"] ?? null),
        text($_GET["category"] ?? null),
        text($_GET["level"] ?? null),
        (float) $rating
    );
}
