(function () {
    var storageKey = "mpark-theme";
    var savedTheme = window.localStorage.getItem(storageKey);

    if (!savedTheme) {
        savedTheme = window.localStorage.getItem("mpark-admin-theme");

        if (savedTheme === "dark" || savedTheme === "light") {
            window.localStorage.setItem(storageKey, savedTheme);
        }
    }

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

        var sidebar = document.getElementById("app-mobile-sidebar") || document.getElementById("public-mobile-sidebar");
        var sidebarToggles = document.querySelectorAll("[data-sidebar-toggle], [data-public-sidebar-toggle]");
        var sidebarCloses = document.querySelectorAll("[data-sidebar-close], [data-sidebar-backdrop], [data-public-sidebar-close], [data-public-sidebar-backdrop]");

        if (sidebar && sidebarToggles.length) {
            var desktopQuery = window.matchMedia("(min-width: 769px)");

            function setSidebarOpen(isOpen) {
                var open = Boolean(isOpen) && !desktopQuery.matches;
                document.documentElement.classList.toggle("is-sidebar-open", open);
                document.body.classList.toggle("is-sidebar-open", open);

                sidebarToggles.forEach(function (button) {
                    button.setAttribute("aria-expanded", String(open));
                    button.setAttribute("aria-label", open ? "Close navigation menu" : "Open navigation menu");
                });
            }

            sidebarToggles.forEach(function (button) {
                button.addEventListener("click", function () {
                    setSidebarOpen(!document.body.classList.contains("is-sidebar-open"));
                });
            });

            sidebarCloses.forEach(function (control) {
                control.addEventListener("click", function () {
                    setSidebarOpen(false);
                });
            });

            sidebar.querySelectorAll("a").forEach(function (link) {
                link.addEventListener("click", function () {
                    setSidebarOpen(false);
                });
            });

            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape" && document.body.classList.contains("is-sidebar-open")) {
                    setSidebarOpen(false);
                }
            });

            window.addEventListener("resize", function () {
                if (desktopQuery.matches && document.body.classList.contains("is-sidebar-open")) {
                    setSidebarOpen(false);
                }
            });
        }

        var lastCsrfRefreshAt = Date.now();
        var csrfRefreshInFlight = false;

        function applyCsrfToken(token) {
            if (!token) {
                return;
            }

            document.querySelectorAll('input[name="_token"]').forEach(function (input) {
                input.value = token;
            });

            var meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) {
                meta.setAttribute("content", token);
            }

            document.querySelectorAll("[data-csrf-token]").forEach(function (el) {
                el.dataset.csrfToken = token;
            });
        }

        function refreshCsrfToken() {
            if (csrfRefreshInFlight || !window.fetch) {
                return;
            }
            csrfRefreshInFlight = true;

            window.fetch("/csrf-token", {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "Accept": "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                }
            })
                .then(function (response) {
                    return response.ok ? response.json() : null;
                })
                .then(function (data) {
                    if (data && data.token) {
                        applyCsrfToken(data.token);
                        lastCsrfRefreshAt = Date.now();
                    }
                })
                .catch(function () {})
                .finally(function () {
                    csrfRefreshInFlight = false;
                });
        }

        window.addEventListener("pageshow", function (event) {
            if (event.persisted) {
                refreshCsrfToken();
            }
        });

        document.addEventListener("visibilitychange", function () {
            if (document.visibilityState === "visible" && Date.now() - lastCsrfRefreshAt >= 300000) {
                refreshCsrfToken();
            }
        });

        window.addEventListener("focus", function () {
            if (Date.now() - lastCsrfRefreshAt >= 300000) {
                refreshCsrfToken();
            }
        });

        window.setInterval(function () {
            if (document.visibilityState !== "hidden") {
                refreshCsrfToken();
            }
        }, 1200000);
    });

    window.addEventListener("storage", function (event) {
        if (event.key !== storageKey) {
            return;
        }

        if (event.newValue === "dark") {
            document.documentElement.dataset.theme = "dark";
        } else {
            delete document.documentElement.dataset.theme;
        }

        document.querySelectorAll("[data-theme-toggle]").forEach(function (toggle) {
            var isDark = document.documentElement.dataset.theme === "dark";
            toggle.setAttribute("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");
            toggle.setAttribute("aria-pressed", String(isDark));
        });
    });
})();
