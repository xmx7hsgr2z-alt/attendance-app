(function () {
    const body = document.body;
    const baseUrl = (body?.dataset.baseUrl || "").replace(/\/$/, "");
    const csrfToken = body?.dataset.csrfToken || "";
    const themeKey = "attendance-hub-theme";
    let toastTimer = null;

    function url(path = "") {
        if (!path) {
            return baseUrl || "/";
        }

        if (/^https?:\/\//i.test(path)) {
            return path;
        }

        return `${baseUrl}${path.startsWith("/") ? path : `/${path}`}` || path;
    }

    async function request(path, options = {}) {
        const method = (options.method || "GET").toUpperCase();
        const headers = new Headers(options.headers || {});
        const fetchOptions = {
            credentials: "same-origin",
            ...options,
            method,
            headers,
        };

        if (method !== "GET" && method !== "HEAD" && !headers.has("X-CSRF-Token")) {
            headers.set("X-CSRF-Token", csrfToken);
        }

        if (options.body && !(options.body instanceof FormData) && typeof options.body === "object") {
            headers.set("Content-Type", "application/json");
            fetchOptions.body = JSON.stringify(options.body);
        }

        const response = await fetch(url(path), fetchOptions);
        const isJson = (response.headers.get("content-type") || "").includes("application/json");
        const payload = isJson ? await response.json() : null;

        if (!response.ok || (payload && payload.success === false)) {
            throw new Error(payload?.message || "Request failed.");
        }

        return payload;
    }

    function showToast(message) {
        const toast = document.getElementById("toast");
        if (!toast) {
            return;
        }

        toast.textContent = message;
        toast.classList.add("show");
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove("show"), 2800);
    }

    function initTheme() {
        const toggle = document.getElementById("themeToggle");
        const savedTheme = localStorage.getItem(themeKey) || "light";
        document.documentElement.dataset.theme = savedTheme;

        if (!toggle) {
            return;
        }

        toggle.checked = savedTheme === "dark";
        toggle.addEventListener("change", () => {
            const nextTheme = toggle.checked ? "dark" : "light";
            document.documentElement.dataset.theme = nextTheme;
            localStorage.setItem(themeKey, nextTheme);
        });
    }

    function initTabs() {
        const buttons = document.querySelectorAll(".nav-link");
        const sections = document.querySelectorAll(".dashboard-section");

        buttons.forEach((button) => {
            button.addEventListener("click", () => {
                const sectionName = button.dataset.section;

                buttons.forEach((navButton) => {
                    navButton.classList.toggle("active", navButton.dataset.section === sectionName);
                });

                sections.forEach((section) => {
                    section.classList.toggle("active", section.id === `${sectionName}Section`);
                });
            });
        });
    }

    function formatDateTime(value) {
        if (!value) {
            return "";
        }

        const date = new Date(value.replace(" ", "T"));
        if (Number.isNaN(date.getTime())) {
            return value;
        }

        return new Intl.DateTimeFormat("en-IN", {
            dateStyle: "medium",
            timeStyle: "short",
        }).format(date);
    }

    function formatDate(value) {
        if (!value) {
            return "";
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return value;
        }

        return new Intl.DateTimeFormat("en-IN", {
            dateStyle: "medium",
        }).format(date);
    }

    async function copyText(value) {
        if (!navigator.clipboard) {
            throw new Error("Clipboard access is not supported in this browser.");
        }

        await navigator.clipboard.writeText(value);
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/\"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    window.AttendanceApp = {
        copyText,
        escapeHtml,
        formatDate,
        formatDateTime,
        initTabs,
        initTheme,
        request,
        showToast,
        url,
    };
})();
