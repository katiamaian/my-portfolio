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
        var csrfUrlMeta = document.querySelector('meta[name="mpark-csrf-url"]');
        var csrfEndpoint = (csrfUrlMeta && csrfUrlMeta.getAttribute("content")) || "/csrf-token";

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

            window.fetch(csrfEndpoint, {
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
                    if (data) {
                        if (document.body.classList.contains("auth-page") && data.authenticated && data.redirect) {
                            window.location.replace(data.redirect);
                            return;
                        }
                        if ((document.body.classList.contains("admin-page") || document.body.classList.contains("customer-page")) && data.authenticated === false) {
                            window.location.replace("/login");
                            return;
                        }
                        if (data.token) {
                            applyCsrfToken(data.token);
                            lastCsrfRefreshAt = Date.now();
                        }
                    }
                })
                .catch(function () {})
                .finally(function () {
                    csrfRefreshInFlight = false;
                });
        }

        // Prevent Back button from exiting an authenticated dashboard back to Login/Register
        var isDashboardEntry = (document.body.classList.contains("admin-page") || document.body.classList.contains("customer-page")) &&
            (/\/(admin\/dashboard|dashboard)\/?$/.test(window.location.pathname));
        var refPath = "";
        try {
            refPath = document.referrer ? new URL(document.referrer).pathname : "";
        } catch (e) {}
        var fromNonAccountReferrer = !refPath || refPath === "/" || /\/(login|register|forgot-password|reset-password)\b/i.test(refPath);

        if (document.body.dataset.freshLogin === "1" || (isDashboardEntry && fromNonAccountReferrer)) {
            try {
                window.sessionStorage.setItem("mpark-dashboard-guard", "1");
            } catch (e) {}
        }

        if (isDashboardEntry) {
            var guardActive = false;
            try {
                guardActive = window.sessionStorage.getItem("mpark-dashboard-guard") === "1";
            } catch (e) {}

            function armDashboardGuard() {
                if (!guardActive || !window.history || !window.history.pushState) {
                    return;
                }
                if (!window.history.state || !window.history.state.mparkAuthGuard) {
                    window.history.pushState({ mparkAuthGuard: true }, "", window.location.href);
                }
            }

            if (guardActive && window.history && window.history.pushState) {
                armDashboardGuard();

                // Re-arm after first tap/touch so mobile browsers (Chrome Android / iOS) honor popstate
                ["pointerdown", "touchstart", "keydown"].forEach(function (evtName) {
                    window.addEventListener(evtName, armDashboardGuard, { once: true, passive: true });
                });

                window.addEventListener("popstate", function () {
                    var stillActive = false;
                    try {
                        stillActive = window.sessionStorage.getItem("mpark-dashboard-guard") === "1";
                    } catch (e) {}

                    if (stillActive) {
                        window.history.pushState({ mparkAuthGuard: true }, "", window.location.href);
                    }
                });
            }
        }

        document.querySelectorAll('form[action*="/logout"]').forEach(function (logoutForm) {
            logoutForm.addEventListener("submit", function () {
                try {
                    window.sessionStorage.removeItem("mpark-dashboard-guard");
                } catch (e) {}
            });
        });

        window.addEventListener("pageshow", function (event) {
            var navEntries = window.performance && window.performance.getEntriesByType
                ? window.performance.getEntriesByType("navigation")
                : [];
            var isBackForward = navEntries.length > 0 && navEntries[0].type === "back_forward";

            if (event.persisted || isBackForward || document.body.classList.contains("auth-page")) {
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
