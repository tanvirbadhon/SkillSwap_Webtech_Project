<?php
if (!defined("SKILLSWAP_ENTRY")) {
    http_response_code(403);
    exit;
}
?>
<p class="result-count"><?= count($listings) ?> <?= count($listings) === 1 ? "skill" : "skills" ?> found</p>
<?php if (!$listings): ?>
    <p class="empty-state">No skills match your search.</p>
<?php else: ?>
    <div class="listing-grid">
        <?php foreach ($listings as $listing):
            $paid = $listing["price"] > 0;
            $owned = (int) $listing["owner_id"] === ($viewer["id"] ?? null);
            $bookUrl = "index.php?page=book&id=" . (int) $listing["id"];
            $url = $viewer ? $bookUrl : "index.php?page=login";
        ?>
            <article class="card listing-card">
                <div class="listing-meta">
                    <span class="chip"><?= escape($listing["category"]) ?></span>
                    <span><?= escape($listing["level"]) ?></span>
                </div>
                <h2><?= escape($listing["title"]) ?></h2>
                <p class="listing-description"><?= escape($listing["description"]) ?></p>
                <dl class="listing-details">
                    <div><dt>Teacher</dt><dd><?= escape($listing["owner_name"]) ?></dd></div>
                    <div><dt>Available</dt><dd><?= escape($listing["availability"]) ?></dd></div>
                    <div><dt>Rating</dt><dd><?php if ($listing["total"]): ?>
                        <span class="stars" aria-hidden="true">★</span>
                        <?= number_format((float) $listing["average"], 1) ?> (<?= (int) $listing["total"] ?>)
                    <?php else: ?>No reviews yet<?php endif; ?></dd></div>
                </dl>
                <footer class="listing-footer">
                    <div class="listing-price">
                        <strong><?= $paid ? "৳" . number_format((float) $listing["price"], 2) : "Free" ?></strong>
                        <span>per session</span>
                    </div>
                    <?php if ($owned): ?>
                        <span class="small">Your listing</span>
                    <?php elseif (($viewer["role"] ?? null) !== "admin"): ?>
                        <a class="button <?= $paid ? "paid-action" : "free-action" ?>" href="<?= escape($url) ?>">
                            <?= $paid ? "Request paid session" : "Request free session" ?>
                        </a>
                    <?php endif; ?>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
