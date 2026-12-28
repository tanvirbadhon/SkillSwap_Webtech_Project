const authForm = document.getElementById("authForm");
const authFeedback = document.getElementById("authFeedback");

authForm.addEventListener("submit", async event => {
    event.preventDefault();
    const button = authForm.querySelector("button[type=submit]");
    if (button.disabled) return;

    const action = authForm.dataset.action;
    button.disabled = true;
    authFeedback.textContent = "";
    const result = await api(action, Object.fromEntries(new FormData(authForm)));
    if (!result.ok) {
        authFeedback.textContent = result.error;
        button.disabled = false;
        return;
    }

    let nextPage = "login";
    if (action === "signup") nextPage = "profile";
    if (action === "login") nextPage = result.role === "admin" ? "admin" : "dashboard";
    window.location.href = "index.php?page=" + nextPage;
});
