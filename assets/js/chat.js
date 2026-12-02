/* Kuya Ben — Jhosz Rice Mill Morphing Persona Chatbot Controller */
(function (global) {
  let isOpen = false;
  let isSending = false;

  function getEls() {
    return {
      shell: document.getElementById("mill-chat-shell"),
      launcher: document.getElementById("mill-chat-launcher"),
      panel: document.getElementById("mill-chat-panel"),
      messages: document.getElementById("mill-chat-messages"),
      form: document.getElementById("mill-chat-form"),
      input: document.getElementById("mill-chat-input"),
      sendBtn: document.getElementById("mill-chat-send"),
      chips: document.getElementById("mill-chat-chips")
    };
  }

  function autoResizeInput(textarea) {
    if (!textarea) return;
    textarea.style.height = "auto";
    const nextHeight = Math.min(textarea.scrollHeight, 124);
    textarea.style.height = Math.max(42, nextHeight) + "px";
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
    if (!els.shell || !els.panel || !els.launcher) return;
    isOpen = typeof forceState === "boolean" ? forceState : !isOpen;

    els.shell.classList.toggle("is-open", isOpen);
    els.shell.setAttribute("data-open", isOpen ? "true" : "false");
    els.launcher.setAttribute("aria-expanded", isOpen ? "true" : "false");

    if (isOpen) {
      els.panel.removeAttribute("inert");
      setTimeout(function () {
        if (els.input) {
          autoResizeInput(els.input);
          els.input.focus();
        }
        scrollMessagesToBottom();
      }, 220);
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

    if (els.input) {
      els.input.value = "";
      autoResizeInput(els.input);
    }
    isSending = true;
    if (els.sendBtn) els.sendBtn.disabled = true;

    const typingRow = appendMessage("bot", "Kuya Ben is checking the mill ledger...");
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
              ? "Head Miller · Online now"
              : "Head Miller · Jhosz Rice Mill";
          }
          appendMessage("bot", data.reply, data.actions || []);
        } else {
          appendMessage("bot", (data && data.error) || "I could not answer right now. Please try again in a moment.");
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
        "Magandang araw! I'm Kuya Ben, Head Miller at Jhosz Rice Mill in Balagtas, Bulacan. Tell me what you're cooking or how many kilos you need, and I'll help you pick the right Trishia or Alliah sack."
      );
    }
    if (els.chips) els.chips.hidden = false;
  }

  function wireInputListeners() {
    const els = getEls();
    if (!els.input || els.input.dataset.wired) return;
    els.input.dataset.wired = "1";

    els.input.addEventListener("input", function () {
      autoResizeInput(els.input);
    });

    els.input.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && !e.shiftKey) {
        e.preventDefault();
        handleChatSubmit(e);
      }
    });
  }

  document.addEventListener("DOMContentLoaded", wireInputListeners);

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
