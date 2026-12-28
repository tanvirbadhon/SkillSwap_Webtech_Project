<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<div class="page">

        <h1>My Skill Listings</h1>

        <div class="card form-card">

            <h2 id="formTitle">Add a Skill</h2>

            <input type="hidden" id="editId" value="">

            <label>Title</label><br>
            <input type="text" id="title" placeholder="e.g. Intro to watercolor painting"><br><br>

            <label>Category</label><br>
            <select id="category"></select><br><br>

            <label>Level</label><br>
            <select id="level"></select><br><br>

            <label>Description</label><br>
            <textarea id="description" rows="4"></textarea><br><br>

            <label>Availability</label><br>
            <input type="text" id="availability" placeholder="e.g. Weekends 10:00 - 14:00"><br><br>

            <label for="price">Price per session (BDT)</label><br>
            <input type="number" id="price" min="0" max="99999999.99" step="0.01" value="0" required aria-describedby="priceHelp">
            <p id="priceHelp" class="small">Enter 0 for a free session.</p>

            <button id="saveBtn" onclick="saveListing()">Add Skill</button>
            <button onclick="clearForm()">Clear</button>
        </div>

        <h2>Your Listings</h2>

        <div id="myList" class="grid"></div>

    </div>
