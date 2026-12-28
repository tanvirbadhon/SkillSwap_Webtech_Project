<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function getMemberDashboard(int $id): array
{
    $sessions = dbRows(
        "SELECT sessions.*, teacher.name AS teacher_name, learner.name AS learner_name,
                CASE WHEN reviews.is_removed=0 THEN reviews.rating END AS rating,
                CASE WHEN reviews.is_removed=0 THEN reviews.comment END AS comment,
                COALESCE(reviews.is_removed,0) AS review_removed,
                payments.status AS payment_status, payments.method AS payment_method, payments.reference AS payment_reference
         FROM sessions
         JOIN users AS teacher ON teacher.id=sessions.teacher_id
         JOIN users AS learner ON learner.id=sessions.learner_id
         LEFT JOIN reviews ON reviews.session_id=sessions.id
         LEFT JOIN payments ON payments.id=(SELECT MAX(id) FROM payments AS attempt WHERE attempt.session_id=sessions.id)
         WHERE sessions.teacher_id=? OR sessions.learner_id=? ORDER BY sessions.session_date,sessions.session_time",
        [$id, $id]
    );
    return [
        "sessions" => $sessions,
        "rating" => dbRow("SELECT AVG(rating) AS average, COUNT(*) AS total FROM reviews WHERE teacher_id=? AND is_removed=0", [$id]),
    ];
}

function requestBooking(int $id, int $learner, string $date, string $time, string $note, string $quote): void
{
    $conn = database();
    mysqli_begin_transaction($conn);
    try {
        $listing = dbRow(
            "SELECT listings.owner_id,listings.title,listings.price FROM listings
             JOIN users ON users.id=listings.owner_id WHERE listings.id=? AND users.is_suspended=0 FOR UPDATE",
            [$id]
        );
        if (!$listing || (int) $listing["owner_id"] === $learner) {
            problem("Choose an available listing from another member.", 400);
        }
        if (parsePrice($listing["price"]) !== $quote) {
            problem("The listing price has changed. Reload to review the new price.", 409);
        }
        if (dbRow(
            "SELECT id FROM sessions WHERE listing_id=? AND learner_id=? AND session_date=? AND session_time=?
             AND status IN ('pending','accepted')",
            [$id, $learner, $date, $time]
        )) {
            problem("You already requested this time.", 409);
        }
        dbQuery(
            "INSERT INTO sessions (listing_id,listing_title,teacher_id,learner_id,session_date,session_time,note,price)
             VALUES (?,?,?,?,?,?,?,?)",
            [$id, $listing["title"], $listing["owner_id"], $learner, $date, $time, $note, $quote]
        );
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function updateBookingStatus(int $id, int $member, string $status): void
{
    $conn = database();
    mysqli_begin_transaction($conn);
    try {
        $booking = dbRow(
            "SELECT * FROM sessions WHERE id=? AND (teacher_id=? OR learner_id=?) FOR UPDATE",
            [$id, $member, $member]
        );
        if (!$booking) {
            problem("Session not found.", 404);
        }
        $teacher = $booking["teacher_id"];
        $learner = $booking["learner_id"];
        $allowed = [];
        if ($booking["status"] === "pending") {
            $allowed = (int) $teacher === $member ? ["accepted", "declined"] : ["cancelled"];
        } elseif ($booking["status"] === "accepted") {
            $allowed = ["completed", "cancelled"];
        }
        if (!in_array($status, $allowed, true)) {
            problem("That change is not allowed.", 409);
        }

        if ($status === "accepted" && dbRow(
            "SELECT id FROM sessions WHERE id<>? AND status='accepted' AND session_date=? AND session_time=?
             AND (teacher_id IN (?,?) OR learner_id IN (?,?)) LIMIT 1",
            [$id, $booking["session_date"], $booking["session_time"], $teacher, $learner, $teacher, $learner]
        )) {
            problem("This time clashes with another accepted session.", 409);
        }
        if ($status === "completed" && $booking["price"] > 0
            && !dbRow("SELECT id FROM payments WHERE session_id=? AND status='verified' LIMIT 1", [$id])) {
            problem("The payment must be verified before completion.", 409);
        }

        dbQuery("UPDATE sessions SET status=? WHERE id=?", [$status, $id]);
        if ($status === "cancelled") {
            dbQuery(
                "UPDATE payments SET status=IF(status='verified','refunded','cancelled')
                 WHERE session_id=? AND status IN ('submitted','verified')",
                [$id]
            );
        }
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function saveBookingReview(int $id, int $member, int $rating, string $comment): void
{
    $booking = dbRow(
        "SELECT listing_id,teacher_id FROM sessions WHERE id=? AND learner_id=? AND status='completed'",
        [$id, $member]
    );
    if (!$booking) {
        problem("You can only review sessions you completed as a learner.", 403);
    }
    try {
        dbQuery(
            "INSERT INTO reviews (session_id,listing_id,teacher_id,reviewer_id,rating,comment) VALUES (?,?,?,?,?,?)",
            [$id, $booking["listing_id"], $booking["teacher_id"], $member, $rating, $comment]
        );
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            problem("You already reviewed this session.", 409);
        }
        throw $error;
    }
}
