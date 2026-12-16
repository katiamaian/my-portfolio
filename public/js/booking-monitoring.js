(function () {
    function pad2(num) {
        return num < 10 ? "0" + num : String(num);
    }

    function formatCountdown(totalSeconds) {
        var secs = Math.max(0, Math.floor(totalSeconds));
        var days = Math.floor(secs / 86400);
        var hours = Math.floor((secs % 86400) / 3600);
        var mins = Math.floor((secs % 3600) / 60);
        var rem = secs % 60;
        var hms = pad2(hours) + ":" + pad2(mins) + ":" + pad2(rem);
        return days > 0 ? days + "d " + hms : hms;
    }

    function formatOverdue(overdueSeconds) {
        var secs = Math.max(0, Math.floor(overdueSeconds));
        var hours = Math.floor(secs / 3600);
        var mins = Math.floor((secs % 3600) / 60);
        var rem = secs % 60;
        if (hours > 0) {
            return "Overdue +" + hours + "h " + pad2(mins) + "m";
        }
        return "Overdue +" + pad2(mins) + ":" + pad2(rem);
    }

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

    function svgIcon(paths, className) {
        var svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("aria-hidden", "true");
        if (className) {
            svg.setAttribute("class", className);
        }
        paths.forEach(function (d) {
            var p = document.createElementNS("http://www.w3.org/2000/svg", "path");
            p.setAttribute("d", d);
            svg.appendChild(p);
        });
        return svg;
    }

    function computeState(remainingSec) {
        if (remainingSec <= 0) {
            return { state: "expired", label: "Time Expired" };
        }
        if (remainingSec <= 900) {
            return { state: "almost_finished", label: "Almost Finished" };
        }
        return { state: "ongoing", label: "Ongoing" };
    }

    function initMonitoring(root) {
        var role = root.dataset.monitoringRole || "admin";
        var feedUrl = root.dataset.monitoringFeedUrl || "";
        var initialScript = root.querySelector("[data-monitoring-initial]");
        var grid = root.querySelector("[data-monitoring-grid]");
        var alertsBox = root.querySelector("[data-monitoring-alerts]");
        var arrivalsBox = root.querySelector("[data-monitoring-arrivals]");
        var csrfToken = root.dataset.csrfToken || "";

        var snapshot = { server_now_ms: Date.now(), items: [], alerts: [], summary: { total: 0, ongoing: 0, almost_finished: 0, expired: 0 } };
        if (initialScript && initialScript.textContent) {
            try {
                snapshot = JSON.parse(initialScript.textContent);
            } catch (e) {
                // Keep default empty snapshot
            }
        }

        var clockOffsetMs = Number(snapshot.server_now_ms || Date.now()) - Date.now();
        var itemsById = {};
        var pendingSyncForExpiry = false;

        // Detail modal (Admin view)
        var detailModal = document.getElementById("monitoring-booking-modal");
        var closeModal = function () {
            if (detailModal) {
                detailModal.hidden = true;
                document.body.style.overflow = "";
            }
        };
        if (detailModal) {
            detailModal.querySelectorAll("[data-monitoring-modal-close]").forEach(function (btn) {
                btn.addEventListener("click", closeModal);
            });
            document.addEventListener("keydown", function (ev) {
                if (ev.key === "Escape" && detailModal && !detailModal.hidden) {
                    closeModal();
                }
            });
        }

        function openBookingModal(item) {
            if (!detailModal || !item) {
                return;
            }
            var map = {
                reference: item.reference,
                status: item.status_label,
                customer: item.customer_name + " (Customer #" + item.user_id + ")",
                contact: item.customer_email + (item.customer_phone ? " · " + item.customer_phone : ""),
                unit: item.category_label + " — " + item.item_name,
                unit_details: item.unit_details,
                schedule: item.starts_at_label + " → " + item.ends_at_label,
                total: formatMoney(item.total_price),
                payment: String(item.payment_status || "").replace(/_/g, " ") + (item.payment_reference ? " (Ref: " + item.payment_reference + ")" : "")
            };
            Object.keys(map).forEach(function (k) {
                var target = detailModal.querySelector('[data-modal-field="' + k + '"]');
                if (target) {
                    target.textContent = map[k];
                }
            });
            var proofLink = detailModal.querySelector("[data-modal-proof-link]");
            if (proofLink) {
                if (item.payment_proof_url) {
                    proofLink.href = item.payment_proof_url;
                    proofLink.hidden = false;
                } else {
                    proofLink.hidden = true;
                }
            }
            var profileLink = detailModal.querySelector("[data-modal-profile-link]");
            if (profileLink) {
                profileLink.href = item.profile_url;
            }
            var contactLink = detailModal.querySelector("[data-modal-contact-link]");
            if (contactLink) {
                contactLink.href = item.contact_url;
            }

            detailModal.hidden = false;
            document.body.style.overflow = "hidden";
        }

        function renderAlerts(items) {
            if (!alertsBox) {
                return;
            }
            alertsBox.innerHTML = "";
            var nowServer = Date.now() + clockOffsetMs;
            var activeAlerts = [];

            items.forEach(function (item) {
                var remainingSec = Math.floor((Number(item.ends_at_ms) - nowServer) / 1000);
                var st = computeState(remainingSec);
                if (st.state === "almost_finished") {
                    var mins = Math.max(1, Math.ceil(remainingSec / 60));
                    activeAlerts.push({
                        level: "warning",
                        title: role === "customer"
                            ? "Booking ending in " + mins + (mins === 1 ? " minute" : " minutes")
                            : item.customer_name + " (" + item.item_name + ") ends in " + mins + " min",
                        message: role === "customer"
                            ? "Your " + item.item_name + " (" + item.reference + ") ends at " + item.ends_at_label + ". Please prepare for check-out."
                            : item.reference + " has " + mins + (mins === 1 ? " minute" : " minutes") + " remaining before scheduled end.",
                        contact_url: item.contact_url
                    });
                } else if (st.state === "expired") {
                    activeAlerts.push({
                        level: "danger",
                        title: role === "customer"
                            ? "Booking time expired — checkout pending"
                            : item.customer_name + " (" + item.item_name + ") expired — checkout not completed",
                        message: role === "customer"
                            ? "Your scheduled booking for " + item.item_name + " (" + item.reference + ") ended at " + item.ends_at_label + ". Please complete your check-out."
                            : item.reference + " reached 00:00:00 and requires check-out confirmation.",
                        contact_url: item.contact_url
                    });
                }
            });

            if (!activeAlerts.length) {
                alertsBox.hidden = true;
                return;
            }

            alertsBox.hidden = false;
            activeAlerts.forEach(function (al) {
                var banner = el("div", "monitoring-alert is-" + al.level);
                var iconWrap = el("span", "monitoring-alert-icon");
                iconWrap.appendChild(svgIcon(["M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z", "M12 9v4", "M12 17h.01"]));
                var copy = el("div", "monitoring-alert-copy");
                copy.appendChild(el("strong", "", al.title));
                copy.appendChild(el("p", "", al.message));
                banner.appendChild(iconWrap);
                banner.appendChild(copy);
                if (role === "admin" && al.contact_url) {
                    var link = el("a", "monitoring-alert-cta", "Contact");
                    link.href = al.contact_url;
                    banner.appendChild(link);
                }
                alertsBox.appendChild(banner);
            });
        }

        function updateSummaryCounters(items) {
            var nowServer = Date.now() + clockOffsetMs;
            var counts = { total: items.length, ongoing: 0, almost_finished: 0, expired: 0 };
            items.forEach(function (item) {
                var remainingSec = Math.floor((Number(item.ends_at_ms) - nowServer) / 1000);
                var st = computeState(remainingSec);
                counts[st.state]++;
            });
            ["total", "ongoing", "almost_finished", "expired"].forEach(function (k) {
                var pill = root.querySelector('[data-monitoring-count="' + k + '"]');
                if (pill) {
                    pill.textContent = String(counts[k]);
                }
            });
        }

        function buildAdminCard(item) {
            var card = el("article", "monitoring-card is-" + item.timer_state);
            card.dataset.bookingId = String(item.id);
            card.dataset.endsAtMs = String(item.ends_at_ms);

            // Customer header
            var head = el("div", "monitoring-card-head");
            var person = el("div", "monitoring-person");
            var avatar = el("span", "monitoring-avatar");
            if (item.customer_photo_url) {
                var img = document.createElement("img");
                img.src = item.customer_photo_url;
                img.alt = item.customer_name;
                avatar.appendChild(img);
            } else {
                avatar.textContent = item.customer_initial || "G";
            }
            var personMeta = el("div", "monitoring-person-meta");
            personMeta.appendChild(el("strong", "", item.customer_name));
            personMeta.appendChild(el("small", "", "Customer #" + item.user_id + " · " + item.reference));
            person.appendChild(avatar);
            person.appendChild(personMeta);

            var statusBadge = el("span", "monitoring-status-badge is-" + item.timer_state, item.status_label);
            statusBadge.setAttribute("data-card-status-badge", "");
            head.appendChild(person);
            head.appendChild(statusBadge);
            card.appendChild(head);

            // Contact row
            var contactRow = el("div", "monitoring-contact-row");
            var mailLink = el("a", "monitoring-contact-item", item.customer_email);
            mailLink.href = "mailto:" + item.customer_email;
            contactRow.appendChild(mailLink);
            if (item.customer_phone) {
                var phoneLink = el("a", "monitoring-contact-item", item.customer_phone);
                phoneLink.href = "tel:" + item.customer_phone;
                contactRow.appendChild(phoneLink);
            } else {
                contactRow.appendChild(el("span", "monitoring-contact-item is-muted", "No phone listed"));
            }
            card.appendChild(contactRow);

            // Unit & booking info
            var unitBox = el("div", "monitoring-unit-box");
            var unitTop = el("div", "monitoring-unit-top");
            unitTop.appendChild(el("span", "monitoring-type-tag", item.category_label));
            unitTop.appendChild(el("strong", "", item.item_name));
            unitBox.appendChild(unitTop);
            unitBox.appendChild(el("p", "monitoring-unit-sub", item.unit_details + " · " + item.schedule_summary));
            unitBox.appendChild(el("p", "monitoring-unit-sub", "Total: " + formatMoney(item.total_price) + " · Payment: " + String(item.payment_status || "").replace(/_/g, " ")));
            if (item.extension_pending) {
                var extBox = el("div", "monitoring-ext-inline");
                extBox.appendChild(el("strong", "", "Extension Pending: +" + item.extension_pending.duration_label + " (+" + formatMoney(item.extension_pending.additional_price) + ")"));
                extBox.appendChild(el("small", "", "New checkout: " + item.extension_pending.requested_end_label));
                var extBtns = el("div", "monitoring-ext-btns");
                var appBtn = el("button", "monitoring-action-btn is-checkout", "Approve Ext");
                appBtn.type = "button";
                appBtn.addEventListener("click", function () {
                    appBtn.disabled = true;
                    sendMonitoringPost(item.extension_pending.review_url, { status: "approved" })
                        .then(function () {
                            window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                            return syncFeed();
                        })
                        .catch(function (err) {
                            alert(err.message);
                            appBtn.disabled = false;
                        });
                });
                var rejBtn = el("button", "monitoring-action-btn", "Reject");
                rejBtn.type = "button";
                rejBtn.addEventListener("click", function () {
                    rejBtn.disabled = true;
                    sendMonitoringPost(item.extension_pending.review_url, { status: "rejected" })
                        .then(function () {
                            return syncFeed();
                        })
                        .catch(function (err) {
                            alert(err.message);
                            rejBtn.disabled = false;
                        });
                });
                extBtns.appendChild(appBtn);
                extBtns.appendChild(rejBtn);
                extBox.appendChild(extBtns);
                unitBox.appendChild(extBox);
            }
            card.appendChild(unitBox);

            // Live Countdown Timer Box
            var timerBox = el("div", "monitoring-timer-box is-" + item.timer_state);
            timerBox.setAttribute("data-card-timer-box", "");
            var timerTop = el("div", "monitoring-timer-top");
            var timerLbl = el("span", "monitoring-timer-eyebrow", "REMAINING TIME");
            timerLbl.setAttribute("data-card-timer-eyebrow", "");
            var timerIcon = svgIcon(["M12 6v6l4 2", "M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z"], "monitoring-timer-icon");
            timerTop.appendChild(timerLbl);
            timerTop.appendChild(timerIcon);
            var digits = el("div", "monitoring-countdown", "00:00:00");
            digits.setAttribute("data-card-countdown", "");
            var endNote = el("small", "monitoring-timer-end", "Ends " + item.ends_at_label);
            endNote.setAttribute("data-card-end-note", "");
            timerBox.appendChild(timerTop);
            timerBox.appendChild(digits);
            timerBox.appendChild(endNote);
            card.appendChild(timerBox);

            // Quick Actions
            var actions = el("div", "monitoring-card-actions");

            var profileBtn = el("a", "monitoring-action-btn", "View Profile");
            profileBtn.href = item.profile_url;
            actions.appendChild(profileBtn);

            var contactBtn = el("a", "monitoring-action-btn", "Contact Customer");
            contactBtn.href = item.contact_url;
            actions.appendChild(contactBtn);

            var viewBookingBtn = el("button", "monitoring-action-btn", "View Booking");
            viewBookingBtn.type = "button";
            viewBookingBtn.addEventListener("click", function () {
                openBookingModal(itemsById[item.id] || item);
            });
            actions.appendChild(viewBookingBtn);

            if (item.cancellation_status !== "pending") {
                var checkoutForm = el("form", "monitoring-checkout-form");
                checkoutForm.method = "POST";
                checkoutForm.action = item.checkout_url;
                checkoutForm.setAttribute("data-admin-confirm-form", "");
                checkoutForm.setAttribute("data-confirm-eyebrow", "CONFIRM CHECK-OUT");
                checkoutForm.setAttribute("data-confirm-title", "Confirm customer check-out?");
                checkoutForm.setAttribute("data-confirm-item", item.customer_name + " · " + item.item_name);
                checkoutForm.setAttribute("data-confirm-action", "Yes, Check Out");

                var csrfInput = document.createElement("input");
                csrfInput.type = "hidden";
                csrfInput.name = "_token";
                csrfInput.value = csrfToken;
                checkoutForm.appendChild(csrfInput);

                var checkoutBtn = el("button", "monitoring-action-btn is-checkout", "Check Out");
                checkoutBtn.type = "submit";
                checkoutForm.appendChild(checkoutBtn);
                actions.appendChild(checkoutForm);
            } else {
                actions.appendChild(el("span", "monitoring-action-note", "Refund request pending"));
            }

            card.appendChild(actions);
            return card;
        }

        function buildCustomerCard(item) {
            var card = el("article", "monitoring-card is-customer-card is-" + item.timer_state);
            card.dataset.bookingId = String(item.id);
            card.dataset.endsAtMs = String(item.ends_at_ms);

            var head = el("div", "monitoring-card-head");
            var unitMeta = el("div", "monitoring-person-meta");
            unitMeta.appendChild(el("span", "monitoring-type-tag", item.category_label + " · " + item.reference));
            unitMeta.appendChild(el("strong", "", item.item_name));
            var statusBadge = el("span", "monitoring-status-badge is-" + item.timer_state, item.status_label);
            statusBadge.setAttribute("data-card-status-badge", "");
            head.appendChild(unitMeta);
            head.appendChild(statusBadge);
            card.appendChild(head);

            card.appendChild(el("p", "monitoring-unit-sub", item.unit_details + " · " + item.schedule_summary));

            var timerBox = el("div", "monitoring-timer-box is-" + item.timer_state);
            timerBox.setAttribute("data-card-timer-box", "");
            var timerTop = el("div", "monitoring-timer-top");
            var timerLbl = el("span", "monitoring-timer-eyebrow", "REMAINING TIME");
            timerLbl.setAttribute("data-card-timer-eyebrow", "");
            timerTop.appendChild(timerLbl);
            var digits = el("div", "monitoring-countdown", "00:00:00");
            digits.setAttribute("data-card-countdown", "");
            var endNote = el("small", "monitoring-timer-end", "Ends " + item.ends_at_label);
            endNote.setAttribute("data-card-end-note", "");
            timerBox.appendChild(timerTop);
            timerBox.appendChild(digits);
            timerBox.appendChild(endNote);
            card.appendChild(timerBox);

            var actions = el("div", "monitoring-card-actions");
            var viewUrl = root.dataset.bookingsUrl || "/bookings";
            var viewBtn = el("a", "monitoring-action-btn", "View Booking");
            viewBtn.href = viewUrl;
            actions.appendChild(viewBtn);

            if (item.cancellation_status !== "pending") {
                if (item.extension_pending) {
                    actions.appendChild(el("span", "monitoring-action-note", "Ext. pending (+" + item.extension_pending.duration_label + ")"));
                } else {
                    var extBtn = el("button", "monitoring-action-btn", "Extend Stay");
                    extBtn.type = "button";
                    extBtn.addEventListener("click", function () {
                        openCustomerExtendModal(item);
                    });
                    actions.appendChild(extBtn);
                }

                var form = el("form", "monitoring-checkout-form");
                form.method = "POST";
                form.action = "/bookings/" + item.id + "/check-out";
                form.setAttribute("data-checkout-form", "");
                form.setAttribute("data-checkout-item", item.item_name || "this booking");

                var csrfInput = document.createElement("input");
                csrfInput.type = "hidden";
                csrfInput.name = "_token";
                csrfInput.value = csrfToken;
                form.appendChild(csrfInput);

                var btn = el("button", "monitoring-action-btn is-checkout", "Check Out");
                btn.type = "submit";
                form.appendChild(btn);
                actions.appendChild(form);
            }
            card.appendChild(actions);

            return card;
        }

        function sendMonitoringPost(url, bodyObj) {
            return fetch(url, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "X-Requested-With": "XMLHttpRequest"
                },
                credentials: "same-origin",
                body: JSON.stringify(bodyObj || {})
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) {
                    if (!res.ok) {
                        var msg = data.message || "Request failed.";
                        if (data.errors) {
                            var fk = Object.keys(data.errors)[0];
                            if (fk && data.errors[fk] && data.errors[fk][0]) {
                                msg = data.errors[fk][0];
                            }
                        }
                        throw new Error(msg);
                    }
                    return data;
                });
            });
        }

        function renderArrivalsQueue(arrivals) {
            if (!arrivalsBox) {
                return;
            }
            arrivalsBox.innerHTML = "";
            if (!Array.isArray(arrivals) || !arrivals.length) {
                arrivalsBox.hidden = true;
                return;
            }
            arrivalsBox.hidden = false;
            var heading = el("div", "monitoring-arrivals-head");
            heading.appendChild(el("strong", "", role === "admin"
                ? "Approved Bookings Awaiting Arrival Check-In (" + arrivals.length + ")"
                : "Approved Bookings Awaiting Admin Check-In (" + arrivals.length + ")"));
            heading.appendChild(el("small", "", role === "admin"
                ? "Confirm guest arrival to start their live stay countdown timer."
                : "Your live countdown begins automatically once the resort admin confirms your check-in."));
            arrivalsBox.appendChild(heading);

            var list = el("div", "monitoring-arrivals-list");
            arrivals.forEach(function (entry) {
                var row = el("div", "monitoring-arrival-row");
                var copy = el("div", "monitoring-arrival-copy");
                copy.appendChild(el("strong", "", entry.reference + " · " + entry.item_name + " (" + entry.duration_label + ")"));
                copy.appendChild(el("small", "", (role === "admin" ? entry.customer_name + " · " : "") + entry.schedule_summary));
                row.appendChild(copy);

                if (role === "admin" && entry.check_in_url) {
                    var btn = el("button", "monitoring-action-btn is-checkout", "Confirm Arrival (Check In)");
                    btn.type = "button";
                    btn.addEventListener("click", function () {
                        btn.disabled = true;
                        sendMonitoringPost(entry.check_in_url, {})
                            .then(function () {
                                window.dispatchEvent(new CustomEvent("mpark:bookings-changed"));
                                return syncFeed();
                            })
                            .catch(function (err) {
                                alert(err.message);
                                btn.disabled = false;
                            });
                    });
                    row.appendChild(btn);
                } else {
                    row.appendChild(el("span", "monitoring-status-badge", "Awaiting Check-In"));
                }
                list.appendChild(row);
            });
            arrivalsBox.appendChild(list);
        }

        var extendModal = document.getElementById("customer-extend-modal");
        var activeExtendItem = null;
        var extendForm = extendModal ? extendModal.querySelector("[data-extend-modal-form]") : null;
        var extendTypeSel = extendModal ? extendModal.querySelector("[data-extend-type]") : null;
        var extendValInp = extendModal ? extendModal.querySelector("[data-extend-value]") : null;
        var extendNoteInp = extendModal ? extendModal.querySelector("[data-extend-note]") : null;
        var extendPreview = extendModal ? extendModal.querySelector("[data-extend-preview]") : null;
        var extendErr = extendModal ? extendModal.querySelector("[data-extend-modal-error]") : null;
        var extendSubmitBtn = extendModal ? extendModal.querySelector("[data-extend-submit]") : null;

        function closeCustomerExtendModal() {
            if (!extendModal) {
                return;
            }
            extendModal.hidden = true;
            document.body.style.overflow = "";
            activeExtendItem = null;
            if (extendErr) extendErr.hidden = true;
        }

        function refreshExtendPreview() {
            if (!activeExtendItem || !extendTypeSel || !extendValInp || !extendPreview) {
                return;
            }
            var val = Math.max(1, Number(extendValInp.value || 1));
            var qs = new URLSearchParams({ duration_type: extendTypeSel.value, duration_value: String(val) });
            fetch(activeExtendItem.extend_check_url + "?" + qs.toString(), {
                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
                credentials: "same-origin"
            }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
              .then(function (res) {
                  if (!res.ok) {
                      extendPreview.querySelector("span").textContent = res.d.message || "Unavailable";
                      extendPreview.querySelector("strong").textContent = "—";
                      if (extendSubmitBtn) extendSubmitBtn.disabled = true;
                      return;
                  }
                  extendPreview.querySelector("span").textContent = res.d.available
                      ? "Available · New checkout: " + res.d.requested_end_label
                      : (res.d.message || "Unavailable");
                  extendPreview.querySelector("strong").textContent = res.d.available ? "+" + formatMoney(res.d.additional_price) : "Conflict";
                  if (extendSubmitBtn) extendSubmitBtn.disabled = !res.d.available;
              }).catch(function () {
                  if (extendSubmitBtn) extendSubmitBtn.disabled = false;
              });
        }

        function openCustomerExtendModal(item) {
            if (!extendModal || !item) {
                return;
            }
            activeExtendItem = item;
            var refEl = extendModal.querySelector("[data-extend-ref]");
            if (refEl) refEl.textContent = item.reference + " · " + item.item_name;
            if (extendErr) extendErr.hidden = true;
            if (extendForm) extendForm.action = item.extend_url;
            extendModal.hidden = false;
            document.body.style.overflow = "hidden";
            refreshExtendPreview();
        }

        if (extendModal) {
            extendModal.querySelectorAll("[data-extend-modal-close]").forEach(function (b) {
                b.addEventListener("click", closeCustomerExtendModal);
            });
            [extendTypeSel, extendValInp].forEach(function (elInput) {
                if (elInput) {
                    elInput.addEventListener("change", refreshExtendPreview);
                    elInput.addEventListener("input", refreshExtendPreview);
                }
            });
            if (extendForm) {
                extendForm.addEventListener("submit", function (ev) {
                    ev.preventDefault();
                    if (!activeExtendItem) return;
                    if (extendSubmitBtn) extendSubmitBtn.disabled = true;
                    sendMonitoringPost(activeExtendItem.extend_url, {
                        duration_type: extendTypeSel ? extendTypeSel.value : "hourly",
                        duration_value: Number(extendValInp ? extendValInp.value : 1),
                        payment_reference: extendNoteInp ? extendNoteInp.value : ""
                    }).then(function () {
                        closeCustomerExtendModal();
                        return syncFeed();
                    }).catch(function (err) {
                        if (extendErr) {
                            extendErr.textContent = err.message;
                            extendErr.hidden = false;
                        }
                        if (extendSubmitBtn) extendSubmitBtn.disabled = false;
                    });
                });
            }
        }

        function renderGrid(items) {
            if (!grid) {
                return;
            }
            itemsById = {};
            grid.innerHTML = "";

            if (!items.length) {
                var empty = el("div", "monitoring-empty-state");
                empty.appendChild(el("strong", "", role === "customer"
                    ? "No active stay or event timer right now"
                    : "No active approved bookings right now"));
                empty.appendChild(el("p", "", role === "customer"
                    ? "Approved bookings automatically activate a live countdown once their scheduled start time begins."
                    : "Approved bookings automatically appear here when their scheduled check-in or event start time arrives."));
                grid.appendChild(empty);
                return;
            }

            items.forEach(function (item) {
                itemsById[item.id] = item;
                grid.appendChild(role === "customer" ? buildCustomerCard(item) : buildAdminCard(item));
            });
        }

        function tickAll() {
            var items = snapshot.items || [];
            var nowServer = Date.now() + clockOffsetMs;
            var crossedThreshold = false;

            items.forEach(function (item) {
                var card = grid ? grid.querySelector('[data-booking-id="' + item.id + '"]') : null;
                var remainingSec = Math.floor((Number(item.ends_at_ms) - nowServer) / 1000);
                var next = computeState(remainingSec);

                if (item.timer_state !== next.state) {
                    item.timer_state = next.state;
                    item.status_label = next.label;
                    crossedThreshold = true;
                }

                if (!card) {
                    return;
                }

                card.classList.remove("is-ongoing", "is-almost_finished", "is-expired");
                card.classList.add("is-" + next.state);

                var badge = card.querySelector("[data-card-status-badge]");
                if (badge) {
                    badge.className = "monitoring-status-badge is-" + next.state;
                    badge.textContent = next.label;
                }

                var timerBox = card.querySelector("[data-card-timer-box]");
                if (timerBox) {
                    timerBox.className = "monitoring-timer-box is-" + next.state;
                }

                var digits = card.querySelector("[data-card-countdown]");
                if (digits) {
                    digits.textContent = formatCountdown(remainingSec);
                }

                var eyebrow = card.querySelector("[data-card-timer-eyebrow]");
                var endNote = card.querySelector("[data-card-end-note]");
                if (next.state === "expired") {
                    if (eyebrow) {
                        eyebrow.textContent = "SCHEDULED TIME ENDED";
                    }
                    if (endNote) {
                        endNote.textContent = formatOverdue(Math.abs(remainingSec)) + " · Awaiting check-out";
                    }
                } else if (next.state === "almost_finished") {
                    if (eyebrow) {
                        eyebrow.textContent = "EXPIRING SOON";
                    }
                    if (endNote) {
                        endNote.textContent = "15 min warning · Ends " + item.ends_at_label;
                    }
                } else {
                    if (eyebrow) {
                        eyebrow.textContent = "REMAINING TIME";
                    }
                    if (endNote) {
                        endNote.textContent = "Ends " + item.ends_at_label;
                    }
                }
            });

            if (crossedThreshold) {
                updateSummaryCounters(items);
                renderAlerts(items);
                if (!pendingSyncForExpiry) {
                    pendingSyncForExpiry = true;
                    syncFeed().finally(function () {
                        pendingSyncForExpiry = false;
                    });
                }
            }
        }

        function syncFeed() {
            if (!feedUrl) {
                return Promise.resolve();
            }
            return fetch(feedUrl, {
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
                if (!data || !Array.isArray(data.items)) {
                    return;
                }
                snapshot = data;
                clockOffsetMs = Number(data.server_now_ms || Date.now()) - Date.now();
                renderArrivalsQueue(data.awaiting_checkin || []);
                renderGrid(data.items);
                renderAlerts(data.items);
                updateSummaryCounters(data.items);
                tickAll();
            }).catch(function () {
                // Silent network retry on next interval
            });
        }

        renderArrivalsQueue(snapshot.awaiting_checkin || []);
        renderGrid(snapshot.items || []);
        renderAlerts(snapshot.items || []);
        updateSummaryCounters(snapshot.items || []);
        tickAll();

        window.setInterval(tickAll, 1000);
        window.setInterval(syncFeed, 15000);

        window.addEventListener("mpark:bookings-changed", function () {
            syncFeed();
        });

        document.addEventListener("visibilitychange", function () {
            if (!document.hidden) {
                syncFeed();
            }
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll("[data-monitoring-root]").forEach(initMonitoring);
    });
})();
