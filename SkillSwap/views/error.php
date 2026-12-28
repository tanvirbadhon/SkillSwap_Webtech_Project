<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page narrow">
    <div class="card">
        <h1><?= escape($title) ?></h1>
        <p><?= escape($message) ?></p>
        <a class="button secondary" href="index.php">Go to Browse</a>
    </div>
</main>
