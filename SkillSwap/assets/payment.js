const paymentForm = document.getElementById("paymentForm");

paymentForm?.addEventListener("submit", async event => {
    event.preventDefault();
    const feedback = document.getElementById("paymentFeedback");
    const button = paymentForm.querySelector("button[type=submit]");
    if (button.disabled) return;

    button.disabled = true;
    feedback.textContent = "Submitting payment…";
    const result = await api("submitPayment", Object.fromEntries(new FormData(paymentForm)));
    if (result.ok) {
        window.location.href = "index.php?page=dashboard";
    } else {
        feedback.textContent = result.error;
        button.disabled = false;
    }
});
