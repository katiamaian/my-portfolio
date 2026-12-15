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
    var readUrl = widget.dataset.readUrl || "";
    var isGuestMode = widget.dataset.guestMode === "true";
    var guestStorageKey = "mpark-guest-chat-v1";

    function appendMessage(roleClass, senderLabel, text, timeText) {
        var message = document.createElement("article");
        message.className = "customer-chat-message " + roleClass;

        var sender = document.createElement("span");
        sender.textContent = senderLabel;
        message.appendChild(sender);

        var content = document.createElement("p");
        content.textContent = text;
        message.appendChild(content);

        if (timeText) {
            var timestamp = document.createElement("small");
            timestamp.textContent = timeText;
            message.appendChild(timestamp);
        }

        thread.appendChild(message);
        thread.scrollTop = thread.scrollHeight;
        return message;
    }

    function saveGuestHistory(entry) {
        if (!isGuestMode) {
            return;
        }
        try {
            var existing = JSON.parse(window.sessionStorage.getItem(guestStorageKey) || "[]");
            if (!Array.isArray(existing)) {
                existing = [];
            }
            existing.push(entry);
            window.sessionStorage.setItem(guestStorageKey, JSON.stringify(existing.slice(-24)));
        } catch (e) {}
    }

    if (isGuestMode) {
        try {
            var saved = JSON.parse(window.sessionStorage.getItem(guestStorageKey) || "[]");
            if (Array.isArray(saved) && saved.length > 0) {
                saved.forEach(function (item) {
                    appendMessage(item.roleClass, item.senderLabel, item.text, item.timeText);
                });
            }
        } catch (e) {}
    }

    function markMessagesRead() {
        if (!readUrl) {
            return;
        }

        fetch(readUrl, {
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
            messageInput.focus();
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

    function sendMessage(rawText) {
        var text = String(rawText || "").trim();
        if (!text || sendButton.disabled) {
            return;
        }

        errorMessage.hidden = true;
        sendButton.disabled = true;

        var payload = new FormData(form);
        payload.set("message", text);

        var typingBubble = appendMessage("is-admin", "Mitchell's Park Assistant (24/7)", "Checking...", "");

        fetch(form.action, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest"
            },
            body: payload
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (result) {
            typingBubble.remove();

            if (!result.ok) {
                var validationErrors = result.data.errors && result.data.errors.message;
                throw new Error(validationErrors ? validationErrors[0] : "Could not send your message. Please try again.");
            }

            var emptyNotice = thread.querySelector(".customer-chat-empty");
            if (emptyNotice) {
                emptyNotice.remove();
            }

            appendMessage("is-customer", "You", result.data.message, result.data.created_at);
            saveGuestHistory({
                roleClass: "is-customer",
                senderLabel: "You",
                text: result.data.message,
                timeText: result.data.created_at
            });

            if (result.data.reply && result.data.reply.message) {
                var replyLabel = result.data.reply.sender_label || "Mitchell's Park Assistant (24/7)";
                appendMessage("is-admin", replyLabel, result.data.reply.message, result.data.reply.created_at);
                saveGuestHistory({
                    roleClass: "is-admin",
                    senderLabel: replyLabel,
                    text: result.data.reply.message,
                    timeText: result.data.reply.created_at
                });
            }

            messageInput.value = "";
        }).catch(function (error) {
            if (typingBubble && typingBubble.parentNode) {
                typingBubble.remove();
            }
            errorMessage.textContent = error.message || "Could not send your message. Please try again.";
            errorMessage.hidden = false;
        }).finally(function () {
            sendButton.disabled = false;
            messageInput.focus();
        });
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        sendMessage(messageInput.value);
    });

    messageInput.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            sendMessage(messageInput.value);
        }
    });

    widget.querySelectorAll("[data-chat-prompt]").forEach(function (chip) {
        chip.addEventListener("click", function () {
            sendMessage(chip.dataset.chatPrompt || chip.textContent);
        });
    });
})();
