
let user = null;

// My listings from the server, kept so Edit can fill the form.
let myListings = [];


function fillSelects() {

    let category = document.getElementById("category");
    let level = document.getElementById("level");

    for (let i = 0; i < categories.length; i++) {
        category.innerHTML += "<option>" + categories[i] + "</option>";
    }

    for (let i = 0; i < levels.length; i++) {
        level.innerHTML += "<option>" + levels[i] + "</option>";
    }

}


function findMyListing(id) {

    for (let i = 0; i < myListings.length; i++) {
        if (myListings[i].id == id) {
            return myListings[i];
        }
    }

    return null;
}


async function showMyListings() {

    let res = await api("myListings.php");

    if (!res.ok) {
        document.getElementById("myList").innerHTML = "<p>" + escapeHtml(res.error) + "</p>";
        return;
    }

    myListings = res.listings;

    let html = "";

    for (let i = 0; i < myListings.length; i++) {

        let l = myListings[i];

        html += "<div class='card'>";
        html += "<b>" + escapeHtml(l.category) + "</b> | " + escapeHtml(l.level);
        html += "<h3>" + escapeHtml(l.title) + "</h3>";
        html += escapeHtml(l.description) + "<br><br>";
        html += "<b>Available:</b> " + escapeHtml(l.availability) + "<br>";
        html += "<b>Per session:</b> " + formatPrice(l.price) + "<br>";
        html += "<b>Rating:</b> " + starsText(l.average, l.total) + "<br><br>";
        html += "<button onclick='editListing(" + l.id + ")'>Edit</button> ";
        html += "<button onclick='deleteListing(" + l.id + ")'>Delete</button>";
        html += "</div>";
    }

    if (myListings.length == 0) {
        html = "<p>You have not added any skills yet.</p>";
    }

    document.getElementById("myList").innerHTML = html;

}


async function saveListing() {

    let title = document.getElementById("title").value.trim();
    let category = document.getElementById("category").value;
    let level = document.getElementById("level").value;
    let description = document.getElementById("description").value.trim();
    let availability = document.getElementById("availability").value.trim();
    let editId = document.getElementById("editId").value;
    const priceInput = document.getElementById("price");

    if (title == "" || description == "" || availability == "") {
        alert("Please fill title, description and availability.");
        return;
    }

    if (!priceInput.reportValidity()) return;

    let res = await api("saveListing.php", {
        id: editId == "" ? 0 : Number(editId),
        title: title,
        category: category,
        level: level,
        description: description,
        availability: availability,
        price: priceInput.value
    });

    if (!res.ok) {
        alert(res.error);
        return;
    }

    alert(editId == "" ? "Skill added." : "Skill updated.");

    clearForm();
    showMyListings();

}


function editListing(id) {

    let l = findMyListing(id);

    if (l == null) { return; }

    document.getElementById("editId").value = l.id;
    document.getElementById("title").value = l.title;
    document.getElementById("category").value = l.category;
    document.getElementById("level").value = l.level;
    document.getElementById("description").value = l.description;
    document.getElementById("availability").value = l.availability;
    document.getElementById("price").value = l.price ?? "0";

    document.getElementById("formTitle").innerHTML = "Edit Skill";
    document.getElementById("saveBtn").innerHTML = "Save Changes";

    window.scrollTo(0, 0);

}


async function deleteListing(id) {

    let l = findMyListing(id);

    if (l == null) { return; }

    if (!confirm("Delete \"" + l.title + "\"? Open requests for it will be cancelled.")) {
        return;
    }

    let res = await api("deleteListing.php", { id: id });

    if (!res.ok) {
        alert(res.error);
        return;
    }

    if (document.getElementById("editId").value == id) {
        clearForm();
    }

    showMyListings();

}


function clearForm() {

    document.getElementById("editId").value = "";
    document.getElementById("title").value = "";
    document.getElementById("category").selectedIndex = 0;
    document.getElementById("level").selectedIndex = 0;
    document.getElementById("description").value = "";
    document.getElementById("availability").value = "";
    document.getElementById("price").value = "0";

    document.getElementById("formTitle").innerHTML = "Add a Skill";
    document.getElementById("saveBtn").innerHTML = "Add Skill";

}


async function start() {

    user = await requireLogin();

    if (user != null) {
        fillSelects();
        showMyListings();
    }

}

start();
