(function () {
    var form = document.querySelector("[data-booking-payment-form]");

    if (!form) {
        return;
    }

    var total = form.querySelector("[data-booking-payment-total]");
    var unitPrice = Number(form.dataset.unitPrice);
    var isEvent = form.dataset.isEvent === "true";

    function formatAmount(amount) {
        return "₱" + amount.toLocaleString("en-PH", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateTotal() {
        if (isEvent) {
            total.textContent = formatAmount(unitPrice);
            return;
        }

        var checkInValue = form.querySelector('[name="check_in"]').value;
        var checkOutValue = form.querySelector('[name="check_out"]').value;

        if (!checkInValue || !checkOutValue) {
            total.textContent = "Select your dates to calculate the full amount.";
            return;
        }

        var checkIn = new Date(checkInValue + "T00:00:00Z").getTime();
        var checkOut = new Date(checkOutValue + "T00:00:00Z").getTime();
        var nights = Math.round((checkOut - checkIn) / 86400000);

        total.textContent = nights > 0
            ? formatAmount(Math.round(nights * unitPrice * 100) / 100)
            : "Choose a check-out date after check-in.";
    }

    form.querySelectorAll('[name="check_in"], [name="check_out"]').forEach(function (input) {
        input.addEventListener("change", updateTotal);
    });

    updateTotal();
})();
