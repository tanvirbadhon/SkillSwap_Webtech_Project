<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<main class="page admin-page">
        <h1>Admin Dashboard</h1>
        <p id="adminStatus" class="admin-status" role="status"></p>
        <div id="adminWorkspace" hidden>
            <div id="adminSections" class="admin-sections" role="group" aria-label="Moderation sections">
                <button type="button" data-section="members" aria-pressed="true">Accounts</button>
                <button type="button" data-section="listings" aria-pressed="false">Listings</button>
                <button type="button" data-section="reviews" aria-pressed="false">Reviews</button>
                <button type="button" data-section="payments" aria-pressed="false">Payments</button>
            </div>
            <section class="admin-panel" aria-labelledby="sectionTitle">
                <h2 id="sectionTitle">Accounts</h2>
                <div id="adminResults" class="admin-results" tabindex="0" role="region" aria-labelledby="sectionTitle"></div>
                <div class="admin-pagination" aria-label="Pagination">
                    <button type="button" id="adminPrevious" disabled>Previous</button>
                    <span id="adminPage">Page 1</span>
                    <button type="button" id="adminNext" disabled>Next</button>
                </div>
            </section>
        </div>
    </main>
