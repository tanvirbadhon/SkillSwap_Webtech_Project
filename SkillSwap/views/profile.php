<?php if (!defined("SKILLSWAP_ENTRY")) { http_response_code(403); exit; } ?>
<div class="page">

        <h1>My Profile</h1>

        <div class="card form-card">

            <div id="photoPreview"></div>

            <label>Profile Photo (max 150 KB)</label><br>
            <input type="file" id="photo" accept="image/*">
            <button onclick="removePhoto()">Remove Photo</button>
            <br><br>

            <label>Full Name</label><br>
            <input type="text" id="name"><br><br>

            <label>Email</label><br>
            <input type="text" id="email" disabled><br><br>

            <label>Bio</label><br>
            <textarea id="bio" rows="4"></textarea><br><br>

            <label>Skills I Offer (separate with commas)</label><br>
            <input type="text" id="offered" placeholder="JavaScript, Guitar"><br><br>

            <label>Skills I Want (separate with commas)</label><br>
            <input type="text" id="wanted" placeholder="Photography, Yoga"><br><br>

            <button onclick="saveProfile()">Save Profile</button>
        </div>

    </div>
