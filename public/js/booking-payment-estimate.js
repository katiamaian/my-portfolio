(function () {
    var form = document.querySelector("[data-booking-payment-form]");
    if (!form) {
        return;
    }

    var facilitySwitcher = form.querySelector("[data-facility-switcher]");
    if (facilitySwitcher) {
        facilitySwitcher.addEventListener("change", function () {
            if (facilitySwitcher.value) {
                window.location.href = facilitySwitcher.value;
            }
        });
    }

    var durationTypeInput = form.querySelector("[data-duration-type-input]");
    var durationValueInput = form.querySelector("[data-duration-value-input]");
    var durationTabs = Array.from(form.querySelectorAll("[data-duration-tab]"));
    var durationInputLabel = form.querySelector("[data-duration-input-label]");
    var durationUnitBadge = form.querySelector("[data-duration-unit-badge]");
    var durationPresetsBox = form.querySelector("[data-duration-presets]");
    var durationRangeHint = form.querySelector("[data-duration-range-hint]");
    var checkInInput = form.querySelector('[name="check_in"]');
    var startTimeInput = form.querySelector('[name="start_time"]');
    var overnightRow = form.querySelector("[data-overnight-row]");
    var overnightCheck = form.querySelector("[data-overnight-checkbox]");

    var previewDuration = form.querySelector("[data-preview-duration]");
    var previewCheckout = form.querySelector("[data-preview-checkout]");
    var availBanner = form.querySelector("[data-availability-banner]");
    var availText = form.querySelector("[data-availability-text]");
    var availAlternatives = form.querySelector("[data-availability-alternatives]");
    var priceBreakdown = form.querySelector("[data-price-breakdown]");
    var totalEl = form.querySelector("[data-booking-payment-total]");
    var submitBtn = form.querySelector("[data-booking-submit-btn]");
    var submitNote = form.querySelector("[data-booking-submit-note]");

    var hourlyRate = Number(form.dataset.hourlyRate || 0);
    var dailyRate = Number(form.dataset.dailyRate || 0);
    var overnightRate = form.dataset.overnightRate ? Number(form.dataset.overnightRate) : null;
    var additionalCharge = Number(form.dataset.additionalCharge || 0);
    var minHours = Math.max(1, Number(form.dataset.minHours || 1));
    var maxHours = Math.max(minHours, Number(form.dataset.maxHours || 72));
    var minDays = Math.max(1, Number(form.dataset.minDays || 1));
    var maxDays = Math.max(minDays, Number(form.dataset.maxDays || 60));
    var availabilityUrl = form.dataset.availabilityUrl || "";
    var category = form.dataset.category || "rooms";
    var itemId = form.dataset.itemId || "";

    var checkTimer = null;
    var lastAvailable = true;

    function formatAmount(amount) {
        return "₱" + Number(amount || 0).toLocaleString("en-PH", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatDateTimeDisplay(dt) {
        return dt.toLocaleString("en-US", {
            month: "short",
            day: "numeric",
            year: "numeric",
            hour: "numeric",
            minute: "2-digit",
            hour12: true
        });
    }

    function renderPresets(type) {
        if (!durationPresetsBox) {
            return;
        }
        durationPresetsBox.innerHTML = "";
        var examples = type === "hourly" ? [3, 7, 12, 24] : [1, 2, 5, 10];
        var minV = type === "hourly" ? minHours : minDays;
        var maxV = type === "hourly" ? maxHours : maxDays;
        var unit = type === "hourly" ? "hr" : "day";

        examples.forEach(function (val) {
            if (val < minV || val > maxV) {
                return;
            }
            var btn = document.createElement("button");
            btn.type = "button";
            btn.className = "flex-preset-chip" + (Number(durationValueInput.value) === val ? " is-active" : "");
            btn.textContent = val + " " + (val === 1 ? unit : unit + "s");
            btn.addEventListener("click", function () {
                durationValueInput.value = String(val);
                updateLocalAndServer();
            });
            durationPresetsBox.appendChild(btn);
        });
    }

    function syncDurationUi() {
        var type = durationTypeInput.value === "hourly" ? "hourly" : "daily";
        var minV = type === "hourly" ? minHours : minDays;
        var maxV = type === "hourly" ? maxHours : maxDays;

        durationTabs.forEach(function (tab) {
            var active = tab.dataset.durationTab === type;
            tab.classList.toggle("is-active", active);
            tab.setAttribute("aria-selected", active ? "true" : "false");
        });

        durationValueInput.min = String(minV);
        durationValueInput.max = String(maxV);

        if (durationInputLabel) {
            durationInputLabel.textContent = type === "hourly" ? "Number of hours" : "Number of days";
        }
        if (durationUnitBadge) {
            var numVal = Number(durationValueInput.value || 1);
            durationUnitBadge.textContent = type === "hourly"
                ? (numVal === 1 ? "hour" : "hours")
                : (numVal === 1 ? "day" : "days");
        }
        if (durationRangeHint) {
            durationRangeHint.textContent = "Allowed range: " + minV + "–" + maxV + (type === "hourly" ? " hours." : " days.");
        }

        if (overnightRow) {
            var showOvernight = type === "daily" && Number(durationValueInput.value) === 1 && overnightRate !== null;
            overnightRow.hidden = !showOvernight;
            if (!showOvernight && overnightCheck) {
                overnightCheck.checked = false;
            }
        }

        renderPresets(type);
    }

    function renderPriceBreakdown(rateLabel, durationLabel, baseAmount, extraCharge, grandTotal) {
        if (!priceBreakdown) {
            return;
        }
        priceBreakdown.innerHTML = "";

        var row1 = document.createElement("div");
        row1.className = "flex-price-row";
        row1.innerHTML = "<span></span><strong></strong>";
        row1.firstChild.textContent = rateLabel + " (" + durationLabel + ")";
        row1.lastChild.textContent = formatAmount(baseAmount);
        priceBreakdown.appendChild(row1);

        if (extraCharge > 0) {
            var row2 = document.createElement("div");
            row2.className = "flex-price-row";
            row2.innerHTML = "<span></span><strong></strong>";
            row2.firstChild.textContent = "Additional facility charges";
            row2.lastChild.textContent = formatAmount(extraCharge);
            priceBreakdown.appendChild(row2);
        }

        if (totalEl) {
            totalEl.textContent = formatAmount(grandTotal);
        }
    }

    function computeLocalPreview() {
        var type = durationTypeInput.value === "hourly" ? "hourly" : "daily";
        var val = Math.floor(Number(durationValueInput.value || 0));
        var dateStr = checkInInput ? checkInInput.value : "";
        var timeStr = startTimeInput ? startTimeInput.value : "";

        syncDurationUi();

        if (!dateStr || !timeStr || val <= 0) {
            if (previewDuration) previewDuration.textContent = "Enter date, time & duration";
            if (previewCheckout) previewCheckout.textContent = "—";
            return null;
        }

        var parts = dateStr.split("-").map(Number);
        var tParts = timeStr.split(":").map(Number);
        var startDt = new Date(parts[0], parts[1] - 1, parts[2], tParts[0] || 0, tParts[1] || 0, 0, 0);
        var endDt = new Date(startDt.getTime());

        if (type === "hourly") {
            endDt.setHours(endDt.getHours() + val);
        } else {
            endDt.setDate(endDt.getDate() + val);
        }

        var useOvernight = Boolean(overnightCheck && overnightCheck.checked && type === "daily" && val === 1 && overnightRate !== null);
        var unitLabel = type === "hourly" ? (val === 1 ? "hour" : "hours") : (val === 1 ? "day" : "days");
        var durationLabel = val + " " + unitLabel + (useOvernight ? " (Overnight)" : "");
        var baseAmount;
        var rateLabel;
        if (type === "hourly") {
            var fullDays = Math.floor(val / 24);
            var remHours = val % 24;
            var rawRem = Math.round(remHours * hourlyRate * 100) / 100;
            var cappedRem = dailyRate > 0 ? Math.min(rawRem, dailyRate) : rawRem;
            var isCapped = dailyRate > 0 && rawRem > dailyRate;
            baseAmount = Math.round(((fullDays * dailyRate) + cappedRem) * 100) / 100;
            rateLabel = isCapped ? "Hourly Rate (Capped at Daily Rate)" : "Hourly Rate";
        } else {
            baseAmount = useOvernight ? overnightRate : Math.round(val * dailyRate * 100) / 100;
            rateLabel = useOvernight ? "Overnight Rate" : "Daily Rate";
        }
        var total = Math.round((baseAmount + additionalCharge) * 100) / 100;

        if (previewDuration) previewDuration.textContent = durationLabel;
        if (previewCheckout) previewCheckout.textContent = formatDateTimeDisplay(endDt);
        renderPriceBreakdown(rateLabel, durationLabel, baseAmount, additionalCharge, total);

        return { type: type, val: val, dateStr: dateStr, timeStr: timeStr, useOvernight: useOvernight };
    }

    function runServerAvailabilityCheck(params) {
        if (!availabilityUrl || !params) {
            return;
        }

        var qs = new URLSearchParams({
            category: category,
            item_id: itemId,
            duration_type: params.type,
            duration_value: String(params.val),
            check_in: params.dateStr,
            start_time: params.timeStr,
            use_overnight_rate: params.useOvernight ? "1" : "0"
        });

        if (availBanner) {
            availBanner.classList.remove("is-available", "is-unavailable");
            availBanner.classList.add("is-checking");
        }
        if (availText) {
            availText.textContent = "Verifying availability and server calculation...";
        }
        if (availAlternatives) {
            availAlternatives.hidden = true;
            availAlternatives.innerHTML = "";
        }

        fetch(availabilityUrl + "?" + qs.toString(), {
            headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
            credentials: "same-origin"
        }).then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        }).then(function (result) {
            var data = result.data || {};
            if (!result.ok) {
                lastAvailable = false;
                var errMsg = data.message || "Please check your stay duration, date, or time.";
                if (data.errors) {
                    var firstKey = Object.keys(data.errors)[0];
                    if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                        errMsg = data.errors[firstKey][0];
                    }
                }
                if (availBanner) {
                    availBanner.classList.remove("is-checking", "is-available");
                    availBanner.classList.add("is-unavailable");
                }
                if (availText) availText.textContent = errMsg;
                if (submitNote) {
                    submitNote.textContent = errMsg;
                    submitNote.hidden = false;
                }
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            lastAvailable = Boolean(data.available);
            if (previewDuration && data.duration_label) {
                previewDuration.textContent = data.duration_label;
            }
            if (previewCheckout && data.expected_checkout_label) {
                previewCheckout.textContent = data.expected_checkout_label;
            }
            if (data.pricing) {
                renderPriceBreakdown(
                    data.pricing.rate_label,
                    data.duration_label,
                    data.pricing.base_amount,
                    data.pricing.additional_charge,
                    data.pricing.total_price
                );
            }

            if (availBanner) {
                availBanner.classList.remove("is-checking", "is-available", "is-unavailable");
                availBanner.classList.add(lastAvailable ? "is-available" : "is-unavailable");
            }
            var statusMsg = data.message || (lastAvailable ? "Available for your requested stay." : "Unavailable for selected stay.");
            if (availText) {
                availText.textContent = statusMsg;
            }
            if (submitNote) {
                submitNote.hidden = lastAvailable;
                submitNote.textContent = lastAvailable ? "" : statusMsg;
            }
            if (!lastAvailable && availAlternatives && Array.isArray(data.alternatives) && data.alternatives.length) {
                availAlternatives.hidden = false;
                var label = document.createElement("small");
                label.textContent = "Available alternatives for this exact schedule:";
                availAlternatives.appendChild(label);
                data.alternatives.forEach(function (alt) {
                    var a = document.createElement("a");
                    a.href = alt.url;
                    a.textContent = alt.name + " (" + formatAmount(alt.total_price) + ")";
                    availAlternatives.appendChild(a);
                });
            }
            if (submitBtn) {
                submitBtn.disabled = !lastAvailable;
            }
        }).catch(function () {
            if (availBanner) {
                availBanner.classList.remove("is-checking");
            }
        });
    }

    function updateLocalAndServer() {
        var params = computeLocalPreview();
        window.clearTimeout(checkTimer);
        checkTimer = window.setTimeout(function () {
            runServerAvailabilityCheck(params);
        }, 180);
    }

    durationTabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            var nextType = tab.dataset.durationTab === "hourly" ? "hourly" : "daily";
            if (durationTypeInput.value !== nextType) {
                durationTypeInput.value = nextType;
                durationValueInput.value = nextType === "hourly"
                    ? String(Math.max(minHours, Math.min(maxHours, 3)))
                    : String(Math.max(minDays, Math.min(maxDays, 1)));
                updateLocalAndServer();
            }
        });
    });

    [durationValueInput, checkInInput, startTimeInput, overnightCheck].forEach(function (el) {
        if (!el) {
            return;
        }
        el.addEventListener("input", updateLocalAndServer);
        el.addEventListener("change", updateLocalAndServer);
    });

    updateLocalAndServer();
})();
