<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

const SKILL_CATEGORIES = ["Programming", "Design", "Languages", "Music", "Cooking", "Fitness", "Business", "Photography", "Writing", "Other"];
const SKILL_LEVELS = ["Beginner", "Intermediate", "Advanced"];

const LISTING_RATING_JOIN = "LEFT JOIN (
    SELECT listing_id, AVG(rating) AS average, COUNT(*) AS total
    FROM reviews WHERE is_removed=0 GROUP BY listing_id
) AS rating ON rating.listing_id=listings.id";

function searchListings(string $search, string $category, string $level, float $rating): array
{
    $sql = "SELECT listings.*, users.name AS owner_name, rating.average, COALESCE(rating.total, 0) AS total
            FROM listings JOIN users ON users.id=listings.owner_id
            " . LISTING_RATING_JOIN . " WHERE users.is_suspended=0";
    $params = [];
    if ($search !== "") {
        $pattern = "%" . strtr($search, ["!" => "!!", "%" => "!%", "_" => "!_"]) . "%";
        $sql .= " AND (listings.title LIKE ? ESCAPE '!' OR listings.description LIKE ? ESCAPE '!'
                       OR listings.category LIKE ? ESCAPE '!' OR users.name LIKE ? ESCAPE '!')";
        array_push($params, $pattern, $pattern, $pattern, $pattern);
    }
    if ($category !== "") {
        $sql .= " AND listings.category=?";
        $params[] = $category;
    }
    if ($level !== "") {
        $sql .= " AND listings.level=?";
        $params[] = $level;
    }
    if ($rating > 0) {
        $sql .= " AND rating.average>=?";
        $params[] = $rating;
    }
    return dbRows($sql . " ORDER BY listings.id DESC", $params);
}

function findOwnedListings(int $owner): array
{
    return dbRows("SELECT listings.*, rating.average, COALESCE(rating.total, 0) AS total FROM listings "
        . LISTING_RATING_JOIN . " WHERE listings.owner_id=? ORDER BY listings.id DESC", [$owner]);
}

function findAvailableListing(int $id): ?array
{
    return dbRow(
        "SELECT listings.*, users.name AS owner_name FROM listings
         JOIN users ON users.id=listings.owner_id WHERE listings.id=? AND users.is_suspended=0",
        [$id]
    );
}

function saveSkillListing(int $owner, int $id, array $details, ?string $price): void
{
    if (!$id) {
        dbQuery(
            "INSERT INTO listings (owner_id,title,category,level,description,availability,price) VALUES (?,?,?,?,?,?,?)",
            [$owner, ...$details, $price ?? "0.00"]
        );
        return;
    }

    $conn = database();
    mysqli_begin_transaction($conn);
    try {
        if (!dbRow("SELECT id FROM listings WHERE id=? AND owner_id=? FOR UPDATE", [$id, $owner])) {
            problem("You can only edit your own skills.", 404);
        }
        dbQuery(
            "UPDATE listings SET title=?,category=?,level=?,description=?,availability=?,price=COALESCE(?,price) WHERE id=?",
            [...$details, $price, $id]
        );
        dbQuery("UPDATE sessions SET listing_title=? WHERE listing_id=?", [$details[0], $id]);
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function removeSkillListing(int $id, ?int $owner = null): void
{
    $conn = database();
    mysqli_begin_transaction($conn);
    try {
        if (!dbRow("SELECT id FROM listings WHERE id=? AND (? IS NULL OR owner_id=?) FOR UPDATE",
            [$id, $owner, $owner])) {
            problem("Could not find this listing.", 404);
        }
        dbQuery("UPDATE sessions SET status='cancelled' WHERE listing_id=? AND status IN ('pending','accepted')", [$id]);
        dbQuery(
            "UPDATE payments JOIN sessions ON sessions.id=payments.session_id
             SET payments.status=IF(payments.status='verified','refunded','cancelled')
             WHERE sessions.listing_id=? AND sessions.status='cancelled'
             AND payments.status IN ('submitted','verified')",
            [$id]
        );
        dbQuery("DELETE FROM listings WHERE id=?", [$id]);
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
