<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function getAdminSection(string $name, int $page): array
{
    $queries = [
        "members" => "SELECT id,name,email,role,is_suspended FROM users ORDER BY id DESC",
        "listings" => "SELECT listings.id,title,category,description,users.name AS owner_name
                       FROM listings JOIN users ON users.id=listings.owner_id ORDER BY listings.id DESC",
        "reviews" => "SELECT reviews.id,sessions.listing_title,reviewer.name AS reviewer_name,reviews.rating,reviews.comment
                      FROM reviews JOIN sessions ON sessions.id=reviews.session_id
                      JOIN users AS reviewer ON reviewer.id=reviews.reviewer_id
                      WHERE reviews.is_removed=0 ORDER BY reviews.id DESC",
        "payments" => "SELECT payments.id,payments.amount,payments.method,payments.reference,payments.status,
                              payments.created_at,sessions.listing_title,learner.name AS learner_name
                       FROM payments JOIN sessions ON sessions.id=payments.session_id
                       JOIN users AS learner ON learner.id=sessions.learner_id
                       ORDER BY (payments.status='submitted') DESC,payments.id DESC",
    ];

    if (!isset($queries[$name])) {
        problem("Choose a valid admin section.", 400);
    }
    $pageSize = 20;
    $rows = dbRows($queries[$name] . " LIMIT ? OFFSET ?", [$pageSize + 1, ($page - 1) * $pageSize]);
    return ["rows" => array_slice($rows, 0, $pageSize), "has_next" => count($rows) > $pageSize];
}

function setMemberSuspended(int $id, int $status): void
{
    dbQuery(
        "UPDATE users SET is_suspended=?,session_version=session_version+1
         WHERE id=? AND role='member' AND is_suspended<>?",
        [$status, $id, $status]
    );
    if (mysqli_affected_rows(database()) !== 1) {
        problem("Could not change this member's status.", 409);
    }
}

function removeAdminReview(int $id): void
{
    dbQuery("UPDATE reviews SET is_removed=1 WHERE id=? AND is_removed=0", [$id]);
    if (mysqli_affected_rows(database()) !== 1) {
        problem("Could not remove this review.", 409);
    }
}
