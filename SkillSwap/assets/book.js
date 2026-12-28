const bookingForm = document.getElementById("bookingForm");

if (bookingForm) {
    bookingForm.elements.date.min = todayString();
    bookingForm.addEventListener("submit", async event => {
        event.preventDefault();
        const submit = bookingForm.querySelector("button[type=submit]");
        const feedback = document.getElementById("bookingFeedback");
        if (submit.disabled) return;

        const values = Object.fromEntries(new FormData(bookingForm));
        if (new Date(values.date + "T" + values.time).getTime() <= Date.now()) {
            feedback.textContent = "Please choose a time in the future.";
            return;
        }

        submit.disabled = true;
        feedback.textContent = "";
        const result = await api("bookSession", values);
        if (result.ok) {
            sessionStorage.removeItem("bookListingId");
            window.location.href = "index.php?page=dashboard&tab=requests";
        } else {
            feedback.textContent = result.error;
            submit.disabled = false;
        }
    });
} else if (!new URLSearchParams(window.location.search).has("id")) {
    const lastListing = sessionStorage.getItem("bookListingId");
    if (lastListing) window.location.replace("index.php?page=book&id=" + encodeURIComponent(lastListing));
}
