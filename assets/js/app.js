(() => {
  const root = document.getElementById("app");
  const csrf = () => root?.dataset.csrf || document.body.dataset.csrf || "";

  async function api(url, options = {}) {
    const headers = new Headers(options.headers || {});
    if (options.body && !(options.body instanceof FormData)) {
      headers.set("Content-Type", "application/json");
    }
    if (["POST", "PUT", "DELETE"].includes((options.method || "GET").toUpperCase())) {
      headers.set("X-CSRF-Token", csrf());
    }
    const response = await fetch(url, { credentials: "same-origin", ...options, headers });
    const contentType = response.headers.get("content-type") || "";
    const payload = contentType.includes("application/json") ? await response.json() : null;
    if (!response.ok) {
      if (response.status === 401 && !location.pathname.endsWith("login.php") && !location.pathname.endsWith("register.php")) {
        location.href = "login.php";
      }
      throw new Error(payload?.error || `Request failed (${response.status}).`);
    }
    return payload;
  }

  function toast(message, type = "success") {
    const region = document.getElementById("toast-region");
    if (!region) return;
    const item = document.createElement("div");
    item.className = `toast${type === "error" ? " error" : ""}`;
    const icon = document.createElement("i");
    icon.className = type === "error" ? "fa-solid fa-circle-exclamation" : "fa-solid fa-circle-check";
    const text = document.createElement("span");
    text.textContent = message;
    item.append(icon, text);
    region.append(item);
    window.setTimeout(() => item.remove(), 4000);
  }

  function money(value) {
    return new Intl.NumberFormat("en-IN", {
      style: "currency", currency: "INR", maximumFractionDigits: 2,
    }).format(Number(value) || 0);
  }

  function dateLabel(value, options = { day: "numeric", month: "short", year: "numeric" }) {
    const date = new Date(`${value}T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat("en-IN", options).format(date);
  }

  function monthLabel(value, options = { month: "long", year: "numeric" }) {
    const date = new Date(`${value}-01T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat("en-IN", options).format(date);
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
    })[character]);
  }

  function categoryIcon(category) {
    const icons = { Rent: "fa-house", Bills: "fa-file-invoice", Food: "fa-utensils", Transport: "fa-bus" };
    return icons[category] || "fa-receipt";
  }

  const toggle = document.getElementById("menu-toggle");
  const sidebar = document.getElementById("sidebar");
  const scrim = document.getElementById("sidebar-scrim");
  function closeMenu() {
    sidebar?.classList.remove("open");
    scrim?.classList.remove("visible");
  }
  toggle?.addEventListener("click", () => {
    sidebar?.classList.toggle("open");
    scrim?.classList.toggle("visible");
  });
  scrim?.addEventListener("click", closeMenu);
  document.querySelectorAll(".main-nav .nav-link").forEach((link) => link.addEventListener("click", closeMenu));

  const today = document.getElementById("today-label");
  if (today) today.textContent = new Intl.DateTimeFormat("en-IN", { weekday: "short", day: "numeric", month: "short" }).format(new Date());

  document.querySelectorAll(".logout-button").forEach((button) => {
    button.addEventListener("click", async () => {
      button.disabled = true;
      try {
        await api("api/auth/logout.php", { method: "POST", body: "{}" });
        location.href = "login.php";
      } catch (error) {
        button.disabled = false;
        toast(error.message, "error");
      }
    });
  });

  window.PET = { api, toast, money, dateLabel, monthLabel, escapeHtml, categoryIcon };
})();
