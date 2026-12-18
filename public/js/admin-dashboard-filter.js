(function () {
    var root = document.querySelector("[data-admin-analytics-root]");
    if (!root) {
        return;
    }

    var analyticsUrl = root.dataset.analyticsUrl;
    var bookingsUrl = root.dataset.bookingsUrl;
    var refundsUrl = root.dataset.refundsUrl;
    var inboxUrl = root.dataset.inboxUrl;

    var periodButtons = Array.from(root.querySelectorAll("[data-period-btn]"));
    var prevButton = root.querySelector('[data-cal-nav="prev"]');
    var nextButton = root.querySelector('[data-cal-nav="next"]');
    var todayButton = root.querySelector("[data-cal-today]");
    var dateWrap = root.querySelector("[data-date-wrap]");
    var monthWrap = root.querySelector("[data-month-wrap]");
    var dateInput = root.querySelector("[data-cal-date-input]");
    var monthInput = root.querySelector("[data-cal-month-input]");
    var rangeLabel = root.querySelector("[data-cal-range-label]");
    var feedback = root.querySelector("[data-cal-feedback]");

    var state = {
        period: (root.querySelector(".admin-period-tab.is-active")?.dataset.periodBtn) || "month",
        date: (dateInput && dateInput.value) || "",
        prevDate: "",
        nextDate: "",
        loading: false
    };

    function formatMoney(amount) {
        return "₱" + Number(amount || 0).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatInt(num) {
        return Number(num || 0).toLocaleString("en-US");
    }

    function formatShortMoney(amount) {
        var val = Number(amount || 0);
        if (val >= 1000) {
            return "₱" + (val / 1000).toFixed(1) + "k";
        }
        return val > 0 ? "₱" + Math.round(val) : "₱0";
    }

    function plural(word, count) {
        return Number(count) === 1 ? word : word + "s";
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined && text !== null) {
            node.textContent = text;
        }
        return node;
    }

    function setText(selector, value) {
        var node = root.querySelector(selector);
        if (node) {
            node.textContent = value;
        }
    }

    function toggleCardClass(cardKey, className, active) {
        var node = root.querySelector('[data-kpi-card="' + cardKey + '"]');
        if (node) {
            node.classList.toggle(className, Boolean(active));
        }
    }

    function renderBarSeries(container, series, options) {
        if (!container) {
            return;
        }
        container.innerHTML = "";
        if (options.periodClass) {
            container.className = "admin-bar-chart is-dynamic is-" + options.periodClass;
        }

        series.forEach(function (item, idx) {
            var rev = Number(item.revenue || 0);
            var bks = Number(item.bookings || 0);
            var col = el("div", "admin-bar-col " + (rev > 0 ? "is-nonzero" : "is-zero"));
            col.style.setProperty("--bar-index", String(idx));
            col.title = (item.full_label || item.label) + ": " + formatMoney(rev) + " (" + bks + " " + plural("booking", bks) + ")";

            var amountText = "";
            if (options.compactZero) {
                amountText = rev > 0 ? formatShortMoney(rev) : "";
            } else {
                amountText = formatShortMoney(rev);
            }
            col.appendChild(el("span", "admin-bar-amount", amountText));

            var track = el("div", "admin-bar-track");
            var fill = el("div", "admin-bar-fill");
            fill.style.height = (Number(item.revenue_pct || 0)) + "%";
            track.appendChild(fill);
            col.appendChild(track);

            col.appendChild(el("strong", "admin-bar-label", item.short_label !== undefined ? item.short_label : item.label));

            var countText = "";
            if (options.compactCount) {
                countText = bks > 0 ? bks + "b" : "";
            } else {
                countText = bks + " " + (bks === 1 ? "bk" : "bks");
            }
            col.appendChild(el("small", "admin-bar-count", countText));
            container.appendChild(col);
        });
    }

    function renderCategoryBreakdown(rows) {
        var container = root.querySelector("[data-category-breakdown]");
        if (!container) {
            return;
        }
        container.innerHTML = "";
        rows.forEach(function (row, idx) {
            var rowEl = el("div", "admin-category-row");
            rowEl.style.setProperty("--bar-index", String(idx));
            var meta = el("div", "admin-category-meta");
            meta.appendChild(el("strong", "", row.label));
            meta.appendChild(el(
                "span",
                "",
                row.count + " " + plural("booking", row.count) + " (" + row.share + "%) · " + formatMoney(row.approved_total) + " approved"
            ));
            rowEl.appendChild(meta);

            var track = el("div", "admin-progress-track");
            var fill = el("div", "admin-progress-fill");
            fill.style.width = row.share + "%";
            track.appendChild(fill);
            rowEl.appendChild(track);
            container.appendChild(rowEl);
        });
    }

    function renderSchedule(items) {
        var container = root.querySelector("[data-schedule-container]");
        if (!container) {
            return;
        }
        container.innerHTML = "";
        if (!items || items.length === 0) {
            container.appendChild(el("p", "admin-panel-empty", "No approved check-ins or events scheduled in this period."));
            return;
        }
        var list = el("ul", "admin-activity-list");
        items.forEach(function (b) {
            var li = el("li", "admin-activity-item");
            var left = el("div");
            left.appendChild(el("strong", "", b.item_name || "Resort booking"));
            left.appendChild(el("p", "", (b.customer_name || "Guest") + " · " + b.guests + " " + plural("guest", b.guests)));
            li.appendChild(left);

            var right = el("div", "admin-activity-meta");
            if (b.event_hall_id) {
                right.appendChild(el("span", "admin-badge", b.event_date || ""));
                right.appendChild(el("small", "", String(b.start_time || "").slice(0, 5) + "–" + String(b.end_time || "").slice(0, 5)));
            } else {
                right.appendChild(el("span", "admin-badge", (b.check_in || "") + " – " + (b.check_out || "")));
            }
            li.appendChild(right);
            list.appendChild(li);
        });
        container.appendChild(list);
    }

    function renderPending(bookings, refunds) {
        var container = root.querySelector("[data-pending-container]");
        if (!container) {
            return;
        }
        container.innerHTML = "";
        if ((!bookings || bookings.length === 0) && (!refunds || refunds.length === 0)) {
            container.appendChild(el("p", "admin-panel-empty", "No pending booking or refund requests in this period."));
            return;
        }
        var list = el("ul", "admin-activity-list");
        (bookings || []).forEach(function (b) {
            var li = el("li", "admin-activity-item");
            var left = el("div");
            left.appendChild(el("span", "admin-queue-tag", "Booking"));
            left.appendChild(document.createTextNode(" "));
            left.appendChild(el("strong", "", b.item_name || "Resort item"));
            left.appendChild(el("p", "", (b.customer_name || "Guest") + " · " + formatMoney(b.total_price)));
            li.appendChild(left);

            var cta = el("a", "admin-inline-cta", "Review");
            cta.href = bookingsUrl;
            li.appendChild(cta);
            list.appendChild(li);
        });
        (refunds || []).forEach(function (r) {
            var li = el("li", "admin-activity-item");
            var left = el("div");
            left.appendChild(el("span", "admin-queue-tag is-refund", "Refund"));
            left.appendChild(document.createTextNode(" "));
            left.appendChild(el("strong", "", r.item_name || "Booking refund"));
            left.appendChild(el("p", "", (r.customer_name || "Guest") + " · Requested " + formatMoney(r.requested_amount)));
            li.appendChild(left);

            var cta = el("a", "admin-inline-cta", "Review");
            cta.href = refundsUrl;
            li.appendChild(cta);
            list.appendChild(li);
        });
        container.appendChild(list);
    }

    function renderTopListings(items) {
        var container = root.querySelector("[data-top-listings-container]");
        if (!container) {
            return;
        }
        container.innerHTML = "";
        if (!items || items.length === 0) {
            container.appendChild(el("p", "admin-panel-empty", "No bookings recorded in this period."));
            return;
        }
        var list = el("ul", "admin-activity-list");
        items.forEach(function (item) {
            var li = el("li", "admin-activity-item");
            var left = el("div");
            left.appendChild(el("span", "admin-queue-tag", item.category_label));
            left.appendChild(document.createTextNode(" "));
            left.appendChild(el("strong", "", item.item_name || "Resort unit"));
            left.appendChild(el("p", "", formatMoney(item.approved_revenue) + " approved revenue"));
            li.appendChild(left);
            li.appendChild(el("span", "admin-badge", item.booking_count + " " + plural("booking", item.booking_count)));
            list.appendChild(li);
        });
        container.appendChild(list);
    }

    function renderCheckOuts(items) {
        var container = root.querySelector("[data-checkouts-container]");
        if (!container) {
            return;
        }
        container.innerHTML = "";
        if (!items || items.length === 0) {
            container.appendChild(el("p", "admin-panel-empty", "No guests checked out in this period."));
            return;
        }
        var list = el("ul", "admin-activity-list is-two-column");
        items.forEach(function (c) {
            var li = el("li", "admin-activity-item");
            var left = el("div");
            left.appendChild(el("span", "admin-queue-tag", c.category_label));
            left.appendChild(document.createTextNode(" "));
            left.appendChild(el("strong", "", c.customer_name || "Guest"));
            left.appendChild(el("p", "", (c.item_name || "Resort booking") + " · " + (c.customer_email || "")));
            li.appendChild(left);

            var right = el("div", "admin-activity-meta");
            right.appendChild(el("span", "admin-badge", "Checked out"));
            right.appendChild(el("small", "", c.checked_out_at ? String(c.checked_out_at).slice(0, 16) : ""));
            li.appendChild(right);
            list.appendChild(li);
        });
        container.appendChild(list);
    }

    function renderChats(items) {
        var container = root.querySelector("[data-chats-container]");
        if (!container) {
            return;
        }
        container.innerHTML = "";
        if (!items || items.length === 0) {
            container.appendChild(el("p", "admin-panel-empty", "No customer message activity in this period."));
            return;
        }
        var list = el("ul", "admin-activity-list is-two-column");
        items.forEach(function (t) {
            var li = el("li", "admin-activity-item");
            var left = el("div", "admin-chat-preview-copy");
            var strong = el("strong", "", t.customer_name || "Guest");
            if (Number(t.unread_count) > 0) {
                strong.appendChild(document.createTextNode(" "));
                strong.appendChild(el("span", "admin-unread-pill", t.unread_count + " new"));
            }
            left.appendChild(strong);
            left.appendChild(el("p", "", String(t.last_message || "No messages yet").slice(0, 72)));
            li.appendChild(left);

            var cta = el("a", "admin-inline-cta", "Reply");
            cta.href = inboxUrl + "/" + t.customer_id;
            li.appendChild(cta);
            list.appendChild(li);
        });
        container.appendChild(list);
    }

    function syncFilterControls(filter) {
        state.period = filter.period;
        state.date = filter.date;
        state.prevDate = filter.prev_date;
        state.nextDate = filter.next_date;

        periodButtons.forEach(function (btn) {
            var active = btn.dataset.periodBtn === filter.period;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-selected", String(active));
        });

        if (dateWrap && monthWrap) {
            dateWrap.hidden = filter.period === "month";
            monthWrap.hidden = filter.period !== "month";
        }
        if (dateInput) {
            dateInput.value = filter.date;
        }
        if (monthInput) {
            monthInput.value = filter.month;
        }
        if (rangeLabel) {
            rangeLabel.textContent = filter.label;
        }
        if (todayButton && filter.today) {
            todayButton.dataset.calToday = filter.today;
        }
    }

    function applyPayload(data) {
        var f = data.filter;
        var k = data.kpis;
        syncFilterControls(f);

        setText('[data-kpi="net_revenue"]', formatMoney(k.net_revenue));
        setText('[data-kpi-meta="revenue"]', "Gross " + formatMoney(k.gross_revenue) + " · Refunded " + formatMoney(k.approved_refunds));
        setText('[data-kpi="total_transactions"]', formatInt(k.total_transactions));
        setText('[data-kpi="completed_transactions"]', formatInt(k.completed_transactions));
        setText('[data-kpi-meta="completed"]', formatInt(k.approved_bookings) + " approved · " + formatInt(k.checked_out) + " checked out");
        setText('[data-kpi="pending_bookings"]', formatInt(k.pending_bookings));
        setText('[data-kpi="cancelled_transactions"]', formatInt(k.cancelled_transactions));
        setText('[data-kpi-meta="cancelled"]', formatInt(k.rejected_transactions) + " rejected in period");
        setText('[data-kpi="customers_total"]', formatInt(k.customers_total));
        setText('[data-kpi-meta="customers"]', "+" + formatInt(k.customers) + " joined in selected period");
        setText('[data-kpi="pending_refunds"]', formatInt(k.pending_refunds));
        setText('[data-kpi="unread_messages"]', formatInt(k.unread_messages));
        setText('[data-kpi="inventory"]', k.available_units + " / " + k.total_units);
        setText('[data-kpi-meta="inventory"]', k.maintenance_units + " in maintenance");

        toggleCardClass("pending_bookings", "is-highlight", k.pending_bookings > 0);
        toggleCardClass("pending_refunds", "is-warning", k.pending_refunds > 0);
        toggleCardClass("unread_messages", "is-highlight", k.unread_messages > 0);

        var dynEyebrow = f.period === "day" ? "HOURLY BREAKDOWN" : (f.period === "week" ? "MONDAY – SUNDAY BREAKDOWN" : "DAILY MONTH BREAKDOWN");
        var dynTitle = (f.period === "day" ? "Hourly activity" : (f.period === "week" ? "Daily activity (Mon–Sun)" : "Daily activity")) + " · " + f.label;
        setText("[data-dynamic-eyebrow]", dynEyebrow);
        setText("[data-dynamic-title]", dynTitle);
        setText("[data-dynamic-pill]", "Period net: " + formatMoney(k.net_revenue));
        setText("[data-weekly-pill]", "Selected week: " + formatMoney(k.this_week_revenue));
        setText("[data-monthly-pill]", "Selected month: " + formatMoney(k.this_month_revenue));
        setText("[data-snapshot-pill]", f.label);

        setText('[data-snap="check_ins"]', formatInt(data.todaySnapshot.check_ins));
        setText('[data-snap="check_outs"]', formatInt(data.todaySnapshot.check_outs));
        setText('[data-snap="events"]', formatInt(data.todaySnapshot.events));
        setText('[data-snap="pending_verification"]', formatInt(data.paymentCounts.pending_verification));
        setText('[data-snap="paid"]', formatInt(data.paymentCounts.paid));
        setText('[data-snap="refunded"]', formatInt(data.paymentCounts.refunded));

        renderBarSeries(root.querySelector("[data-dynamic-chart]"), data.dynamicSeries || [], {
            periodClass: f.period,
            compactZero: f.period !== "week",
            compactCount: f.period !== "week"
        });
        renderBarSeries(root.querySelector("[data-weekly-chart]"), data.weeklySeries || [], {
            compactZero: false,
            compactCount: false
        });
        renderBarSeries(root.querySelector("[data-monthly-chart]"), data.monthlySeries || [], {
            compactZero: false,
            compactCount: false
        });

        renderCategoryBreakdown(data.categoryBreakdown || []);
        renderSchedule(data.upcomingBookings || []);
        renderPending(data.pendingBookings || [], data.pendingRefunds || []);
        renderTopListings(data.topListings || []);
        renderCheckOuts(data.recentCheckOuts || []);
        renderChats(data.recentChats || []);
    }

    function loadAnalytics(period, dateValue) {
        if (!analyticsUrl) {
            return;
        }
        state.loading = true;
        root.classList.add("is-analytics-loading");
        if (feedback) {
            feedback.textContent = "Updating...";
        }

        var params = new URLSearchParams({ period: period, date: dateValue });
        fetch(analyticsUrl + "?" + params.toString(), {
            headers: {
                "Accept": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            },
            credentials: "same-origin"
        }).then(function (response) {
            if (!response.ok) {
                throw new Error("Could not load analytics.");
            }
            return response.json();
        }).then(function (data) {
            applyPayload(data);
            if (feedback) {
                feedback.textContent = data.filter.timezone + " · Updated";
            }
            if (window.history && window.history.replaceState) {
                var pageUrl = new URL(window.location.href);
                pageUrl.searchParams.set("period", data.filter.period);
                pageUrl.searchParams.set("date", data.filter.date);
                window.history.replaceState({}, "", pageUrl.toString());
            }
        }).catch(function () {
            if (feedback) {
                feedback.textContent = "Could not refresh analytics. Try again.";
            }
        }).finally(function () {
            state.loading = false;
            root.classList.remove("is-analytics-loading");
        });
    }

    periodButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            var nextPeriod = btn.dataset.periodBtn;
            if (nextPeriod) {
                loadAnalytics(nextPeriod, state.date || (dateInput && dateInput.value) || "");
            }
        });
    });

    if (prevButton) {
        prevButton.addEventListener("click", function () {
            if (state.prevDate) {
                loadAnalytics(state.period, state.prevDate);
            } else {
                loadAnalytics(state.period, state.date);
            }
        });
    }

    if (nextButton) {
        nextButton.addEventListener("click", function () {
            if (state.nextDate) {
                loadAnalytics(state.period, state.nextDate);
            } else {
                loadAnalytics(state.period, state.date);
            }
        });
    }

    if (todayButton) {
        todayButton.addEventListener("click", function () {
            loadAnalytics(state.period, todayButton.dataset.calToday || "");
        });
    }

    if (dateInput) {
        dateInput.addEventListener("change", function () {
            if (dateInput.value) {
                loadAnalytics(state.period, dateInput.value);
            }
        });
    }

    if (monthInput) {
        monthInput.addEventListener("change", function () {
            if (monthInput.value) {
                loadAnalytics("month", monthInput.value + "-01");
            }
        });
    }

    // Initialize prev/next targets cleanly on first load
    fetch(analyticsUrl + "?" + new URLSearchParams({ period: state.period, date: state.date }).toString(), {
        headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin"
    }).then(function (res) { return res.ok ? res.json() : null; }).then(function (data) {
        if (data && data.filter) {
            state.prevDate = data.filter.prev_date;
            state.nextDate = data.filter.next_date;
        }
    }).catch(function () {});
})();
