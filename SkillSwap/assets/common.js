const categories = ["Programming", "Design", "Languages", "Music", "Cooking", "Fitness", "Business", "Photography", "Writing", "Other"];
const levels = ["Beginner", "Intermediate", "Advanced"];
const taka = new Intl.NumberFormat("en-BD", { style: "currency", currency: "BDT" });
const paymentMethods = { bkash: "bKash", nagad: "Nagad", bank_transfer: "Bank transfer" };
const paymentStatuses = {
    submitted: "Awaiting review", verified: "Verified", rejected: "Rejected",
    cancelled: "Cancelled", refunded: "Refunded"
};
let currentUser = JSON.parse(document.getElementById("page-session").textContent);
const userReady = Promise.resolve(currentUser);

function getCurrentUser() {
    return currentUser;
}

function requireLogin() {
    return currentUser;
}

async function api(endpoint, fields) {
    const [file, query] = endpoint.split("?", 2);
    const params = new URLSearchParams(query);
    params.set("api", file.replace(/\.php$/, ""));
    const options = fields === undefined ? {} : { method: "POST", body: new URLSearchParams(fields) };
    let response;
    try {
        response = await fetch("index.php?" + params, options);
    } catch {
        return { ok: false, error: "Could not reach SkillSwap. Please try again." };
    }

    if (!response.headers.get("Content-Type")?.includes("application/json")) {
        const error = response.status === 404
            ? "This page is out of date. Refresh the page and try again."
            : "SkillSwap returned an unexpected response. Refresh the page and try again.";
        return { ok: false, error };
    }

    return response.json().catch(() => ({
        ok: false, error: "SkillSwap returned an invalid response. Please try again."
    }));
}

function formatPrice(price) {
    const amount = Number(price ?? 0);
    return amount > 0 ? taka.format(amount) : "Free";
}

function escapeHtml(value) {
    const symbols = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" };
    return String(value ?? "").replace(/[&<>"']/g, character => symbols[character]);
}

function starsOnly(rating) {
    const count = Math.max(0, Math.min(5, Math.round(Number(rating)) || 0));
    return "★".repeat(count) + "☆".repeat(5 - count);
}

function starsText(average, count) {
    if (!Number(count)) return "No reviews yet";
    return "<span class='stars'>" + starsOnly(average) + "</span> " + Number(average).toFixed(1) + " (" + Number(count) + ")";
}

function todayString() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, "0");
    const day = String(now.getDate()).padStart(2, "0");
    return now.getFullYear() + "-" + month + "-" + day;
}

document.getElementById("logoutButton")?.addEventListener("click", async () => {
    const result = await api("logout", {});
    if (result.ok) window.location.href = "index.php";
    else window.alert(result.error);
});
