<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page auth-page">
    <section class="card auth-card">
        <h1>Reset password</h1>
        <p>Member accounts can update their password here.</p>
        <form id="authForm" class="stacked-form" data-action="reset" method="post" action="index.php?api=reset">
            <label>Account email<input id="email" name="email" type="text" autocomplete="username" required></label>
        <label>New password<input id="password" name="password" type="password" minlength="6" autocomplete="new-password" required></label>
        <label>Confirm password<input name="confirm" type="password" minlength="6" autocomplete="new-password" required></label>
            <p id="authFeedback" class="form-feedback" role="status"></p>
            <button type="submit" class="paid-action">Update password</button>
        </form>
        <p class="auth-links"><a href="index.php?page=login">Back to sign in</a></p>
    </section>
</main>
