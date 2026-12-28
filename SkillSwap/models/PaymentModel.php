<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

const PAYMENT_METHODS = ["bkash" => "bKash", "nagad" => "Nagad", "bank_transfer" => "Bank transfer"];
const PAYMENT_STATUSES = [
    "submitted" => "Awaiting review",
    "verified" => "Verified",
    "rejected" => "Rejected",
    "cancelled" => "Cancelled",
    "refunded" => "Refunded",
];

function findPaymentCheckout(int $id, int $learner): ?array
{
    return dbRow(
        "SELECT sessions.id,sessions.listing_title,sessions.price,sessions.status,users.name AS teacher_name,
                payments.status AS payment_status,payments.reference,payments.method
         FROM sessions JOIN users ON users.id=sessions.teacher_id
         LEFT JOIN payments ON payments.id=(SELECT MAX(id) FROM payments AS attempt WHERE attempt.session_id=sessions.id)
         WHERE sessions.id=? AND sessions.learner_id=?",
        [$id, $learner]
    );
}

function recordPayment(int $id, int $learner, string $method): string
{
    $conn = database();
    mysqli_begin_transaction($conn);
    try {
        $booking = dbRow("SELECT status,price FROM sessions WHERE id=? AND learner_id=? FOR UPDATE", [$id, $learner]);
        if (!$booking || $booking["status"] !== "accepted" || $booking["price"] <= 0) {
            problem("Payment is available for an accepted paid booking.", 409);
        }
        $last = dbRow("SELECT status FROM payments WHERE session_id=? ORDER BY id DESC LIMIT 1", [$id]);
        if (in_array($last["status"] ?? null, ["submitted", "verified"], true)) {
            problem("A payment already exists for this booking.", 409);
        }
        $reference = "PAY-" . strtoupper(bin2hex(random_bytes(12)));
        dbQuery(
            "INSERT INTO payments (session_id,amount,method,reference) VALUES (?,?,?,?)",
            [$id, $booking["price"], $method, $reference]
        );
        mysqli_commit($conn);
        return $reference;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function reviewPayment(int $id, int $admin, string $decision): void
{
    $payment = dbRow("SELECT session_id FROM payments WHERE id=?", [$id]);
    if (!$payment) {
        problem("Payment not found.", 404);
    }
    $conn = database();
    mysqli_begin_transaction($conn);
    try {
        $booking = dbRow("SELECT status FROM sessions WHERE id=? FOR UPDATE", [$payment["session_id"]]);
        if (($booking["status"] ?? null) !== "accepted") {
            problem("This booking is no longer awaiting a payment decision.", 409);
        }
        dbQuery(
            "UPDATE payments SET status=?,reviewed_by=?,reviewed_at=CURRENT_TIMESTAMP WHERE id=? AND status='submitted'",
            [$decision, $admin, $id]
        );
        if (mysqli_affected_rows($conn) !== 1) {
            problem("This payment has already been reviewed. Refresh the list.", 409);
        }
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
