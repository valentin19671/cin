document.addEventListener("DOMContentLoaded", () => {
    const toggle = document.getElementById("themeToggle");

    // Default = dark
    let saved = localStorage.getItem("theme");
    if (!saved) {
        saved = "dark";
        localStorage.setItem("theme", "dark");
    }

    document.documentElement.setAttribute("data-theme", saved);
    toggle.checked = saved === "dark";

    toggle.addEventListener("change", () => {
        const theme = toggle.checked ? "dark" : "light";
        document.documentElement.setAttribute("data-theme", theme);
        localStorage.setItem("theme", theme);
    });
});
