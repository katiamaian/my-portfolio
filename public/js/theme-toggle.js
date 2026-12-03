(function () {
    var storageKey = document.body && document.body.classList.contains("admin-page")
        ? "mpark-admin-theme"
        : "mpark-theme";
    var savedTheme = window.localStorage.getItem(storageKey);

    if (savedTheme === "dark") {
        document.documentElement.dataset.theme = "dark";
    }

    document.addEventListener("DOMContentLoaded", function () {
        var toggles = document.querySelectorAll("[data-theme-toggle]");

        function updateToggles() {
            var isDark = document.documentElement.dataset.theme === "dark";

            toggles.forEach(function (toggle) {
                toggle.setAttribute("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");
                toggle.setAttribute("aria-pressed", String(isDark));
            });
        }

        toggles.forEach(function (toggle) {
            toggle.addEventListener("click", function () {
                var isDark = document.documentElement.dataset.theme !== "dark";

                if (isDark) {
                    document.documentElement.dataset.theme = "dark";
                    window.localStorage.setItem(storageKey, "dark");
                } else {
                    delete document.documentElement.dataset.theme;
                    window.localStorage.setItem(storageKey, "light");
                }

                updateToggles();
            });
        });

        updateToggles();
    });
})();
