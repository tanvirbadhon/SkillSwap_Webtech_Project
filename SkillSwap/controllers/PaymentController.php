<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

const TEST_PAYMENT_CODE = "2468";

function handleSubmitPayment(): array
{
    $user = requireRole("member");
    requireToken("payment_token", $_POST["token"] ?? null);
    $id = itemId($_POST["session_id"] ?? null);
    $method = text($_POST["method"] ?? null);
    if (!$id || !isset(PAYMENT_METHODS[$method])) {
        problem("Choose a booking and a payment method.", 400);
    }
    if (($_POST["confirmation"] ?? null) !== TEST_PAYMENT_CODE) {
        problem("Enter the test confirmation code shown on the checkout page.", 400);
    }
    return ["reference" => recordPayment($id, $user["id"], $method)];
}
