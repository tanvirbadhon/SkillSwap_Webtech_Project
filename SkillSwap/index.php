<?php

define("SKILLSWAP_ENTRY", true);
require __DIR__ . "/controllers/app.php";

if (isset($_GET["api"])) {
    dispatchApi($_GET["api"]);
    return;
}

$page = $_GET["page"] ?? "browse";
showPage($page === "index" ? "browse" : $page);
