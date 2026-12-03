(function () {
    var widget = document.querySelector("[data-customer-chat-widget]");

    if (!widget) {
        return;
    }

    var panel = widget.querySelector(".customer-chat-panel");
    var launcher = widget.querySelector(".customer-chat-launcher");
    var closeButton = widget.querySelector("[data-chat-close]");
    var thread = widget.querySelector(".customer-chat-widget-thread");
    var errorMessage = widget.querySelector("[data-chat-error]");
    var form = widget.querySelector(".customer-chat-widget-form");
    var messageInput = form.querySelector('textarea[name="message"]');
    var sendButton = form.querySelector('button[type="submit"]');
    var csrfToken = widget.querySelector('input[name="_token"]').value;

    function markMessagesRead() {
        fetch(widget.dataset.readUrl, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest"
            }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error("Unable to mark messages as read.");
            }
            errorMessage.hidden = true;
        }).catch(function () {
            errorMessage.textContent = "Could not update message status. Please refresh and try again.";
            errorMessage.hidden = false;
        });
    }

    function setOpen(isOpen) {
        panel.hidden = !isOpen;
        launcher.setAttribute("aria-expanded", String(isOpen));

        if (isOpen) {
            thread.scrollTop = thread.scrollHeight;
            widget.querySelector("#customer-chat-message").focus();
            markMessagesRead();
        } else {
            launcher.focus();
        }
    }

    launcher.addEventListener("click", function () {
        setOpen(panel.hidden);
    });

    closeButton.addEventListener("click", function () {
        setOpen(false);
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        errorMessage.hidden = true;
        sendButton.disabled = true;

        fetch(form.action, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest"
            },
            body: new FormData(form)
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (result) {
            if (!result.ok) {
                var validationErrors = result.data.errors && result.data.errors.message;
                throw new Error(validationErrors ? validationErrors[0] : "Could not send your message. Please try again.");
            }

            var emptyNotice = thread.querySelector(".customer-chat-empty");
            if (emptyNotice) {
                emptyNotice.remove();
            }

            var message = document.createElement("article");
            message.className = "customer-chat-message is-customer";

            var sender = document.createElement("span");
            sender.textContent = "You";
            message.appendChild(sender);

            var content = document.createElement("p");
            content.textContent = result.data.message;
            message.appendChild(content);

            var timestamp = document.createElement("small");
            timestamp.textContent = result.data.created_at;
            message.appendChild(timestamp);

            thread.appendChild(message);
            thread.scrollTop = thread.scrollHeight;
            messageInput.value = "";
        }).catch(function (error) {
            errorMessage.textContent = error.message || "Could not send your message. Please try again.";
            errorMessage.hidden = false;
        }).finally(function () {
            sendButton.disabled = false;
        });
    });
})();
