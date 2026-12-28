<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<div class="page">

        <h1 id="greeting">Dashboard</h1>

        <div id="stats" class="grid"></div>

        <hr>

        <button id="tabUpcoming" onclick="showTab('upcoming')">Upcoming</button>
        <button id="tabRequests" onclick="showTab('requests')">Requests</button>
        <button id="tabHistory" onclick="showTab('history')">History</button>

        <hr>

        <div id="reviewBox" class="card form-card" style="display:none;">
            <h2>Leave a Review</h2>
            <p id="reviewInfo"></p>
            <input type="hidden" id="reviewSessionId" value="">

            <label>Rating</label><br>
            <select id="reviewRating">
                <option value="">Choose...</option>
                <option value="5">5 - Excellent</option>
                <option value="4">4 - Good</option>
                <option value="3">3 - Okay</option>
                <option value="2">2 - Poor</option>
                <option value="1">1 - Bad</option>
            </select><br><br>

            <label>Comment</label><br>
            <textarea id="reviewComment" rows="3"></textarea><br><br>

            <button onclick="submitReview()">Submit Review</button>
            <button onclick="closeReview()">Cancel</button>
        </div>

        <div id="output"></div>

    </div>
