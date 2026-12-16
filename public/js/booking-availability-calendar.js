(function () {
    var root = document.querySelector("[data-avail-cal-root]");
    if (!root) {
        return;
    }

    var calUrl = root.dataset.calUrl;
    var csrfToken = root.dataset.csrfToken || "";
    var initialEl = root.querySelector("[data-avail-cal-initial]");
    var canvas = root.querySelector("[data-avail-canvas]");
    var facilitiesGrid = root.querySelector("[data-avail-facilities-grid]");
    var rangeLabel = root.querySelector("[data-avail-range-label]");
    var facDateLabel = root.querySelector("[data-avail-facility-date]");

    var viewButtons = Array.from(root.querySelectorAll("[data-avail-view]"));
    var catButtons = Array.from(root.querySelectorAll("[data-avail-cat]"));
    var prevBtn = root.querySelector('[data-avail-nav="prev"]');
    var nextBtn = root.querySelector('[data-avail-nav="next"]');
    var todayBtn = root.querySelector("[data-avail-today]");
    var dateInput = root.querySelector("[data-avail-date-input]");
    var searchInput = root.querySelector("[data-avail-search]");
    var statusSelect = root.querySelector("[data-avail-status-select]");
    var facilitySelect = root.querySelector("[data-avail-facility-select]");

    var modal = document.getElementById("cal-event-modal");
    var modalFeedback = modal ? modal.querySelector("[data-cal-modal-feedback]") : null;
    var modalActions = modal ? modal.querySelector("[data-cal-modal-actions]") : null;
    var modalEditForm = modal ? modal.querySelector("[data-cal-edit-form]") : null;
    var btnApprove = modal ? modal.querySelector("[data-cal-action-approve]") : null;
    var btnCheckIn = modal ? modal.querySelector("[data-cal-action-checkin]") : null;
    var btnReject = modal ? modal.querySelector("[data-cal-action-reject]") : null;
    var btnEdit = modal ? modal.querySelector("[data-cal-action-edit]") : null;
    var btnCancel = modal ? modal.querySelector("[data-cal-action-cancel]") : null;
    var btnView = modal ? modal.querySelector("[data-cal-action-view]") : null;
    var editCancelBtn = modal ? modal.querySelector("[data-cal-edit-cancel]") : null;
    var editFacilitySelect = modal ? modal.querySelector("[data-cal-edit-facility]") : null;
    var editCheckIn = modal ? modal.querySelector("[data-cal-edit-checkin]") : null;
    var editCheckOut = modal ? modal.querySelector("[data-cal-edit-checkout]") : null;
    var editEventDate = modal ? modal.querySelector("[data-cal-edit-eventdate]") : null;
    var editStartTime = modal ? modal.querySelector("[data-cal-edit-starttime]") : null;
    var editEndTime = modal ? modal.querySelector("[data-cal-edit-endtime]") : null;
    var editGuests = modal ? modal.querySelector("[data-cal-edit-guests]") : null;

    var payload = {};
    if (initialEl && initialEl.textContent) {
        try {
            payload = JSON.parse(initialEl.textContent);
        } catch (e) {
            payload = {};
        }
    }

    var state = {
        view: payload.view || "month",
        date: payload.date || "",
        category: (payload.filters && payload.filters.category) || "all",
        status: (payload.filters && payload.filters.status) || "all",
        facility: (payload.filters && payload.filters.facility) || "all",
        q: (payload.filters && payload.filters.q) || ""
    };

    var activeEvent = null;
    var searchTimer = null;

    function formatMoney(amount) {
        return "₱" + Number(amount || 0).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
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

    function eventTouchesDay(ev, dayStr) {
        return ev.start_date <= dayStr && ev.end_date >= dayStr;
    }

    function eventsForDay(events, dayStr) {
        return (events || []).filter(function (ev) {
            return eventTouchesDay(ev, dayStr);
        });
    }

    function setModalFeedback(message, isError) {
        if (!modalFeedback) {
            return;
        }
        if (!message) {
            modalFeedback.hidden = true;
            modalFeedback.textContent = "";
            return;
        }
        modalFeedback.textContent = message;
        modalFeedback.className = "avail-modal-feedback " + (isError ? "is-error" : "is-success");
        modalFeedback.hidden = false;
    }

    function closeEventModal() {
        if (!modal) {
            return;
        }
        modal.hidden = true;
        document.body.style.overflow = "";
        activeEvent = null;
        if (modalEditForm) {
            modalEditForm.hidden = true;
        }
        if (modalActions) {
            modalActions.hidden = false;
        }
        setModalFeedback("", false);
    }

    function toggleEditScheduleFields(facilityKey) {
        if (!modalEditForm) {
            return;
        }
        var isEvent = String(facilityKey || "").indexOf("events:") === 0;
        modalEditForm.querySelectorAll("[data-cal-edit-stay-wrap]").forEach(function (n) {
            n.hidden = isEvent;
        });
        modalEditForm.querySelectorAll("[data-cal-edit-event-wrap]").forEach(function (n) {
            n.hidden = !isEvent;
        });
    }

    function openEventModal(ev) {
        if (!modal || !ev) {
            return;
        }
        activeEvent = ev;
        setModalFeedback("", false);

        if (modalEditForm) {
            modalEditForm.hidden = true;
        }
        if (modalActions) {
            modalActions.hidden = false;
        }

        var avatar = modal.querySelector("[data-cal-modal-avatar]");
        if (avatar) {
            avatar.innerHTML = "";
            if (ev.customer_photo_url) {
                var img = document.createElement("img");
                img.src = ev.customer_photo_url;
                img.alt = ev.customer_name;
                avatar.appendChild(img);
            } else {
                avatar.textContent = ev.customer_initial || "G";
            }
        }

        var fields = {
            reference: ev.reference,
            customer_name: ev.customer_name,
            contact: ev.customer_email + (ev.customer_phone ? " · " + ev.customer_phone : ""),
            category_label: ev.category_label,
            facility_name: ev.facility_name + (ev.event_type ? " (" + ev.event_type + ")" : ""),
            duration_label: ev.duration_label || "Standard stay",
            booking_date: ev.category_key === "events" ? (ev.event_date || ev.start_date) : ((ev.check_in || ev.start_date) + " → " + (ev.check_out || ev.end_date)),
            starts_at_label: ev.starts_at_label,
            ends_at_label: ev.ends_at_label,
            checkin_state: ev.checked_in_at ? "Checked in · " + ev.checked_in_at : (ev.db_status === "approved" ? "Awaiting Admin arrival confirmation" : "—"),
            guests: String(ev.guests),
            payment_status: ev.payment_status_label + (ev.payment_reference ? " · Ref: " + ev.payment_reference : ""),
            total_price: formatMoney(ev.total_price)
        };
        Object.keys(fields).forEach(function (key) {
            var target = modal.querySelector('[data-cal-modal-field="' + key + '"]');
            if (target) {
                target.textContent = fields[key];
            }
        });

        var statusPill = modal.querySelector("[data-cal-modal-status]");
        if (statusPill) {
            statusPill.className = "avail-status-pill is-" + ev.calendar_status;
            statusPill.textContent = ev.status_label;
        }

        if (btnView) {
            btnView.href = ev.bookings_url;
        }
        if (btnApprove) {
            btnApprove.hidden = !ev.can_approve;
            btnApprove.disabled = !ev.has_verified_payment;
            btnApprove.title = ev.has_verified_payment ? "" : "Full payment verification required before approval";
        }
        if (btnCheckIn) {
            btnCheckIn.hidden = !ev.can_check_in;
            btnCheckIn.disabled = false;
        }
        if (btnReject) {
            btnReject.hidden = !ev.can_reject;
            btnReject.disabled = false;
        }
        if (btnEdit) {
            btnEdit.hidden = !ev.can_edit;
        }
        if (btnCancel) {
            btnCancel.hidden = !ev.can_cancel;
            btnCancel.disabled = false;
        }

        // Pre-fill Edit Reservation form
        if (editFacilitySelect) {
            editFacilitySelect.innerHTML = "";
            (payload.facilities || []).forEach(function (fac) {
                var opt = document.createElement("option");
                opt.value = fac.key;
                opt.textContent = fac.category_label + ": " + fac.name + " (Max " + fac.capacity + ")";
                if (fac.key === ev.facility_key) {
                    opt.selected = true;
                }
                editFacilitySelect.appendChild(opt);
            });
            toggleEditScheduleFields(ev.facility_key);
        }
        if (editCheckIn) {
            editCheckIn.value = ev.check_in || ev.start_date || "";
        }
        if (editCheckOut) {
            editCheckOut.value = ev.check_out || ev.end_date || "";
        }
        if (editEventDate) {
            editEventDate.value = ev.event_date || ev.start_date || "";
        }
        if (editStartTime) {
            editStartTime.value = ev.start_time || "09:00";
        }
        if (editEndTime) {
            editEndTime.value = ev.end_time || "17:00";
        }
        if (editGuests) {
            editGuests.value = String(ev.guests || 1);
        }

        modal.hidden = false;
        document.body.style.overflow = "hidden";
    }

    function renderEventPill(ev, compact) {
        var btn = el("button", "avail-event-pill is-" + ev.calendar_status);
        btn.type = "button";
        var title = compact
            ? ev.facility_name + " · " + ev.customer_name
            : ev.reference + " · " + ev.facility_name + " (" + ev.customer_name + ")";
        btn.appendChild(el("span", "avail-event-title", title));
        if (!compact) {
            btn.appendChild(el("small", "avail-event-meta", ev.time_label + " · " + ev.status_short));
        }
        btn.addEventListener("click", function () {
            openEventModal(ev);
        });
        return btn;
    }

    function renderMonthView(data) {
        var wrap = el("div", "avail-month-wrap");
        var head = el("div", "avail-weekdays");
        ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].forEach(function (d) {
            head.appendChild(el("div", "avail-weekday", d));
        });
        wrap.appendChild(head);

        var grid = el("div", "avail-month-grid");
        (data.days || []).forEach(function (day) {
            var cell = el("div", "avail-day-cell" + (day.is_today ? " is-today" : "") + (!day.in_month ? " is-outside" : ""));
            var top = el("div", "avail-day-top");
            var numBtn = el("button", "avail-day-num", String(day.day_num));
            numBtn.type = "button";
            numBtn.title = "Inspect " + day.label;
            numBtn.addEventListener("click", function () {
                loadCalendar({ view: "day", date: day.date });
            });
            top.appendChild(numBtn);

            var dayEvents = eventsForDay(data.events, day.date);
            if (dayEvents.length > 0) {
                top.appendChild(el("span", "avail-day-count", String(dayEvents.length)));
            }
            cell.appendChild(top);

            var list = el("div", "avail-day-events");
            dayEvents.slice(0, 3).forEach(function (ev) {
                list.appendChild(renderEventPill(ev, true));
            });
            if (dayEvents.length > 3) {
                var more = el("button", "avail-more-btn", "+" + (dayEvents.length - 3) + " more");
                more.type = "button";
                more.addEventListener("click", function () {
                    loadCalendar({ view: "day", date: day.date });
                });
                list.appendChild(more);
            }
            cell.appendChild(list);
            grid.appendChild(cell);
        });
        wrap.appendChild(grid);
        canvas.appendChild(wrap);
    }

    function renderWeekView(data) {
        var grid = el("div", "avail-week-grid");
        (data.days || []).forEach(function (day) {
            var col = el("div", "avail-week-col" + (day.is_today ? " is-today" : ""));
            var colHead = el("button", "avail-week-head");
            colHead.type = "button";
            colHead.appendChild(el("span", "", day.day_name));
            colHead.appendChild(el("strong", "", day.label));
            colHead.addEventListener("click", function () {
                loadCalendar({ view: "day", date: day.date });
            });
            col.appendChild(colHead);

            var body = el("div", "avail-week-body");
            var dayEvents = eventsForDay(data.events, day.date);
            if (!dayEvents.length) {
                body.appendChild(el("p", "avail-empty-slot", "All clear"));
            } else {
                dayEvents.forEach(function (ev) {
                    body.appendChild(renderEventPill(ev, false));
                });
            }
            col.appendChild(body);
            grid.appendChild(col);
        });
        canvas.appendChild(grid);
    }

    function renderDayView(data) {
        var dayStr = data.date;
        var dayEvents = eventsForDay(data.events, dayStr);
        var wrap = el("div", "avail-day-agenda");
        if (!dayEvents.length) {
            var empty = el("div", "monitoring-empty-state");
            empty.appendChild(el("strong", "", "No reservations matching these filters on " + data.range_label));
            empty.appendChild(el("p", "", "Check facility slots below or switch dates/filters."));
            wrap.appendChild(empty);
        } else {
            dayEvents.forEach(function (ev) {
                var row = el("button", "avail-agenda-row is-" + ev.calendar_status);
                row.type = "button";

                var left = el("div", "avail-agenda-left");
                var av = el("span", "monitoring-avatar");
                if (ev.customer_photo_url) {
                    var img = document.createElement("img");
                    img.src = ev.customer_photo_url;
                    img.alt = ev.customer_name;
                    av.appendChild(img);
                } else {
                    av.textContent = ev.customer_initial || "G";
                }
                var copy = el("div", "avail-agenda-copy");
                copy.appendChild(el("strong", "", ev.facility_name + " · " + ev.customer_name));
                copy.appendChild(el("small", "", ev.reference + " · " + ev.category_label + " · " + ev.time_label + " · " + ev.guests + " guests"));
                left.appendChild(av);
                left.appendChild(copy);

                var pill = el("span", "avail-status-pill is-" + ev.calendar_status, ev.status_label);
                row.appendChild(left);
                row.appendChild(pill);
                row.addEventListener("click", function () {
                    openEventModal(ev);
                });
                wrap.appendChild(row);
            });
        }
        canvas.appendChild(wrap);
    }

    function renderFacilities(data) {
        if (!facilitiesGrid) {
            return;
        }
        facilitiesGrid.innerHTML = "";
        var items = data.facilityAvailability || [];
        if (!items.length) {
            facilitiesGrid.appendChild(el("p", "admin-panel-empty", "No facilities match the active filter."));
            return;
        }
        items.forEach(function (fac) {
            var card = el("div", "avail-fac-card is-" + fac.availability_state);
            var head = el("div", "avail-fac-head");
            var title = el("div");
            title.appendChild(el("span", "avail-fac-type", fac.category_label + " · Cap " + fac.capacity));
            title.appendChild(el("strong", "", fac.name));
            var badge = el("span", "avail-fac-badge is-" + fac.availability_state, fac.availability_label);
            head.appendChild(title);
            head.appendChild(badge);
            card.appendChild(head);

            var slotsWrap = el("div", "avail-slots-row");
            (fac.slots || []).forEach(function (slot) {
                slotsWrap.appendChild(el(
                    "span",
                    "avail-slot-chip " + (slot.available ? "is-free" : "is-busy"),
                    slot.label + (slot.available ? " · Open" : " · Busy")
                ));
            });
            card.appendChild(slotsWrap);
            facilitiesGrid.appendChild(card);
        });
    }

    function render(data) {
        payload = data;
        state.view = data.view;
        state.date = data.date;
        if (data.filters) {
            state.category = data.filters.category;
            state.status = data.filters.status;
            state.facility = data.filters.facility;
            state.q = data.filters.q;
        }

        viewButtons.forEach(function (btn) {
            var active = btn.dataset.availView === state.view;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-selected", active ? "true" : "false");
        });

        catButtons.forEach(function (btn) {
            var active = btn.dataset.availCat === state.category;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-selected", active ? "true" : "false");
        });

        if (dateInput) {
            dateInput.value = state.date;
        }
        if (rangeLabel) {
            rangeLabel.textContent = data.range_label || "";
        }
        if (facDateLabel) {
            facDateLabel.textContent = "For " + state.date;
        }

        var sum = data.summary || {};
        ["total_bookings", "available_facilities", "reserved_facilities", "pending_reservations", "occupied_facilities"].forEach(function (k) {
            var node = root.querySelector('[data-cal-sum="' + k + '"]');
            if (node) {
                node.textContent = String(sum[k] !== undefined ? sum[k] : 0);
            }
        });

        if (canvas) {
            canvas.innerHTML = "";
            if (state.view === "day") {
                renderDayView(data);
            } else if (state.view === "week") {
                renderWeekView(data);
            } else {
                renderMonthView(data);
            }
        }

        renderFacilities(data);
    }

    function loadCalendar(overrides) {
        if (overrides) {
            Object.assign(state, overrides);
        }
        if (!calUrl) {
            return Promise.resolve();
        }
        root.classList.add("is-cal-loading");
        var params = new URLSearchParams({
            view: state.view,
            date: state.date,
            category: state.category,
            status: state.status,
            facility: state.facility,
            q: state.q
        });
        return fetch(calUrl + "?" + params.toString(), {
            headers: {
                "Accept": "application/json",
                "X-Requested-With": "XMLHttpRequest"
            },
            credentials: "same-origin"
        }).then(function (res) {
            if (!res.ok) {
                return null;
            }
            return res.json();
        }).then(function (data) {
            if (data) {
                render(data);
            }
        }).finally(function () {
            root.classList.remove("is-cal-loading");
        });
    }

    function sendMutation(url, method, body) {
        setModalFeedback("", false);
        return fetch(url, {
            method: method,
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest"
            },
            credentials: "same-origin",
            body: body ? JSON.stringify(body) : null
        }).then(function (res) {
            return res.json().catch(function () {
                return {};
            }).then(function (json) {
                if (!res.ok) {
                    var errMsg = json.message || "Request could not be completed.";
                    if (json.errors) {
                        var firstKey = Object.keys(json.errors)[0];
                        if (firstKey && json.errors[firstKey] && json.errors[firstKey][0]) {
                            errMsg = json.errors[firstKey][0];
                        }
                    }
                    throw new Error(errMsg);
                }
                return json;
            });
        });
    }

    // Bind Controls
    viewButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            loadCalendar({ view: btn.dataset.availView || "month" });
        });
    });

    catButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            loadCalendar({ category: btn.dataset.availCat || "all" });
        });
    });

    if (prevBtn) {
        prevBtn.addEventListener("click", function () {
            if (payload.prev_date) {
                loadCalendar({ date: payload.prev_date });
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener("click", function () {
            if (payload.next_date) {
                loadCalendar({ date: payload.next_date });
            }
        });
    }

    if (todayBtn) {
        todayBtn.addEventListener("click", function () {
            loadCalendar({ date: todayBtn.dataset.availToday || payload.today || state.date });
        });
    }

    if (dateInput) {
        dateInput.addEventListener("change", function () {
            if (dateInput.value) {
                loadCalendar({ date: dateInput.value });
            }
        });
    }

    if (statusSelect) {
        statusSelect.addEventListener("change", function () {
            loadCalendar({ status: statusSelect.value || "all" });
        });
    }

    if (facilitySelect) {
        facilitySelect.addEventListener("change", function () {
            loadCalendar({ facility: facilitySelect.value || "all" });
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", function () {
            if (searchTimer) {
                window.clearTimeout(searchTimer);
            }
            searchTimer = window.setTimeout(function () {
                loadCalendar({ q: searchInput.value.trim() });
            }, 260);
        });
    }

    if (modal) {
        modal.querySelectorAll("[data-cal-modal-close]").forEach(function (btn) {
            btn.addEventListener("click", closeEventModal);
        });
        document.addEventListener("keydown", function (ev) {
            if (ev.key === "Escape" && !modal.hidden) {
                closeEventModal();
            }
        });
    }

    if (btnApprove) {
        btnApprove.addEventListener("click", function () {
            if (!activeEvent) {
                return;
            }
            btnApprove.disabled = true;
            sendMutation("/admin/bookings/" + activeEvent.id + "/status", "PATCH", { status: "approved" })
                .then(function (json) {
                    setModalFeedback(json.message || "Booking approved.", false);
                    window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                    return loadCalendar();
                })
                .then(function () {
                    var updated = (payload.events || []).find(function (e) {
                        return e.id === activeEvent.id;
                    });
                    if (updated) {
                        openEventModal(updated);
                        setModalFeedback("Booking approved.", false);
                    }
                })
                .catch(function (err) {
                    setModalFeedback(err.message, true);
                    btnApprove.disabled = false;
                });
        });
    }

    if (btnCheckIn) {
        btnCheckIn.addEventListener("click", function () {
            if (!activeEvent) {
                return;
            }
            var targetId = activeEvent.id;
            btnCheckIn.disabled = true;
            sendMutation(activeEvent.check_in_url || ("/admin/bookings/" + targetId + "/check-in"), "POST", {})
                .then(function (json) {
                    window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                    return loadCalendar().then(function () {
                        var refreshed = (payload.events || []).find(function (e) {
                            return e.id === targetId;
                        });
                        if (refreshed) {
                            openEventModal(refreshed);
                            setModalFeedback(json.message || "Arrival confirmed.", false);
                        } else {
                            closeEventModal();
                        }
                    });
                })
                .catch(function (err) {
                    setModalFeedback(err.message, true);
                    btnCheckIn.disabled = false;
                });
        });
    }

    if (btnReject) {
        btnReject.addEventListener("click", function () {
            if (!activeEvent) {
                return;
            }
            btnReject.disabled = true;
            sendMutation("/admin/bookings/" + activeEvent.id + "/status", "PATCH", { status: "rejected" })
                .then(function () {
                    window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                    closeEventModal();
                    return loadCalendar();
                })
                .catch(function (err) {
                    setModalFeedback(err.message, true);
                    btnReject.disabled = false;
                });
        });
    }

    if (btnCancel) {
        btnCancel.addEventListener("click", function () {
            if (!activeEvent) {
                return;
            }
            btnCancel.disabled = true;
            sendMutation("/admin/bookings/" + activeEvent.id + "/cancel", "POST", {})
                .then(function () {
                    window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                    closeEventModal();
                    return loadCalendar();
                })
                .catch(function (err) {
                    setModalFeedback(err.message, true);
                    btnCancel.disabled = false;
                });
        });
    }

    if (btnEdit && modalEditForm && modalActions) {
        btnEdit.addEventListener("click", function () {
            setModalFeedback("", false);
            modalActions.hidden = true;
            modalEditForm.hidden = false;
        });
    }

    if (editCancelBtn && modalEditForm && modalActions) {
        editCancelBtn.addEventListener("click", function () {
            modalEditForm.hidden = true;
            modalActions.hidden = false;
            setModalFeedback("", false);
        });
    }

    if (editFacilitySelect) {
        editFacilitySelect.addEventListener("change", function () {
            toggleEditScheduleFields(editFacilitySelect.value);
        });
    }

    if (modalEditForm) {
        modalEditForm.addEventListener("submit", function (ev) {
            ev.preventDefault();
            if (!activeEvent) {
                return;
            }
            var facVal = editFacilitySelect ? editFacilitySelect.value : activeEvent.facility_key;
            var isEvent = facVal.indexOf("events:") === 0;
            var body = {
                facility: facVal,
                guests: Number(editGuests ? editGuests.value : activeEvent.guests),
                check_in: isEvent ? null : (editCheckIn ? editCheckIn.value : null),
                check_out: isEvent ? null : (editCheckOut ? editCheckOut.value : null),
                event_date: isEvent ? (editEventDate ? editEventDate.value : null) : null,
                start_time: isEvent ? (editStartTime ? editStartTime.value : null) : null,
                end_time: isEvent ? (editEndTime ? editEndTime.value : null) : null
            };
            sendMutation("/admin/bookings/" + activeEvent.id, "PATCH", body)
                .then(function (json) {
                    window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                    return loadCalendar().then(function () {
                        var refreshed = (payload.events || []).find(function (e) {
                            return e.id === activeEvent.id;
                        });
                        if (refreshed) {
                            openEventModal(refreshed);
                            setModalFeedback(json.message || "Reservation updated.", false);
                        } else {
                            closeEventModal();
                        }
                    });
                })
                .catch(function (err) {
                    setModalFeedback(err.message, true);
                });
        });
    }

    window.addEventListener("mpark:bookings-changed", function () {
        loadCalendar();
    });

    if (payload && payload.view) {
        render(payload);
    } else {
        loadCalendar();
    }
})();
