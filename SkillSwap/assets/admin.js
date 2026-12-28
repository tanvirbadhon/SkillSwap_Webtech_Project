const sections = {
    members: {
        title: "Accounts",
        headers: ["Account", "Role", "Status", "Action"],
        cells: row => [
            [row.name, row.email],
            row.role === "admin" ? "Admin" : "Member",
            Number(row.is_suspended) ? "Suspended" : "Active"
        ],
        action: row => {
            if (row.role !== "member") return null;
            return Number(row.is_suspended)
                ? { key: "restore", label: "Restore", prompt: "Restore access for " + row.name + "?", success: "Member restored." }
                : { key: "suspend", label: "Suspend", prompt: "Suspend " + row.name + "? They will be signed out and their listings hidden.", success: "Member suspended." };
        }
    },
    listings: {
        title: "Listings",
        headers: ["Listing", "Category", "Teacher", "Action"],
        cells: row => [[row.title, row.description], row.category, row.owner_name],
        action: row => ({
            key: "removeListing", label: "Remove", success: "Listing removed.",
            prompt: "Remove “" + row.title + "”? Open requests and accepted sessions for this listing will be cancelled."
        })
    },
    reviews: {
        title: "Reviews",
        headers: ["Session", "Reviewer", "Review", "Action"],
        cells: row => [row.listing_title, row.reviewer_name, [row.rating + " / 5", row.comment]],
        action: row => ({
            key: "removeReview", label: "Remove", success: "Review removed.",
            prompt: "Remove the review by " + row.reviewer_name + " for “" + row.listing_title + "”?"
        })
    },
    payments: {
        title: "Payments",
        headers: ["Session", "Amount", "Method and reference", "Status", "Action"],
        cells: row => [
            [row.listing_title, row.learner_name],
            formatPrice(row.amount),
            [paymentMethods[row.method], row.reference],
            [paymentStatuses[row.status], row.created_at]
        ],
        action: row => row.status === "submitted" ? [
            { key: "verifyPayment", label: "Verify", prompt: "Verify payment " + row.reference + "?", success: "Payment verified." },
            { key: "rejectPayment", label: "Reject", prompt: "Reject payment " + row.reference + "?", success: "Payment rejected." }
        ] : null
    }
};

const sectionButtons = document.querySelectorAll("#adminSections button");
const adminResults = document.getElementById("adminResults");
const adminStatus = document.getElementById("adminStatus");
const previousPage = document.getElementById("adminPrevious");
const nextPage = document.getElementById("adminNext");
let section = "members";
let page = 1;
let requestNumber = 0;

function renderRows(rows) {
    const view = sections[section];
    if (!rows.length) {
        adminResults.textContent = "No " + view.title.toLowerCase() + " found.";
        return;
    }

    const table = document.createElement("table");
    const headings = table.createTHead().insertRow();
    for (const label of view.headers) {
        const header = document.createElement("th");
        header.scope = "col";
        header.textContent = label;
        headings.append(header);
    }

    const body = table.createTBody();
    for (const row of rows) {
        const tableRow = body.insertRow();
        for (const value of view.cells(row)) {
            const cell = tableRow.insertCell();
            if (Array.isArray(value)) {
                cell.textContent = value[0];
                if (value[1]) {
                    const detail = document.createElement("small");
                    detail.textContent = value[1];
                    cell.append(detail);
                }
            } else {
                cell.textContent = value;
            }
        }

        const cell = tableRow.insertCell();
        const actions = [].concat(view.action(row) ?? []);
        const group = document.createElement("div");
        group.className = "admin-actions";
        for (const action of actions) {
            const button = document.createElement("button");
            button.type = "button";
            button.textContent = action.label;
            button.addEventListener("click", () => moderate(row.id, action, button));
            group.append(button);
        }
        if (actions.length) cell.append(group);
    }

    adminResults.replaceChildren(table);
}

async function loadSection() {
    const request = ++requestNumber;
    document.getElementById("sectionTitle").textContent = sections[section].title;
    document.getElementById("adminPage").textContent = "Page " + page;
    previousPage.disabled = true;
    nextPage.disabled = true;
    adminResults.textContent = "Loading…";
    adminResults.setAttribute("aria-busy", "true");

    const result = await api("adminData.php?section=" + section + "&page=" + page);
    if (request !== requestNumber) return;

    adminResults.removeAttribute("aria-busy");
    previousPage.disabled = page === 1;
    if (!result.ok) {
        adminResults.textContent = result.error;
        return;
    }

    if (result.rows.length === 0 && page > 1) {
        page--;
        await loadSection();
        return;
    }

    nextPage.disabled = !result.has_next;
    renderRows(result.rows);
}

async function moderate(id, action, button) {
    if (!window.confirm(action.prompt)) return;

    const currentSection = section;
    const currentPage = page;
    button.disabled = true;
    const result = await api("adminAction.php", {
        id: id,
        action: action.key,
        token: getCurrentUser().admin_token
    });
    if (!result.ok) {
        adminStatus.textContent = result.error;
        button.disabled = false;
        return;
    }

    adminStatus.textContent = action.success;
    if (currentSection === section && currentPage === page) {
        await loadSection();
        adminResults.focus();
    }
}

async function startAdmin() {
    const user = await userReady;
    if (!user) {
        window.location.replace("index.php?page=login");
        return;
    }
    if (user.role !== "admin") {
        window.location.replace("index.php?page=dashboard");
        return;
    }

    for (const button of sectionButtons) {
        button.addEventListener("click", () => {
            for (const other of sectionButtons) {
                other.setAttribute("aria-pressed", String(other === button));
            }
            section = button.dataset.section;
            page = 1;
            adminStatus.textContent = "";
            loadSection();
        });
    }

    previousPage.addEventListener("click", () => { page--; loadSection(); });
    nextPage.addEventListener("click", () => { page++; loadSection(); });
    document.getElementById("adminWorkspace").hidden = false;
    await loadSection();
}

startAdmin();
