<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page auth-page">
    <section class="card auth-card">
        <h1>Sign in</h1>
        
        <form id="authForm" class="stacked-form" data-action="login" method="post" action="index.php?api=login">
            <label>Email<input id="email" name="email" type="text" autocomplete="username" required></label>
        <label>Password<input id="password" name="password" type="password" autocomplete="current-password" required></label>
            <p id="authFeedback" class="form-feedback" role="status"></p>
            <button type="submit" class="paid-action">Sign in</button>
        </form>
        <p class="auth-links"><a href="index.php?page=reset">Forgot password?</a><a href="index.php?page=signup">Create an account</a></p>
    </section>
</main>
