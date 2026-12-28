


let user = null;


function showPhoto(photo) {

    if (photo) {
        document.getElementById("photoPreview").innerHTML =
            "<img class='avatar' src='" + escapeHtml(photo) + "'>";
    } else {
        document.getElementById("photoPreview").innerHTML =
            "<p class='small'>No photo yet</p>";
    }

}


function loadProfile() {

    document.getElementById("name").value = user.name;
    document.getElementById("email").value = user.email;
    document.getElementById("bio").value = user.bio;
    document.getElementById("offered").value = user.offered;
    document.getElementById("wanted").value = user.wanted;

    showPhoto(user.photo);

}


async function saveProfileData(photo) {

    let name = document.getElementById("name").value.trim();

    if (name == "") {
        alert("Please enter your name.");
        return;
    }

    let res = await api("saveProfile.php", {
        name: name,
        bio: document.getElementById("bio").value.trim(),
        offered: document.getElementById("offered").value.trim(),
        wanted: document.getElementById("wanted").value.trim(),
        photo: photo
    });

    if (!res.ok) {
        alert(res.error);
        return;
    }

    user = res.user;
    currentUser = res.user;
    document.getElementById("navUserName").textContent = user.name;
    showPhoto(user.photo);

    document.getElementById("photo").value = "";

    alert("Profile saved.");

}


function saveProfile() {

    let file = document.getElementById("photo").files[0];

    if (file) {

        if (file.type.indexOf("image/") != 0) {
            alert("Please choose an image file.");
            return;
        }

        if (file.size > 150000) {
            alert("Photo is too big. Please choose one under 150 KB.");
            return;
        }

        let reader = new FileReader();

        reader.onload = function () {
            saveProfileData(reader.result);
        };

        reader.readAsDataURL(file);

    } else {

        saveProfileData(user.photo);

    }

}


function removePhoto() {

    saveProfileData("");

}


async function start() {

    user = await requireLogin();

    if (user != null) {
        loadProfile();
    }

}

start();
