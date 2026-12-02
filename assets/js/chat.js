/* Jhosz Mill Guide AI Chatbot Widget Controller */
(function (global) {
  let isOpen = false;
  let isSending = false;

  function getEls() {
    return {
      launcher: document.getElementById("mill-chat-launcher"),
      panel: document.getElementById("mill-chat-panel"),
      messages: document.getElementById("mill-chat-messages"),
      form: document.getElementById("mill-chat-form"),
      input: document.getElementById("mill-chat-input"),
      sendBtn: document.getElementById("mill-chat-send"),
      chips: document.getElementById("mill-chat-chips")
    };
  }

  function scrollMessagesToBottom() {
    const els = getEls();
    if (els.messages) {
      els.messages.scrollTop = els.messages.scrollHeight;
    }
  }

  function appendMessage(role, text, actions) {
    const els = getEls();
    if (!els.messages) return null;

    const row = document.createElement("div");
    row.className = "chat-msg-row " + (role === "user" ? "chat-msg-user" : "chat-msg-bot");

    const bubble = document.createElement("div");
    bubble.className = "chat-bubble " + (role === "user" ? "chat-bubble-user" : "chat-bubble-bot");

    const lines = String(text || "").split(/\n+/);
    for (let i = 0; i < lines.length; i++) {
      const p = document.createElement("p");
      p.textContent = lines[i];
      bubble.appendChild(p);
    }

    if (role !== "user" && Array.isArray(actions) && actions.length > 0) {
      const actRow = document.createElement("div");
      actRow.className = "chat-actions-row";
      for (let i = 0; i < actions.length; i++) {
        const a = actions[i];
        if (!a || !a.href || !a.label) continue;
        const link = document.createElement("a");
        link.className = "chat-action-link";
        link.href = a.href;
        link.textContent = a.label;
        link.addEventListener("click", function (ev) {
          if (typeof global.navigateTo === "function") {
            ev.preventDefault();
            global.navigateTo(a.href);
          }
        });
        actRow.appendChild(link);
      }
      if (actRow.childNodes.length > 0) {
        bubble.appendChild(actRow);
      }
    }

    row.appendChild(bubble);
    els.messages.appendChild(row);
    scrollMessagesToBottom();
    return row;
  }

  function toggleChatWidget(forceState) {
    const els = getEls();
    if (!els.panel || !els.launcher) return;
    isOpen = typeof forceState === "boolean" ? forceState : !isOpen;

    els.panel.classList.toggle("open", isOpen);
    els.launcher.setAttribute("aria-expanded", isOpen ? "true" : "false");
    els.launcher.classList.toggle("is-open", isOpen);

    if (isOpen) {
      els.panel.removeAttribute("inert");
      setTimeout(function () {
        if (els.input) els.input.focus();
      }, 60);
    } else {
      els.panel.setAttribute("inert", "");
    }
  }

  function sendChatMessage(rawText) {
    const els = getEls();
    const text = String(rawText || "").trim();
    if (!text || isSending) return;

    if (els.chips) els.chips.hidden = true;
    appendMessage("user", text);

    if (els.input) els.input.value = "";
    isSending = true;
    if (els.sendBtn) els.sendBtn.disabled = true;

    const typingRow = appendMessage("bot", "Thinking...");
    if (typingRow) typingRow.classList.add("chat-msg-typing");

    fetch("api/chat.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ message: text })
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (typingRow && typingRow.parentNode) typingRow.parentNode.removeChild(typingRow);
        if (data && data.ok && data.reply) {
          const sub = document.querySelector(".chat-header-sub");
          if (sub) {
            sub.textContent = data.mode === "gemini"
              ? "AI Assistant · Varieties, recipes & pricing"
              : "Catalog Guide · Varieties, ratios & pricing";
          }
          appendMessage("bot", data.reply, data.actions || []);
        } else {
          appendMessage("bot", (data && data.error) || "I could not reach the mill guide right now. Please try again.");
        }
      })
      .catch(function () {
        if (typingRow && typingRow.parentNode) typingRow.parentNode.removeChild(typingRow);
        appendMessage("bot", "Connection interrupted. Please try sending your question again.");
      })
      .finally(function () {
        isSending = false;
        if (els.sendBtn) els.sendBtn.disabled = false;
        if (isOpen && els.input) els.input.focus();
      });
  }

  function handleChatSubmit(e) {
    if (e) e.preventDefault();
    const els = getEls();
    if (!els.input) return;
    sendChatMessage(els.input.value);
  }

  function askQuickPrompt(text) {
    if (!isOpen) toggleChatWidget(true);
    sendChatMessage(text);
  }

  function resetChatConversation() {
    const els = getEls();
    fetch("api/chat.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "reset" })
    }).catch(function () {});

    if (els.messages) {
      els.messages.innerHTML = "";
      appendMessage(
        "bot",
        "Welcome to Jhosz Rice Mill. Ask me about our six Trishia and Alliah rice varieties, 1 kg to 25 kg bulk prices, stock levels, or exact water ratios for your pot."
      );
    }
    if (els.chips) els.chips.hidden = false;
  }

  window.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && isOpen) {
      toggleChatWidget(false);
      const els = getEls();
      if (els.launcher) els.launcher.focus();
    }
  });

  global.toggleChatWidget = toggleChatWidget;
  global.handleChatSubmit = handleChatSubmit;
  global.askQuickPrompt = askQuickPrompt;
  global.resetChatConversation = resetChatConversation;
})(window);
