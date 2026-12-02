/* Home Page Controller: Offerings, 8-Stage Journey of a Grain, Redirect Visuals */
(function (global) {
  let currentStageIndex = 0;
  let journeyVoiceEnabled = false;
  let scrollTicking = false;
  let isHomeMounted = false;

  function getStages() {
    return (global.RICEMILL_DATA && global.RICEMILL_DATA.stages) || [];
  }

  function renderHomeVisuals() {
    const heroSlot = document.getElementById("home-hero-visual-slot");
    if (heroSlot) {
      heroSlot.innerHTML = "";
      heroSlot.appendChild(global.makeVideoFrame("hero", {
        ratio: "16x9",
        mediaKey: "hero",
        durationSec: 32,
        initialSec: 8,
        eager: true
      }));
    }

    const sackSlots = document.querySelectorAll("[data-home-sack-variety]");
    for (let i = 0; i < sackSlots.length; i++) {
      const slot = sackSlots[i];
      const varietyId = slot.getAttribute("data-home-sack-variety");
      const varietyName = slot.getAttribute("data-home-sack-name") || varietyId;
      slot.innerHTML = "";
      slot.appendChild(global.makeVisual("sack", {
        variety: varietyId,
        sizeKg: 5,
        ratio: "4x3",
        mediaKey: "sack-" + varietyId,
        mediaNote: "Sample visual - will be replaced with studio photo of " + varietyName + " sack"
      }));
    }

    const bowlSlot = document.getElementById("home-redirect-bowl-slot");
    if (bowlSlot) {
      bowlSlot.innerHTML = "";
      bowlSlot.appendChild(global.makeVisual("cooked", {
        texture: "Fluffy",
        ratio: "4x3",
        mediaKey: "cooked-Fluffy"
      }));
    }

    const redirectSackSlot = document.getElementById("home-redirect-sack-slot");
    if (redirectSackSlot) {
      redirectSackSlot.innerHTML = "";
      redirectSackSlot.appendChild(global.makeVisual("sack", {
        variety: "super_sinandomeng",
        sizeKg: 25,
        ratio: "4x3",
        mediaKey: "sack-super_sinandomeng"
      }));
    }
  }

  function scrollToJourney() {
    const wrap = document.getElementById("journey-wrapper");
    if (wrap) wrap.scrollIntoView({ behavior: "smooth" });
  }

  function renderJourneyDots() {
    const row = document.getElementById("journey-dots-row");
    const stages = getStages();
    if (!row || !stages.length) return;
    let html = "";
    for (let i = 0; i < stages.length; i++) {
      html +=
        '<button type="button" class="stage-dot-btn' + (i === 0 ? ' active' : '') + '"' + (i === 0 ? ' aria-current="step"' : '') + ' onclick="playClick(); goToStage(' + i + ')" aria-label="Go to Stage ' + (i + 1) + ': ' + stages[i].title + '">' +
          (i + 1) +
        '</button>';
    }
    row.innerHTML = html;
  }

  function setStage(index) {
    const stages = getStages();
    if (!stages.length) return;

    const clampedIdx = global.clamp(index, 0, stages.length - 1);
    currentStageIndex = clampedIdx;
    const stage = stages[clampedIdx];

    const counterEl = document.getElementById("journey-stage-counter");
    const titleEl = document.getElementById("journey-stage-title");
    const captionEl = document.getElementById("journey-stage-caption");
    const holder = document.getElementById("journey-visual-holder");
    const sticky = document.getElementById("journey-sticky");
    const fill = document.getElementById("journey-progress-fill");
    const marker = document.getElementById("journey-grain-marker");

    if (counterEl) counterEl.textContent = "Stage " + (clampedIdx + 1) + " of " + stages.length;
    if (titleEl) titleEl.textContent = stage.title;
    if (captionEl) captionEl.textContent = stage.caption;

    if (holder) {
      const mediaMap = (global.RICEMILL_DATA && global.RICEMILL_DATA.mediaFiles) || {};
      const stageSrc = mediaMap["stage-" + clampedIdx] || "";
      const parsed = typeof global.parseMediaSource === "function"
        ? global.parseMediaSource(stageSrc)
        : { baseSrc: stageSrc, clipStart: 0, clipEnd: null };
      const existingFrame = holder.querySelector(".video-frame-wrap");

      if (
        existingFrame &&
        parsed.baseSrc &&
        existingFrame._baseSrc === parsed.baseSrc &&
        typeof existingFrame.setClipSegment === "function"
      ) {
        existingFrame.setClipSegment(parsed.clipStart, parsed.clipEnd);
      } else {
        holder.innerHTML = "";
        holder.appendChild(global.makeVideoFrame("stage", {
          stageIndex: clampedIdx,
          ratio: "16x9",
          mediaKey: "stage-" + clampedIdx,
          durationSec: 10,
          initialSec: 0,
          eager: true
        }));
      }
    }

    if (sticky) {
      const isDark = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches;
      const stageColor = isDark ? (stage.bgDark || "#19211b") : stage.bg;
      sticky.style.setProperty("--stage-bg", stageColor);
    }

    const pct = (clampedIdx / (stages.length - 1)) * 100;
    if (fill) fill.style.width = pct + "%";
    if (marker) marker.style.left = pct + "%";

    const dots = document.querySelectorAll("#journey-dots-row .stage-dot-btn");
    for (let i = 0; i < dots.length; i++) {
      const isCurrent = i === clampedIdx;
      dots[i].classList.toggle("active", isCurrent);
      if (isCurrent) dots[i].setAttribute("aria-current", "step");
      else dots[i].removeAttribute("aria-current");
    }

    if (journeyVoiceEnabled && global.speechSupported) {
      global.speakText("Stage " + (clampedIdx + 1) + ". " + stage.title + ". " + stage.caption);
    }

    if (isHomeMounted && !global.isSoundMuted()) {
      global.startStageSound(stage.mood);
    }
  }

  function goToStage(i) {
    const stages = getStages();
    const targetIdx = global.clamp(i, 0, stages.length - 1);
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const wrapperTop = wrapper.getBoundingClientRect().top + window.scrollY;
    const scrollable = wrapper.offsetHeight - window.innerHeight;
    const targetScroll = wrapperTop + ((targetIdx + 0.15) / stages.length) * scrollable;
    window.scrollTo({ top: targetScroll, behavior: "smooth" });
    if (targetIdx !== currentStageIndex) {
      setStage(targetIdx);
    }
  }

  function stepStage(delta) {
    goToStage(currentStageIndex + delta);
  }

  function toggleJourneyVoice() {
    global.playClick();
    if (!global.speechSupported) {
      const unsup = document.getElementById("journey-voice-unsupported");
      if (unsup) unsup.hidden = false;
      return;
    }
    journeyVoiceEnabled = !journeyVoiceEnabled;
    const btn = document.getElementById("journey-voice-btn");
    if (btn) {
      btn.textContent = journeyVoiceEnabled ? "Voice: On" : "Voice: Off";
      btn.classList.toggle("btn-active", journeyVoiceEnabled);
    }

    const stages = getStages();
    if (journeyVoiceEnabled && stages[currentStageIndex]) {
      const st = stages[currentStageIndex];
      global.speakText("Stage " + (currentStageIndex + 1) + ". " + st.title + ". " + st.caption);
    } else {
      global.cancelSpeech();
    }
  }

  function goToShopWithSound(e, href) {
    if (e) e.preventDefault();
    global.playPour();
    const target = href || "shop.php";
    setTimeout(function () {
      if (typeof global.navigateTo === "function") {
        global.navigateTo(target);
      } else {
        window.location.href = target;
      }
    }, 180);
  }

  function syncJourneyOnScroll() {
    scrollTicking = false;
    if (!isHomeMounted) return;
    const wrapper = document.getElementById("journey-wrapper");
    if (!wrapper) return;
    const rect = wrapper.getBoundingClientRect();
    const denom = rect.height - window.innerHeight;
    if (denom <= 0) return;
    const progress = global.clamp((-rect.top) / denom, 0, 1);
    const stageIdx = Math.min(7, Math.floor(progress * 8));
    if (stageIdx !== currentStageIndex) {
      setStage(stageIdx);
    }
  }

  function onScroll() {
    if (!isHomeMounted) return;
    if (!scrollTicking) {
      scrollTicking = true;
      requestAnimationFrame(syncJourneyOnScroll);
    }
  }

  window.addEventListener("scroll", onScroll, { passive: true });

  function mountHome() {
    isHomeMounted = true;
    currentStageIndex = 0;
    journeyVoiceEnabled = false;

    if (!global.speechSupported) {
      const unsup = document.getElementById("journey-voice-unsupported");
      if (unsup) unsup.hidden = false;
    }

    global.onGlobalSoundEnabled = function () {
      if (!isHomeMounted) return;
      const stages = getStages();
      if (stages[currentStageIndex]) {
        global.startStageSound(stages[currentStageIndex].mood);
      }
    };

    renderHomeVisuals();
    renderJourneyDots();
    setStage(0);
  }

  function unmountHome() {
    isHomeMounted = false;
    journeyVoiceEnabled = false;
    if (typeof global.stopStageSound === "function") {
      global.stopStageSound();
    }
  }

  global.RICEMILL_PAGES = global.RICEMILL_PAGES || {};
  global.RICEMILL_PAGES.home = { mount: mountHome, unmount: unmountHome };

  global.scrollToJourney = scrollToJourney;
  global.goToStage = goToStage;
  global.stepStage = stepStage;
  global.toggleJourneyVoice = toggleJourneyVoice;
  global.goToShopWithSound = goToShopWithSound;
})(window);
