<?php

declare(strict_types=1);

if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; }

function dispatchApi(mixed $action): void
{
    // Each action lists the allowed HTTP method and the function that handles it.
    $routes = [
        "browse" => ["GET", "handleBrowse"],
        "listings" => ["GET", "handleListings"],
        "getListing" => ["GET", "handleGetListing"],
        "myListings" => ["GET", "handleMyListings"],
        "saveListing" => ["POST", "handleSaveListing"],
        "deleteListing" => ["POST", "handleDeleteListing"],
        "mySessions" => ["GET", "handleMySessions"],
        "bookSession" => ["POST", "handleBookSession"],
        "changeStatus" => ["POST", "handleChangeStatus"],
        "addReview" => ["POST", "handleAddReview"],
        "login" => ["POST", "handleLogin"],
        "signup" => ["POST", "handleSignup"],
        "reset" => ["POST", "handleReset"],
        "me" => ["GET", "handleCurrentUser"],
        "saveProfile" => ["POST", "handleSaveProfile"],
        "logout" => ["POST", "handleLogout"],
        "submitPayment" => ["POST", "handleSubmitPayment"],
        "adminData" => ["GET", "handleAdminData"],
        "adminAction" => ["POST", "handleAdminAction"],
    ];

    header("Cache-Control: no-store");

    try {
        if (!is_string($action) || !isset($routes[$action])) {
            problem("Endpoint not found.", 404);
        }

        $method = $routes[$action][0];
        $handler = $routes[$action][1];
        if ($_SERVER["REQUEST_METHOD"] !== $method) {
            header("Allow: " . $method);
            problem("This request requires " . $method . ".", 405);
        }

        $result = $handler();
        if ($action !== "browse") {
            json(["ok" => true, ...$result]);
        }
    } catch (DomainException $error) {
        json(["ok" => false, "error" => $error->getMessage()], $error->getCode());
    } catch (Throwable $error) {
        error_log((string) $error);
        json(["ok" => false, "error" => "Something went wrong. Please try again."], 500);
    }
}
