<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> · SkillSwap</title>
    <link rel="stylesheet" href="<?= escape(assetUrl("style.css")) ?>">
    <script src="<?= escape(assetUrl("common.js")) ?>" defer></script>
    <?php if (isset($script)): ?>
        <script src="<?= escape(assetUrl($script . ".js")) ?>" defer></script>
    <?php endif; ?>
</head>
<body>
    <header class="site-header">
        <nav class="navbar" aria-label="Main navigation">
            <a class="brand" href="index.php">SkillSwap</a>
            <div class="nav-links">
                <a href="index.php" <?= $view === "browse" ? 'aria-current="page"' : '' ?>>Browse</a>
                <?php if (!empty($user) && $user["role"] === "admin"): ?>
                    <a href="index.php?page=admin" <?= $view === "admin" ? 'aria-current="page"' : '' ?>>Admin Dashboard</a>
                <?php elseif (!empty($user)): ?>
                    <a href="index.php?page=dashboard" <?= $view === "dashboard" ? 'aria-current="page"' : '' ?>>Dashboard</a>
                    <a href="index.php?page=myskills" <?= $view === "myskills" ? 'aria-current="page"' : '' ?>>My Skills</a>
                    <a href="index.php?page=profile" <?= $view === "profile" ? 'aria-current="page"' : '' ?>>Profile</a>
                <?php else: ?>
                    <a href="index.php?page=login" <?= $view === "login" ? 'aria-current="page"' : '' ?>>Sign in</a>
                    <a href="index.php?page=signup" <?= $view === "signup" ? 'aria-current="page"' : '' ?>>Sign up</a>
                <?php endif; ?>
            </div>
            <?php if (!empty($user)): ?>
                <div class="nav-account">
                    <span id="navUserName" class="nav-user"><?= escape($user["name"]) ?></span>
                    <button id="logoutButton" class="nav-logout" type="button">Sign out</button>
                </div>
            <?php endif; ?>
        </nav>
    </header>
    <?php render($view, $data); ?>
    <script type="application/json" id="page-session"><?=
        json_encode($user ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE)
    ?></script>
</body>
</html>
