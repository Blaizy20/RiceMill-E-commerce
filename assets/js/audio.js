/* Shared Web Audio Synthesizer & Speech Synthesis */
(function (global) {
  let audioCtx = null;
  let soundMuted = true;
  let masterVolume = 0.65;
  let stageOsc = null;
  let stageNoiseNode = null;
  let stageGainNode = null;

  let preferredVoice = null;
  const speechSupported = ("speechSynthesis" in window) && ("SpeechSynthesisUtterance" in window);

  function clamp(val, min, max) {
    return Math.max(min, Math.min(max, val));
  }

  function loadVoices() {
    if (!speechSupported) return;
    const voices = window.speechSynthesis.getVoices();
    if (voices && voices.length > 0) {
      preferredVoice = voices.find(function (v) {
        return v.lang && v.lang.toLowerCase().indexOf("en") === 0;
      }) || voices[0];
    }
  }

  if (speechSupported) {
    loadVoices();
    if (typeof window.speechSynthesis.onvoiceschanged !== "undefined") {
      window.speechSynthesis.onvoiceschanged = loadVoices;
    }
  }

  let speechToken = 0;

  function speakText(text, options) {
    const opts = (options && typeof options === "object") ? options : {};
    if (!speechSupported) {
      if (typeof opts.onError === "function") opts.onError();
      return null;
    }
    speechToken += 1;
    const activeToken = speechToken;
    window.speechSynthesis.cancel();

    const utter = new SpeechSynthesisUtterance(String(text || ""));
    if (preferredVoice) utter.voice = preferredVoice;
    utter.rate = typeof opts.rate === "number" ? clamp(opts.rate, 0.75, 1.35) : 0.98;

    let settled = false;
    function settle(cbKey) {
      if (settled || activeToken !== speechToken) return;
      settled = true;
      if (typeof opts[cbKey] === "function") opts[cbKey]();
    }

    utter.onend = function () { settle("onEnd"); };
    utter.onerror = function () { settle("onError"); };

    window.speechSynthesis.speak(utter);
    return utter;
  }

  function cancelSpeech() {
    speechToken += 1;
    if (speechSupported) {
      window.speechSynthesis.cancel();
    }
  }

  function ensureAudioContext() {
    if (!audioCtx) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (Ctx) {
        audioCtx = new Ctx();
      }
    }
    if (audioCtx && audioCtx.state === "suspended") {
      audioCtx.resume();
    }
  }

  function isSoundMuted() {
    return soundMuted;
  }

  function toggleGlobalSound() {
    ensureAudioContext();
    soundMuted = !soundMuted;
    const btn = document.getElementById("sound-toggle-btn");
    if (btn) {
      btn.textContent = soundMuted ? "Sound: Off" : "Sound: On";
      btn.classList.toggle("btn-active", !soundMuted);
      btn.setAttribute("aria-pressed", soundMuted ? "false" : "true");
    }

    if (soundMuted) {
      stopStageSound();
    } else {
      playClick();
      if (typeof global.onGlobalSoundEnabled === "function") {
        global.onGlobalSoundEnabled();
      }
    }
  }

  function updateSoundVolume(val) {
    masterVolume = clamp(Number(val) / 100, 0, 1);
    if (stageGainNode && audioCtx) {
      stageGainNode.gain.setTargetAtTime(0.06 * masterVolume, audioCtx.currentTime, 0.05);
    }
  }

  // REPLACE WITH REAL AUDIO FILE LATER
  function playClick() {
    if (soundMuted) return;
    ensureAudioContext();
    if (!audioCtx) return;

    const now = audioCtx.currentTime;
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    osc.type = "triangle";
    osc.frequency.setValueAtTime(520, now);
    osc.frequency.exponentialRampToValueAtTime(180, now + 0.045);

    gain.gain.setValueAtTime(0.18 * masterVolume, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.045);

    osc.connect(gain);
    gain.connect(audioCtx.destination);
    osc.start(now);
    osc.stop(now + 0.05);
  }

  // REPLACE WITH REAL AUDIO FILE LATER
  function playPour() {
    if (soundMuted) return;
    ensureAudioContext();
    if (!audioCtx) return;

    const duration = 0.8;
    const bufferSize = Math.floor(audioCtx.sampleRate * duration);
    const buffer = audioCtx.createBuffer(1, bufferSize, audioCtx.sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) {
      data[i] = (Math.random() * 2 - 1) * Math.sin((i / bufferSize) * Math.PI);
    }

    const noise = audioCtx.createBufferSource();
    noise.buffer = buffer;

    const filter = audioCtx.createBiquadFilter();
    filter.type = "bandpass";
    filter.frequency.setValueAtTime(1100, audioCtx.currentTime);
    filter.Q.setValueAtTime(1.8, audioCtx.currentTime);

    const gain = audioCtx.createGain();
    gain.gain.setValueAtTime(0.28 * masterVolume, audioCtx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + duration);

    noise.connect(filter);
    filter.connect(gain);
    gain.connect(audioCtx.destination);
    noise.start();
  }

  // REPLACE WITH REAL AUDIO FILE LATER
  function playBubble() {
    if (soundMuted) return;
    ensureAudioContext();
    if (!audioCtx) return;

    const now = audioCtx.currentTime;
    for (let i = 0; i < 3; i++) {
      const start = now + i * 0.14 + Math.random() * 0.05;
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      const baseFreq = 260 + Math.random() * 220;

      osc.type = "sine";
      osc.frequency.setValueAtTime(baseFreq, start);
      osc.frequency.exponentialRampToValueAtTime(baseFreq * 1.45, start + 0.09);

      gain.gain.setValueAtTime(0.12 * masterVolume, start);
      gain.gain.exponentialRampToValueAtTime(0.001, start + 0.095);

      osc.connect(gain);
      gain.connect(audioCtx.destination);
      osc.start(start);
      osc.stop(start + 0.1);
    }
  }

  // REPLACE WITH REAL AUDIO FILE LATER
  function startStageSound(moodIndex) {
    stopStageSound();
    if (soundMuted) return;
    ensureAudioContext();
    if (!audioCtx) return;

    const oscFreqMap = [220, 190, 150, 125, 82, 90, 140, 240];
    const filterFreqMap = [900, 750, 520, 440, 240, 280, 500, 1050];

    const oscFreq = oscFreqMap[moodIndex] || 160;
    const filtFreq = filterFreqMap[moodIndex] || 500;

    stageOsc = audioCtx.createOscillator();
    stageOsc.type = (moodIndex === 4 || moodIndex === 5) ? "sawtooth" : "sine";
    stageOsc.frequency.setValueAtTime(oscFreq, audioCtx.currentTime);

    const bufferSize = audioCtx.sampleRate * 2;
    const noiseBuffer = audioCtx.createBuffer(1, bufferSize, audioCtx.sampleRate);
    const out = noiseBuffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) {
      out[i] = (Math.random() * 2 - 1) * 0.35;
    }

    stageNoiseNode = audioCtx.createBufferSource();
    stageNoiseNode.buffer = noiseBuffer;
    stageNoiseNode.loop = true;

    const filter = audioCtx.createBiquadFilter();
    filter.type = "lowpass";
    filter.frequency.setValueAtTime(filtFreq, audioCtx.currentTime);

    stageGainNode = audioCtx.createGain();
    stageGainNode.gain.setValueAtTime(0.055 * masterVolume, audioCtx.currentTime);

    stageOsc.connect(filter);
    stageNoiseNode.connect(filter);
    filter.connect(stageGainNode);
    stageGainNode.connect(audioCtx.destination);

    stageOsc.start();
    stageNoiseNode.start();
  }

  // REPLACE WITH REAL AUDIO FILE LATER
  function stopStageSound() {
    if (stageOsc) {
      try { stageOsc.stop(); stageOsc.disconnect(); } catch (e) {}
      stageOsc = null;
    }
    if (stageNoiseNode) {
      try { stageNoiseNode.stop(); stageNoiseNode.disconnect(); } catch (e) {}
      stageNoiseNode = null;
    }
    if (stageGainNode) {
      try { stageGainNode.disconnect(); } catch (e) {}
      stageGainNode = null;
    }
  }

  global.clamp = clamp;
  global.speechSupported = speechSupported;
  global.speakText = speakText;
  global.cancelSpeech = cancelSpeech;
  global.isSoundMuted = isSoundMuted;
  global.toggleGlobalSound = toggleGlobalSound;
  global.updateSoundVolume = updateSoundVolume;
  global.playClick = playClick;
  global.playPour = playPour;
  global.playBubble = playBubble;
  global.startStageSound = startStageSound;
  global.stopStageSound = stopStageSound;
})(window);
