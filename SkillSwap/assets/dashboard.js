const user = getCurrentUser();
const requestedTab = new URLSearchParams(window.location.search).get("tab");
let currentTab = requestedTab === "requests" ? "requests" : "upcoming";

// Filled from the server by loadDashboard().
let mySessions = [];
let myRating = { average: 0, total: 0 };

function canPay(session) {
    return session.learner_id == user.id && session.status === "accepted" && Number(session.price) > 0
        && (!session.payment_status || session.payment_status === "rejected");
}

function getSessionById(id) {

    for (let i = 0; i < mySessions.length; i++) {
        if (mySessions[i].id == id) {
            return mySessions[i];
        }
    }

    return null;
}



function filterByStatus(list, statuses) {

    let result = [];

    for (let i = 0; i < list.length; i++) {
        if (statuses.indexOf(list[i].status) != -1) {
            result.push(list[i]);
        }
    }

    return result;
}



function sortSessions(list, newestFirst) {

    list.sort(function (a, b) {

        let x = a.session_date + " " + a.session_time;
        let y = b.session_date + " " + b.session_time;

        if (x < y) { return newestFirst ? 1 : -1; }
        if (x > y) { return newestFirst ? -1 : 1; }
        return 0;

    });

    return list;
}


function sessionCard(s) {

    let iTeach = (s.teacher_id == user.id);
    let otherName = iTeach ? s.learner_name : s.teacher_name;

    let html = "<div class='card'>";
    html += "<span class='badge " + s.status + "'>" + s.status + "</span>";
    html += "<h3>" + escapeHtml(s.listing_title) + "</h3>";

    if (iTeach) {
        html += "You are teaching <b>" + escapeHtml(otherName) + "</b><br>";
    } else {
        html += "You are learning from <b>" + escapeHtml(otherName) + "</b><br>";
    }

    html += "<b>When:</b> " + s.session_date + " at " + s.session_time.substring(0, 5) + "<br>";
    html += "<b>Price:</b> " + formatPrice(s.price) + "<br>";
    if (Number(s.price) > 0) {
        const status = paymentStatuses[s.payment_status] ?? (s.status === "pending" ? "Available after acceptance" : "Unpaid");
        html += "<b>Payment:</b> " + status + "<br>";
        if (s.payment_reference) {
            html += "<b>Reference:</b> " + escapeHtml(s.payment_reference) + " (" + paymentMethods[s.payment_method] + ")<br>";
        }
    }

    if (s.note != null && s.note != "") {
        html += "<b>Message:</b> " + escapeHtml(s.note) + "<br>";
    }

    // rating is null when the session has no review yet
    let review = null;

    if (s.rating != null) {
        review = { rating: Number(s.rating), comment: s.comment == null ? "" : s.comment };
    }

    if (review != null) {
        html += "<b>Review:</b> <span class='stars'>" + starsOnly(review.rating) + "</span> " +
            escapeHtml(review.comment) + "<br>";
    } else if (Number(s.review_removed)) {
        html += "<b>Review:</b> Removed by an admin<br>";
    }

    html += "<br>";

    if (s.status == "pending" && iTeach) {
        html += "<button onclick='changeStatus(" + s.id + ", \"accepted\")'>Accept</button> ";
        html += "<button onclick='changeStatus(" + s.id + ", \"declined\")'>Decline</button>";
    }

    if (s.status == "pending" && !iTeach) {
        html += "<button onclick='changeStatus(" + s.id + ", \"cancelled\")'>Cancel Request</button>";
    }

    if (s.status == "accepted") {
        if (canPay(s)) {
            html += "<a class='button paid-action' href='index.php?page=payment&amp;session=" + Number(s.id) + "'>Make payment</a> ";
        }
        if (Number(s.price) === 0 || s.payment_status === "verified") {
            html += "<button onclick='changeStatus(" + s.id + ", \"completed\")'>Mark Completed</button> ";
        }
        html += "<button onclick='changeStatus(" + s.id + ", \"cancelled\")'>Cancel</button>";
    }

    if (s.status == "completed" && !iTeach && review == null && !Number(s.review_removed)) {
        html += "<button onclick='openReview(" + s.id + ")'>Leave Review</button>";
    }

    html += "</div>";

    return html;
}


async function loadDashboard() {

    let res = await api("mySessions.php");

    if (!res.ok) {
        document.getElementById("output").innerHTML = "<p>" + escapeHtml(res.error) + "</p>";
        return;
    }

    mySessions = res.sessions;
    myRating = res.rating;

    showDashboard();

}


function showDashboard() {

    let all = mySessions;

    let upcoming = sortSessions(filterByStatus(all, ["accepted"]), false);
    let pending = sortSessions(filterByStatus(all, ["pending"]), false);
    let history = sortSessions(filterByStatus(all, ["completed", "declined", "cancelled"]), true);


    let incoming = [];
    let sent = [];

    for (let i = 0; i < pending.length; i++) {
        if (pending[i].teacher_id == user.id) {
            incoming.push(pending[i]);
        } else {
            sent.push(pending[i]);
        }
    }


    document.getElementById("greeting").innerHTML = "Welcome, " + escapeHtml(user.name);

    let completed = filterByStatus(all, ["completed"]).length;
    let rating = myRating;

    let stats = "";
    stats += "<div class='card stat'><b>" + upcoming.length + "</b>Upcoming</div>";
    stats += "<div class='card stat'><b>" + pending.length + "</b>Open Requests</div>";
    stats += "<div class='card stat'><b>" + completed + "</b>Completed</div>";
    stats += "<div class='card stat'><b>" + (Number(rating.total) > 0 ? Number(rating.average).toFixed(1) : "-") + "</b>My Rating</div>";

    document.getElementById("stats").innerHTML = stats;

    document.getElementById("tabUpcoming").innerHTML = "Upcoming (" + upcoming.length + ")";
    document.getElementById("tabRequests").innerHTML = "Requests (" + pending.length + ")";
    document.getElementById("tabHistory").innerHTML = "History (" + history.length + ")";


    let html = "";

    if (currentTab == "upcoming") {

        html += "<h2>Upcoming Sessions</h2>";

        if (upcoming.length == 0) {
            html += "<p>No upcoming sessions. <a href='index.php'>Find a skill to learn</a>.</p>";
        }

        for (let i = 0; i < upcoming.length; i++) {
            html += sessionCard(upcoming[i]);
        }

    } else if (currentTab == "requests") {

        html += "<h2>Requests To Me</h2>";

        if (incoming.length == 0) {
            html += "<p>No requests waiting for you.</p>";
        }

        for (let i = 0; i < incoming.length; i++) {
            html += sessionCard(incoming[i]);
        }

        html += "<h2>Requests I Sent</h2>";

        if (sent.length == 0) {
            html += "<p>You have no pending requests.</p>";
        }

        for (let i = 0; i < sent.length; i++) {
            html += sessionCard(sent[i]);
        }

    } else {

        html += "<h2>Session History</h2>";

        if (history.length == 0) {
            html += "<p>Completed, declined and cancelled sessions will show here.</p>";
        }

        for (let i = 0; i < history.length; i++) {
            html += sessionCard(history[i]);
        }

    }

    document.getElementById("output").innerHTML = html;

}


function showTab(tab) {

    currentTab = tab;
    closeReview();
    loadDashboard();

}


// ---------- Session actions ----------
// The server checks who may change what, and clashes when accepting.

async function changeStatus(id, newStatus) {

    let res = await api("changeStatus.php", { id: id, status: newStatus });

    if (!res.ok) {
        alert(res.error);
    }

    loadDashboard();

}


// ---------- Reviews ----------

function openReview(sessionId) {

    let s = getSessionById(sessionId);

    document.getElementById("reviewSessionId").value = sessionId;
    document.getElementById("reviewInfo").innerHTML = "Session: <b>" + escapeHtml(s.listing_title) + "</b> on " + s.session_date;
    document.getElementById("reviewRating").value = "";
    document.getElementById("reviewComment").value = "";
    document.getElementById("reviewBox").style.display = "block";

    window.scrollTo(0, 0);

}


function closeReview() {

    document.getElementById("reviewBox").style.display = "none";

}


async function submitReview() {

    let sessionId = document.getElementById("reviewSessionId").value;
    let rating = document.getElementById("reviewRating").value;
    let comment = document.getElementById("reviewComment").value.trim();

    if (rating == "") {
        alert("Please choose a rating.");
        return;
    }

    let res = await api("addReview.php", {
        session_id: sessionId,
        rating: Number(rating),
        comment: comment
    });

    if (!res.ok) {
        alert(res.error);
        return;
    }

    closeReview();
    await loadDashboard();

    alert("Thank you for your review.");

}


loadDashboard();
