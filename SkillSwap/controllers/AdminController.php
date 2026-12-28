<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function handleAdminData(): array
{
    requireRole("admin");
    session_write_close();
    $name = text($_GET["section"] ?? "members");
    $page = max(1, min(itemId($_GET["page"] ?? null), 100000));
    return getAdminSection($name, $page);
}

function handleAdminAction(): array
{
    $admin = requireRole("admin");
    requireToken("admin_token", $_POST["token"] ?? null);
    $id = itemId($_POST["id"] ?? null);
    $action = text($_POST["action"] ?? null);
    if (!$id) {
        problem("Choose a valid item.", 400);
    }

    switch ($action) {
        case "suspend":
        case "restore":
            setMemberSuspended($id, $action === "suspend" ? 1 : 0);
            break;
        case "removeListing":
            removeSkillListing($id);
            break;
        case "removeReview":
            removeAdminReview($id);
            break;
        case "verifyPayment":
        case "rejectPayment":
            $decision = $action === "verifyPayment" ? "verified" : "rejected";
            reviewPayment($id, $admin["id"], $decision);
            break;
        default:
            problem("Choose a valid moderation action.", 400);
    }
    return [];
}
