<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<?php
$canPay = $booking["status"] === "accepted" && $booking["price"] > 0
    && in_array($booking["payment_status"], [null, "rejected"], true);
?>
<main class="page checkout-page">
    <a class="back-link" href="index.php?page=dashboard">← Upcoming sessions</a>
    <div class="page-heading">
        <h1>Payment checkout</h1>
        <p>Test mode · Simulated payment</p>
    </div>
    <div class="checkout-grid">
        <section class="card booking-summary" aria-labelledby="summaryTitle">
            <h2 id="summaryTitle"><?= escape($booking["listing_title"]) ?></h2>
            <p>With <?= escape($booking["teacher_name"]) ?></p>
            <span class="summary-label">Booking amount</span>
            <strong class="total-price">৳<?= number_format((float) $booking["price"], 2) ?></strong>
            <?php if ($booking["payment_status"]): ?>
                <p class="notice"><?= escape(PAYMENT_STATUSES[$booking["payment_status"]]) ?></p>
            <?php endif; ?>
            <?php if ($booking["reference"]): ?>
                <p class="small reference">Reference <?= escape($booking["reference"]) ?></p>
            <?php endif; ?>
        </section>
        <section class="card checkout-card" aria-labelledby="paymentDetails">
            <h2 id="paymentDetails">Payment details</h2>
            <?php if ($canPay): ?>
                <form id="paymentForm" class="stacked-form" method="post" action="index.php?api=submitPayment">
                    <input type="hidden" name="session_id" value="<?= (int) $booking["id"] ?>">
                    <input type="hidden" name="token" value="<?= escape($token) ?>">
                    <fieldset class="payment-methods">
                        <legend>Payment method</legend>
                        <?php foreach (PAYMENT_METHODS as $key => $method): ?>
                            <label><input type="radio" name="method" value="<?= escape($key) ?>" required> <?= escape($method) ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <div class="field-pair">
                        <label>Test phone number<input type="text" value="00000000000" readonly></label>
                        <label>Amount (BDT)<input type="text" value="<?= escape($booking["price"]) ?>" readonly></label>
                    </div>
                    <label>Test confirmation code
                        <input type="text" name="confirmation" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off" required aria-describedby="codeHelp">
                    </label>
                    <p id="codeHelp" class="small">Enter <strong><?= escape(TEST_PAYMENT_CODE) ?></strong> for this practice payment.</p>
                    <p id="paymentFeedback" class="form-feedback" role="status"></p>
                    <button class="paid-action" type="submit">Submit payment</button>
                </form>
            <?php else: ?>
                <p><?= escape($booking["payment_status"] ? PAYMENT_STATUSES[$booking["payment_status"]] : "Payment is available for an accepted paid booking.") ?></p>
                <a class="button secondary" href="index.php?page=dashboard">Return to dashboard</a>
            <?php endif; ?>
        </section>
    </div>
</main>
