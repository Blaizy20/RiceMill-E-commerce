/* Butil — Jhosz Rice Mill Grain Mascot Chatbot Controller (Inline Media Embeds + TTS Voice) */
(function (global) {
  let isOpen = false;
  let isSending = false;
  let clearConfirmTimer = null;
  let clearConfirmArmed = false;
  let autoVoiceEnabled = false;
  let activeTtsBtn = null;

  const SUPPORTS_FIELD_SIZING =
    typeof window !== "undefined" &&
    window.CSS &&
    typeof window.CSS.supports === "function" &&
    window.CSS.supports("field-sizing", "content");

  function isSpeechAvailable() {
    return Boolean(
      typeof window !== "undefined" &&
      ("speechSynthesis" in window) &&
      ("SpeechSynthesisUtterance" in window)
    );
  }

  function getEls() {
    return {
      shell: document.getElementById("mill-chat-shell"),
      launcher: document.getElementById("mill-chat-launcher"),
      panel: document.getElementById("mill-chat-panel"),
      messages: document.getElementById("mill-chat-messages"),
      form: document.getElementById("mill-chat-form"),
      input: document.getElementById("mill-chat-input"),
      sendBtn: document.getElementById("mill-chat-send"),
      chips: document.getElementById("mill-chat-chips"),
      voiceToggle: document.getElementById("mill-chat-voice-toggle")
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

  /* NATURAL SPEECH FORMATTER & TTS CONTROLS */
  function formatTextForSpeech(rawText) {
    return String(rawText || "")
      .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, "$1")
      .replace(/https?:\/\/[^\s<>"']+/g, "")
      .replace(/₱\s*([0-9,]+(?:\.[0-9]+)?)/g, "$1 pesos")
      .replace(/(\d+)\s*:\s*(\d+(?:\.\d+)?)/g, "$1 to $2")
      .replace(/\b(\d+(?:\.\d+)?)\s*kg\b/gi, "$1 kilograms")
      .replace(/\b(\d+(?:\.\d+)?)\s*ml\b/gi, "$1 milliliters")
      .replace(/\b(\d+)\s*mins?\b/gi, "$1 minutes")
      .replace(/\btbsp\b/gi, "tablespoons")
      .replace(/\btsp\b/gi, "teaspoons")
      .replace(/[•·]/g, ", ")
      .replace(/→/g, " to ")
      .replace(/\s+/g, " ")
      .trim();
  }

  function setTtsButtonState(btn, speaking) {
    if (!btn) return;
    btn.classList.toggle("is-speaking", Boolean(speaking));
    btn.setAttribute("aria-pressed", speaking ? "true" : "false");
    btn.setAttribute("aria-label", speaking ? "Stop reading Butil's reply" : "Listen to Butil's reply");
    const labelEl = btn.querySelector(".chat-tts-label");
    if (labelEl) {
      labelEl.textContent = speaking ? "Stop" : "Listen";
    }
  }

  function stopChatSpeech() {
    if (activeTtsBtn) {
      setTtsButtonState(activeTtsBtn, false);
      activeTtsBtn = null;
    }
    if (typeof global.cancelSpeech === "function") {
      global.cancelSpeech();
    } else if (isSpeechAvailable()) {
      try { window.speechSynthesis.cancel(); } catch (e) {}
    }
  }

  function speakButilText(rawText, triggerBtn) {
    if (!isSpeechAvailable()) return;

    // Clicking the currently speaking button acts as Stop
    if (triggerBtn && activeTtsBtn === triggerBtn) {
      stopChatSpeech();
      return;
    }

    stopChatSpeech();

    const speechBody = formatTextForSpeech(rawText);
    if (!speechBody) return;

    if (triggerBtn) {
      activeTtsBtn = triggerBtn;
      setTtsButtonState(triggerBtn, true);
    }

    const onFinish = function () {
      if (triggerBtn && activeTtsBtn === triggerBtn) {
        setTtsButtonState(triggerBtn, false);
        activeTtsBtn = null;
      }
    };

    if (typeof global.speakText === "function") {
      global.speakText(speechBody, {
        rate: 0.99,
        onEnd: onFinish,
        onError: onFinish
      });
    } else {
      const utter = new SpeechSynthesisUtterance(speechBody);
      utter.rate = 0.99;
      utter.onend = onFinish;
      utter.onerror = onFinish;
      window.speechSynthesis.speak(utter);
    }
  }

  function speakStaticGreeting(btn) {
    if (!btn) return;
    const bubble = btn.closest(".chat-bubble");
    const p = bubble ? bubble.querySelector("p") : null;
    const text = p ? p.textContent : "Hi! I'm Butil. Ask me which rice fits any dish, cooking tips, videos, or sack prices.";
    speakButilText(text, btn);
  }

  function syncVoiceToggleUI() {
    const els = getEls();
    if (!els.voiceToggle) return;
    if (!isSpeechAvailable()) {
      els.voiceToggle.hidden = true;
      return;
    }
    els.voiceToggle.classList.toggle("is-active", autoVoiceEnabled);
    els.voiceToggle.setAttribute("aria-pressed", autoVoiceEnabled ? "true" : "false");
    els.voiceToggle.setAttribute(
      "aria-label",
      autoVoiceEnabled ? "Turn off automatic voice reading" : "Auto-read Butil replies aloud"
    );
    const labelEl = els.voiceToggle.querySelector(".chat-voice-label");
    if (labelEl) {
      labelEl.textContent = autoVoiceEnabled ? "Voice: On" : "Voice";
    }
  }

  function toggleChatAutoVoice() {
    if (!isSpeechAvailable()) return;
    autoVoiceEnabled = !autoVoiceEnabled;
    if (!autoVoiceEnabled) {
      stopChatSpeech();
    }
    syncVoiceToggleUI();
  }

  function stopActiveChatMedia() {
    const els = getEls();
    if (!els.messages) return;

    // Pause any playing local HTML5 videos
    const videos = els.messages.querySelectorAll("video");
    for (let i = 0; i < videos.length; i++) {
      try { videos[i].pause(); } catch (e) {}
    }

    // Restore active YouTube iframes back to click-to-play facades so audio cannot leak when closed
    const activeStages = els.messages.querySelectorAll(".chat-yt-stage[data-embed-active='1']");
    for (let i = 0; i < activeStages.length; i++) {
      const stage = activeStages[i];
      if (typeof stage._restoreFacade === "function") {
        stage._restoreFacade();
      }
    }
  }

  /* VECTOR HELPERS */
  function createSvgIcon(paths, size) {
    const svgNS = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(svgNS, "svg");
    svg.setAttribute("width", String(size || 14));
    svg.setAttribute("height", String(size || 14));
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "2");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");
    for (let i = 0; i < paths.length; i++) {
      const spec = paths[i];
      const node = document.createElementNS(svgNS, spec.tag);
      const attrs = spec.attrs || {};
      const keys = Object.keys(attrs);
      for (let k = 0; k < keys.length; k++) {
        node.setAttribute(keys[k], attrs[keys[k]]);
      }
      svg.appendChild(node);
    }
    return svg;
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

  function createTtsButton(rawText) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "chat-tts-btn";
    btn.setAttribute("aria-pressed", "false");
    btn.setAttribute("aria-label", "Listen to Butil's reply");

    const icon = createSvgIcon([
      { tag: "polygon", attrs: { points: "11 5 6 9 2 9 2 15 6 15 11 19 11 5" } },
      { tag: "path", attrs: { d: "M15.54 8.46a5 5 0 0 1 0 7.07" } }
    ], 14);
    icon.classList.add("chat-tts-icon");

    const wave = document.createElement("span");
    wave.className = "chat-tts-wave";
    wave.setAttribute("aria-hidden", "true");
    for (let i = 0; i < 3; i++) {
      wave.appendChild(document.createElement("span"));
    }

    const label = document.createElement("span");
    label.className = "chat-tts-label";
    label.textContent = "Listen";

    btn.appendChild(icon);
    btn.appendChild(wave);
    btn.appendChild(label);

    btn.addEventListener("click", function () {
      speakButilText(rawText, btn);
    });
    return btn;
  }

  /* INLINE MULTIMEDIA EMBED BUILDERS */
  function createProductEmbedNode(item) {
    const card = document.createElement("a");
    card.className = "chat-embed-product";
    card.href = item.href || "shop.php";
    card.addEventListener("click", function (ev) {
      if (typeof global.navigateTo === "function" && item.href) {
        ev.preventDefault();
        stopChatSpeech();
        stopActiveChatMedia();
        global.navigateTo(item.href);
      }
    });

    const thumbWrap = document.createElement("div");
    thumbWrap.className = "chat-embed-product-thumb";
    const img = document.createElement("img");
    img.src = item.image || item.grainImage || "";
    img.alt = item.name ? (item.name + " rice sack") : "Jhosz Rice Mill variety";
    img.loading = "lazy";
    img.decoding = "async";
    img.width = 64;
    img.height = 64;
    thumbWrap.appendChild(img);

    const body = document.createElement("div");
    body.className = "chat-embed-product-body";

    const title = document.createElement("strong");
    title.className = "chat-embed-product-title";
    title.textContent = item.name || "Rice Variety";

    const priceLine = document.createElement("span");
    priceLine.className = "chat-embed-product-price tabular-nums";
    priceLine.textContent =
      (item.price25 || "") + " (25 kg) · " + (item.price50 || "") + " (50 kg)";

    const metaLine = document.createElement("span");
    metaLine.className = "chat-embed-product-meta";
    const stockText = Number(item.stock || 0) === 0
      ? "Out of stock"
      : (item.stock + " sacks in stock");
    metaLine.textContent = "Ratio " + (item.ratio || "1 : 1.25") + " · " + stockText;

    body.appendChild(title);
    body.appendChild(priceLine);
    body.appendChild(metaLine);

    const arrow = document.createElement("span");
    arrow.className = "chat-embed-product-arrow";
    arrow.setAttribute("aria-hidden", "true");
    arrow.textContent = "→";

    card.appendChild(thumbWrap);
    card.appendChild(body);
    card.appendChild(arrow);
    return card;
  }

  function createYouTubeEmbedNode(item) {
    const ytId = String(item.youtubeId || "").trim();
    if (!ytId) return null;

    const wrap = document.createElement("div");
    wrap.className = "chat-embed-media chat-embed-youtube";

    const stage = document.createElement("div");
    stage.className = "chat-yt-stage";
    stage.setAttribute("data-embed-active", "0");

    const titleStr = String(item.title || "Recipe Video Tutorial");
    const channelStr = String(item.channel || "YouTube");
    const watchUrl = String(item.watchUrl || ("https://www.youtube.com/watch?v=" + encodeURIComponent(ytId)));

    function buildFacadeButton() {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "chat-yt-facade";
      btn.setAttribute("aria-label", "Play " + titleStr + " video inside chat");

      const img = document.createElement("img");
      img.className = "chat-yt-poster";
      img.src = item.thumb || ("https://i.ytimg.com/vi/" + encodeURIComponent(ytId) + "/hqdefault.jpg");
      img.alt = titleStr + " video preview";
      img.loading = "lazy";
      img.decoding = "async";
      img.width = 360;
      img.height = 202;
      if (item.fallbackThumb) {
        img.onerror = function () {
          if (!img.dataset.fbUsed) {
            img.dataset.fbUsed = "1";
            img.src = item.fallbackThumb;
          }
        };
      }

      const scrim = document.createElement("span");
      scrim.className = "chat-yt-scrim";
      scrim.setAttribute("aria-hidden", "true");

      const center = document.createElement("span");
      center.className = "chat-yt-play-center";
      center.setAttribute("aria-hidden", "true");

      const circle = document.createElement("span");
      circle.className = "chat-yt-play-circle";
      const playSvg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      playSvg.setAttribute("width", "18");
      playSvg.setAttribute("height", "18");
      playSvg.setAttribute("viewBox", "0 0 24 24");
      playSvg.setAttribute("fill", "none");
      const poly = document.createElementNS("http://www.w3.org/2000/svg", "polygon");
      poly.setAttribute("points", "8,5 20,12 8,19");
      poly.setAttribute("fill", "currentColor");
      playSvg.appendChild(poly);
      circle.appendChild(playSvg);

      const badge = document.createElement("span");
      badge.className = "chat-yt-play-label";
      badge.textContent = "Play Tutorial";

      center.appendChild(circle);
      center.appendChild(badge);

      btn.appendChild(img);
      btn.appendChild(scrim);
      btn.appendChild(center);

      btn.addEventListener("click", function () {
        stopChatSpeech();
        stopActiveChatMedia();
        if (typeof global.playClick === "function") global.playClick();

        const iframe = document.createElement("iframe");
        iframe.className = "chat-yt-iframe";
        iframe.src =
          "https://www.youtube.com/embed/" +
          encodeURIComponent(ytId) +
          "?autoplay=1&rel=0&modestbranding=1";
        iframe.title = titleStr;
        iframe.allow =
          "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
        iframe.allowFullscreen = true;
        iframe.referrerPolicy = "strict-origin-when-cross-origin";

        stage.setAttribute("data-embed-active", "1");
        stage.replaceChildren(iframe);
        scrollMessagesToBottom();
      });

      return btn;
    }

    stage._restoreFacade = function () {
      stage.setAttribute("data-embed-active", "0");
      stage.replaceChildren(buildFacadeButton());
    };
    stage.appendChild(buildFacadeButton());

    const bar = document.createElement("div");
    bar.className = "chat-embed-caption-bar";

    const meta = document.createElement("div");
    meta.className = "chat-embed-caption-copy";

    const titleEl = document.createElement("strong");
    titleEl.className = "chat-embed-title";
    titleEl.textContent = titleStr;

    const subEl = document.createElement("span");
    subEl.className = "chat-embed-sub";
    subEl.textContent = item.caption ? (channelStr + " · " + item.caption) : channelStr;

    meta.appendChild(titleEl);
    meta.appendChild(subEl);

    const ext = document.createElement("a");
    ext.className = "chat-embed-ext-link";
    ext.href = watchUrl;
    ext.target = "_blank";
    ext.rel = "noopener noreferrer";
    ext.textContent = "YouTube ↗";
    ext.setAttribute("aria-label", "Open " + titleStr + " on YouTube");

    bar.appendChild(meta);
    bar.appendChild(ext);

    wrap.appendChild(stage);
    wrap.appendChild(bar);
    return wrap;
  }

  function createLocalVideoEmbedNode(item) {
    if (!item.src) return null;

    const wrap = document.createElement("div");
    wrap.className = "chat-embed-media chat-embed-local-video";

    const video = document.createElement("video");
    video.className = "chat-local-video";
    video.controls = true;
    video.setAttribute("loading", "lazy");
    video.preload = "metadata";
    video.playsInline = true;
    video.width = 360;
    video.height = 202;
    if (item.poster) video.poster = item.poster;

    const source = document.createElement("source");
    source.src = item.src;
    source.type = "video/mp4";
    video.appendChild(source);

    video.addEventListener("play", function () {
      stopChatSpeech();
    });

    const bar = document.createElement("div");
    bar.className = "chat-embed-caption-bar";

    const meta = document.createElement("div");
    meta.className = "chat-embed-caption-copy";
    const titleEl = document.createElement("strong");
    titleEl.className = "chat-embed-title";
    titleEl.textContent = item.title || "Mill Line Clip";
    const subEl = document.createElement("span");
    subEl.className = "chat-embed-sub";
    subEl.textContent = item.caption || "Jhosz Rice Mill";
    meta.appendChild(titleEl);
    meta.appendChild(subEl);
    bar.appendChild(meta);

    wrap.appendChild(video);
    wrap.appendChild(bar);
    return wrap;
  }

  function createImageEmbedNode(item) {
    if (!item.src) return null;

    const wrap = document.createElement("figure");
    wrap.className = "chat-embed-media chat-embed-image";

    const img = document.createElement("img");
    img.className = "chat-embed-photo";
    img.src = item.src;
    img.alt = item.alt || item.title || "Jhosz Rice Mill photo";
    img.loading = "lazy";
    img.decoding = "async";
    img.width = 360;
    img.height = 202;

    const caption = document.createElement("figcaption");
    caption.className = "chat-embed-caption-bar";

    const meta = document.createElement("div");
    meta.className = "chat-embed-caption-copy";
    if (item.title) {
      const titleEl = document.createElement("strong");
      titleEl.className = "chat-embed-title";
      titleEl.textContent = item.title;
      meta.appendChild(titleEl);
    }
    if (item.caption) {
      const subEl = document.createElement("span");
      subEl.className = "chat-embed-sub";
      subEl.textContent = item.caption;
      meta.appendChild(subEl);
    }
    caption.appendChild(meta);

    wrap.appendChild(img);
    wrap.appendChild(caption);
    return wrap;
  }

  function appendEmbeds(bubble, embeds) {
    if (!Array.isArray(embeds) || embeds.length === 0) return;
    const stack = document.createElement("div");
    stack.className = "chat-embeds-stack";

    for (let i = 0; i < embeds.length; i++) {
      const item = embeds[i];
      if (!item || !item.type) continue;
      let node = null;
      if (item.type === "product") {
        node = createProductEmbedNode(item);
      } else if (item.type === "youtube") {
        node = createYouTubeEmbedNode(item);
      } else if (item.type === "video") {
        node = createLocalVideoEmbedNode(item);
      } else if (item.type === "image") {
        node = createImageEmbedNode(item);
      }
      if (node) stack.appendChild(node);
    }

    if (stack.childNodes.length > 0) {
      bubble.appendChild(stack);
    }
  }

  function appendMessage(role, text, actions, retryText, embeds, options) {
    const els = getEls();
    if (!els.messages) return null;
    const opts = options || {};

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

    // Inline rich multimedia embeds (product cards, playable YouTube videos, mill clips, photos)
    if (role !== "user" && Array.isArray(embeds) && embeds.length > 0) {
      appendEmbeds(bubble, embeds);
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

    // Action pills + per-message Listen (TTS) control strip
    const hasActions = role !== "user" && Array.isArray(actions) && actions.length > 0;
    const showTts = role !== "user" && !opts.isTyping && !retryText && isSpeechAvailable();
    let ttsBtnRef = null;

    if (hasActions || showTts) {
      const footerBar = document.createElement("div");
      footerBar.className = "chat-msg-tools";

      if (showTts) {
        ttsBtnRef = createTtsButton(text);
        footerBar.appendChild(ttsBtnRef);
      }

      if (hasActions) {
        for (let i = 0; i < actions.length; i++) {
          const a = actions[i];
          if (!a || !a.href || !a.label) continue;
          const isExternal = Boolean(a.external) || /^https?:\/\//i.test(a.href);
          const link = document.createElement("a");
          link.className =
            "chat-action-link" +
            (a.isYouTube ? " chat-action-youtube" : (isExternal ? " chat-action-external" : ""));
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
                stopChatSpeech();
                stopActiveChatMedia();
                global.navigateTo(a.href);
              }
            });
          }
          footerBar.appendChild(link);
        }
      }

      if (footerBar.childNodes.length > 0) {
        bubble.appendChild(footerBar);
      }
    }

    row.appendChild(bubble);
    els.messages.appendChild(row);
    if (role !== "user" && els.messages && row.offsetHeight > els.messages.clientHeight * 0.72) {
      els.messages.scrollTop = Math.max(0, row.offsetTop - els.messages.offsetTop - 10);
    } else {
      scrollMessagesToBottom();
    }

    // Auto-speak incoming Butil reply when the visitor toggled Voice: On
    if (opts.autoSpeak && autoVoiceEnabled && ttsBtnRef) {
      speakButilText(text, ttsBtnRef);
    }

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
      syncVoiceToggleUI();
      setTimeout(function () {
        if (els.input) {
          autoResizeInput(els.input);
          els.input.focus();
        }
        scrollMessagesToBottom();
      }, 220);
    } else {
      stopChatSpeech();
      stopActiveChatMedia();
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

    stopChatSpeech();
    if (els.chips) els.chips.hidden = true;
    appendMessage("user", text);

    if (els.input) {
      els.input.value = "";
      autoResizeInput(els.input);
    }
    isSending = true;
    if (els.sendBtn) els.sendBtn.disabled = true;

    const typingRow = appendMessage(
      "bot",
      "Butil is sifting through the mill ledger...",
      [],
      null,
      [],
      { isTyping: true }
    );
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
          appendMessage(
            "bot",
            data.reply,
            data.actions || [],
            null,
            data.embeds || [],
            { autoSpeak: true }
          );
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
    stopChatSpeech();
    stopActiveChatMedia();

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
        "Hi! I'm Butil. Ask me which rice fits any dish, cooking tips, videos, or sack prices."
      );
    }
    if (els.chips) els.chips.hidden = false;
  }

  function wireInputListeners() {
    syncVoiceToggleUI();
    if (!isSpeechAvailable()) {
      const staticBtns = document.querySelectorAll(".chat-tts-btn");
      for (let i = 0; i < staticBtns.length; i++) {
        staticBtns[i].hidden = true;
      }
    }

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

  window.addEventListener("beforeunload", function () {
    stopChatSpeech();
  });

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
  global.toggleChatAutoVoice = toggleChatAutoVoice;
  global.speakStaticGreeting = speakStaticGreeting;
  global.stopChatSpeech = stopChatSpeech;
})(window);
