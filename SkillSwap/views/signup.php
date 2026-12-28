<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page auth-page">
    <section class="card auth-card">
        <h1>Create an account</h1>
        
        <form id="authForm" class="stacked-form" data-action="signup" method="post" action="index.php?api=signup">
            <label>Full name<input id="name" name="name" type="text" autocomplete="name" required></label>
        <label>Email<input id="email" name="email" type="email" autocomplete="email" required></label>
        <label>Password<input id="password" name="password" type="password" minlength="6" autocomplete="new-password" required></label>
        <label>Confirm password<input name="confirm" type="password" minlength="6" autocomplete="new-password" required></label>
            <p id="authFeedback" class="form-feedback" role="status"></p>
            <button type="submit" class="paid-action">Sign up</button>
        </form>
        <p class="auth-links">Already have an account? <a href="index.php?page=login">Sign in</a></p>
    </section>
</main>
