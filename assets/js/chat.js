/* Butil — Jhosz Rice Mill Grain Mascot Chatbot Controller */
(function (global) {
  let isOpen = false;
  let isSending = false;
  let clearConfirmTimer = null;
  let clearConfirmArmed = false;

  const SUPPORTS_FIELD_SIZING =
    typeof window !== "undefined" &&
    window.CSS &&
    typeof window.CSS.supports === "function" &&
    window.CSS.supports("field-sizing", "content");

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
    if (!textarea || SUPPORTS_FIELD_SIZING) return;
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

  function createBotAvatarNode() {
    const avatar = document.createElement("span");
    avatar.className = "chat-bot-avatar";
    avatar.setAttribute("aria-hidden", "true");
    const svgNS = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(svgNS, "svg");
    svg.setAttribute("viewBox", "0 0 48 48");
    svg.setAttribute("width", "24");
    svg.setAttribute("height", "24");
    const use = document.createElementNS(svgNS, "use");
    use.setAttribute("href", "#butil-mascot-mark");
    svg.appendChild(use);
    avatar.appendChild(svg);
    return avatar;
  }

  function appendMessage(role, text, actions, retryText) {
    const els = getEls();
    if (!els.messages) return null;

    const row = document.createElement("div");
    row.className = "chat-msg-row " + (role === "user" ? "chat-msg-user" : "chat-msg-bot");

    if (role !== "user") {
      row.appendChild(createBotAvatarNode());
    }

    const bubble = document.createElement("div");
    bubble.className = "chat-bubble " + (role === "user" ? "chat-bubble-user" : "chat-bubble-bot");

    function appendLinkedText(parentEl, rawLine) {
      const pattern = /\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)|(https?:\/\/[^\s<>"']+)/g;
      let lastIdx = 0;
      let match;
      while ((match = pattern.exec(rawLine)) !== null) {
        if (match.index > lastIdx) {
          parentEl.appendChild(document.createTextNode(rawLine.slice(lastIdx, match.index)));
        }
        const link = document.createElement("a");
        link.className = "chat-inline-link";
        link.href = match[2] || match[3];
        link.target = "_blank";
        link.rel = "noopener noreferrer";
        link.textContent = match[1] || match[3];
        parentEl.appendChild(link);
        lastIdx = pattern.lastIndex;
      }
      if (lastIdx < rawLine.length) {
        parentEl.appendChild(document.createTextNode(rawLine.slice(lastIdx)));
      }
    }

    const lines = String(text || "").split(/\n+/);
    for (let i = 0; i < lines.length; i++) {
      const p = document.createElement("p");
      if (role === "user") {
        p.textContent = lines[i];
      } else {
        appendLinkedText(p, lines[i]);
      }
      bubble.appendChild(p);
    }

    if (role !== "user" && retryText) {
      const retryWrap = document.createElement("div");
      retryWrap.className = "chat-actions-row";
      const retryBtn = document.createElement("button");
      retryBtn.type = "button";
      retryBtn.className = "chat-retry-btn";
      retryBtn.textContent = "Retry";
      retryBtn.addEventListener("click", function () {
        if (row.parentNode) row.parentNode.removeChild(row);
        sendChatMessage(retryText);
      });
      retryWrap.appendChild(retryBtn);
      bubble.appendChild(retryWrap);
    }

    if (role !== "user" && Array.isArray(actions) && actions.length > 0) {
      const actRow = document.createElement("div");
      actRow.className = "chat-actions-row";
      for (let i = 0; i < actions.length; i++) {
        const a = actions[i];
        if (!a || !a.href || !a.label) continue;
        const isExternal = Boolean(a.external) || /^https?:\/\//i.test(a.href);
        const link = document.createElement("a");
        link.className = "chat-action-link" + (a.isYouTube ? " chat-action-youtube" : (isExternal ? " chat-action-external" : ""));
        link.href = a.href;
        if (isExternal) {
          link.target = "_blank";
          link.rel = "noopener noreferrer";
          const prefix = a.isYouTube ? "▶ " : "";
          link.textContent = prefix + a.label + " ↗";
        } else {
          link.textContent = a.label;
          link.addEventListener("click", function (ev) {
            if (typeof global.navigateTo === "function") {
              ev.preventDefault();
              global.navigateTo(a.href);
            }
          });
        }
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
      const focusInside = els.panel.contains(document.activeElement);
      els.panel.setAttribute("inert", "");
      if (focusInside && els.launcher) {
        els.launcher.focus();
      }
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

    const typingRow = appendMessage("bot", "Butil is sifting through the mill ledger...");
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
              ? "Mill Mascot · Online now"
              : "Mill Mascot · Jhosz Rice Mill";
          }
          appendMessage("bot", data.reply, data.actions || []);
        } else {
          appendMessage(
            "bot",
            (data && data.error) || "I could not answer right now. Please try again in a moment.",
            [],
            text
          );
        }
      })
      .catch(function () {
        if (typingRow && typingRow.parentNode) typingRow.parentNode.removeChild(typingRow);
        appendMessage("bot", "Connection interrupted. Please try sending your question again.", [], text);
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

  function prefillChatPrompt(text) {
    if (!isOpen) toggleChatWidget(true);
    const els = getEls();
    if (!els.input) return;
    els.input.value = String(text || "");
    autoResizeInput(els.input);
    setTimeout(function () {
      if (!els.input) return;
      els.input.focus();
      try {
        const len = els.input.value.length;
        els.input.setSelectionRange(len, len);
      } catch (e) {}
    }, 240);
  }

  function disarmClearConfirm() {
    clearConfirmArmed = false;
    if (clearConfirmTimer) {
      clearTimeout(clearConfirmTimer);
      clearConfirmTimer = null;
    }
    const clearBtn = document.querySelector(".chat-header-actions .chat-icon-btn[onclick*='resetChatConversation']");
    if (clearBtn) {
      clearBtn.textContent = "Clear";
      clearBtn.classList.remove("is-confirming");
    }
  }

  function resetChatConversation() {
    const clearBtn = document.querySelector(".chat-header-actions .chat-icon-btn[onclick*='resetChatConversation']");
    if (!clearConfirmArmed) {
      clearConfirmArmed = true;
      if (clearBtn) {
        clearBtn.textContent = "Confirm?";
        clearBtn.classList.add("is-confirming");
      }
      if (clearConfirmTimer) clearTimeout(clearConfirmTimer);
      clearConfirmTimer = setTimeout(disarmClearConfirm, 4000);
      return;
    }
    disarmClearConfirm();

    const els = getEls();
    fetch("api/chat.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "reset" })
    }).catch(function () {});

    if (els.messages) {
      els.messages.replaceChildren();
      appendMessage(
        "bot",
        "Magandang araw! I'm Butil, the rice-grain mascot of Jhosz Rice Mill in Balagtas, Bulacan. Tell me what you're cooking or whether you need 25 kg or 50 kg sacks, and I'll match you with the right Trishia or Alliah variety."
      );
    }
    if (els.chips) els.chips.hidden = false;
  }

  function wireInputListeners() {
    const els = getEls();
    if (!els.input || els.input.dataset.wired) return;
    els.input.dataset.wired = "1";

    if (!SUPPORTS_FIELD_SIZING) {
      els.input.addEventListener("input", function () {
        autoResizeInput(els.input);
      });
    }

    els.input.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && !e.shiftKey) {
        e.preventDefault();
        if (e.isComposing || e.keyCode === 229) {
          return;
        }
        if (els.form && typeof els.form.requestSubmit === "function") {
          els.form.requestSubmit();
        } else {
          handleChatSubmit(e);
        }
      }
    });
  }

  document.addEventListener("DOMContentLoaded", wireInputListeners);

  window.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && isOpen) {
      if (document.querySelector("dialog[open]") || document.querySelector("#cart-drawer.open")) {
        return;
      }
      toggleChatWidget(false);
    }
  });

  global.toggleChatWidget = toggleChatWidget;
  global.handleChatSubmit = handleChatSubmit;
  global.askQuickPrompt = askQuickPrompt;
  global.prefillChatPrompt = prefillChatPrompt;
  global.resetChatConversation = resetChatConversation;
})(window);
