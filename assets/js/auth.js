(() => {
  const form = document.getElementById("auth-form");
  if (!form) return;
  const message = document.getElementById("form-message");
  const mode = form.dataset.mode;
  const submit = form.querySelector('[type="submit"]');

  document.querySelector(".password-toggle")?.addEventListener("click", (event) => {
    const button = event.currentTarget;
    const input = document.getElementById("password");
    const visible = input.type === "password";
    input.type = visible ? "text" : "password";
    button.setAttribute("aria-label", visible ? "Hide password" : "Show password");
    button.innerHTML = `<i class="fa-regular ${visible ? "fa-eye-slash" : "fa-eye"}"></i>`;
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    message.textContent = "";
    if (!form.reportValidity()) return;
    const data = Object.fromEntries(new FormData(form).entries());
    if (mode === "register" && String(data.password).length < 10) {
      message.textContent = "Choose a password with at least 10 characters.";
      return;
    }
    submit.disabled = true;
    submit.querySelector("span").textContent = mode === "register" ? "Creating account…" : "Signing in…";
    try {
      const endpoint = mode === "register" ? "api/auth/register.php" : "api/auth/login.php";
      const result = await window.PET.api(endpoint, { method: "POST", body: JSON.stringify(data) });
      document.body.dataset.csrf = result.csrfToken;
      location.href = "dashboard.php";
    } catch (error) {
      message.textContent = error.message;
      submit.disabled = false;
      submit.querySelector("span").textContent = mode === "register" ? "Create account" : "Sign in";
    }
  });
})();
