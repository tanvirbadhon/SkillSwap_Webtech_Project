<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page narrow">
    <a class="back-link" href="index.php">← Browse skills</a>
    <h1>Request a session</h1>
    <div class="card form-card">
        <?php if (!$listing): ?>
            <p id="listingUnavailable">Choose an available skill from Browse.</p>
        <?php else: ?>
            <div id="listingInfo">
                <h2><?= escape($listing["title"]) ?></h2>
                <p><?= escape($listing["owner_name"]) ?> · <?= escape($listing["level"]) ?></p>
                <p><strong>Available</strong> <?= escape($listing["availability"]) ?></p>
                <p><strong>Per session</strong> <?= $listing["price"] > 0 ? "৳" . number_format((float) $listing["price"], 2) : "Free" ?></p>
                <?php if ($listing["price"] > 0): ?>
                    <p class="notice">Once the teacher accepts, open Upcoming in your dashboard to pay by bKash, Nagad, or bank transfer in test mode.</p>
                <?php endif; ?>
            </div>
            <form id="bookingForm" class="stacked-form" method="post" action="index.php?api=bookSession">
                <input type="hidden" name="listing_id" value="<?= (int) $listing["id"] ?>">
                <input type="hidden" name="quoted_price" value="<?= escape($listing["price"]) ?>">
                <div class="field-pair">
                    <label>Date<input type="date" name="date" required></label>
                    <label>Time<input type="time" name="time" required></label>
                </div>
                <label>Message (optional)<textarea name="note" rows="3"></textarea></label>
                <p id="bookingFeedback" class="form-feedback" role="status"></p>
                <button class="<?= $listing["price"] > 0 ? "paid-action" : "free-action" ?>" type="submit">
                    <?= $listing["price"] > 0 ? "Request paid session" : "Request free session" ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</main>
