/* Reusable Sample Visual Generator & Video Frame Wrapper */
(function (global) {
  let uidCounter = 1;

  function nextUid(prefix) {
    uidCounter += 1;
    return (prefix || "id") + "-" + uidCounter;
  }

  function hashSeed(str) {
    let h = 2166136261;
    const s = String(str || "seed");
    for (let i = 0; i < s.length; i++) {
      h ^= s.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return h >>> 0;
  }

  function createSeededRng(seedStr) {
    let state = hashSeed(seedStr) || 123456789;
    return function () {
      state = (Math.imul(1664525, state) + 1013904223) >>> 0;
      return state / 4294967296;
    };
  }

  function formatSeconds(sec) {
    const s = Math.max(0, Math.round(sec));
    const mins = Math.floor(s / 60);
    const rem = s % 60;
    return mins + ":" + (rem < 10 ? "0" + rem : rem);
  }

  const VARIETY_STYLES = {
    super_sinandomeng: {
      label: "SUPER SINANDOMENG",
      sackBase: "#f7e3e7",
      sackDark: "#d8aab4",
      sackHighlight: "#fff6f8",
      band: "#b84359",
      grainMain: "#fbf8ec",
      grainShade: "#dfd7be",
      grainSpec: "#ffffff",
      bgTint: "#3a2e31"
    },
    arroz_pandan: {
      label: "ARROZ PANDAN",
      sackBase: "#eef5e2",
      sackDark: "#c5d8a8",
      sackHighlight: "#f9fcf3",
      band: "#3b6b3e",
      grainMain: "#ffffff",
      grainShade: "#dfe4e6",
      grainSpec: "#ffffff",
      bgTint: "#2d352d"
    },
    buko_pandan: {
      label: "BUKO PANDAN",
      sackBase: "#f2f6df",
      sackDark: "#ccd89f",
      sackHighlight: "#fbfdf2",
      band: "#547a34",
      grainMain: "#f8f7ee",
      grainShade: "#dad7c3",
      grainSpec: "#ffffff",
      bgTint: "#303628"
    },
    alliah_jade: {
      label: "ALLIAH JADE",
      sackBase: "#f8f0cf",
      sackDark: "#dcc87d",
      sackHighlight: "#fffbe8",
      band: "#8f6f22",
      grainMain: "#ffffff",
      grainShade: "#e2e0d4",
      grainSpec: "#ffffff",
      bgTint: "#363225"
    },
    trishia_premium: {
      label: "TRISHIA PREMIUM",
      sackBase: "#efe2f2",
      sackDark: "#c8a9d1",
      sackHighlight: "#faf3fc",
      band: "#6d3b7d",
      grainMain: "#fbfaf5",
      grainShade: "#dfd9ce",
      grainSpec: "#ffffff",
      bgTint: "#2f2733"
    },
    jasmine_denorado: {
      label: "JASMINE DENORADO",
      sackBase: "#ecf2de",
      sackDark: "#c1cfa1",
      sackHighlight: "#f8fbf1",
      band: "#4f7a5a",
      grainMain: "#f9f6ea",
      grainShade: "#dbd4bc",
      grainSpec: "#ffffff",
      bgTint: "#2f342b"
    }
  };

  function getSiteLabel() {
    if (global.RICEMILL_DATA && global.RICEMILL_DATA.siteName) {
      return String(global.RICEMILL_DATA.siteName).toUpperCase();
    }
    return "[MILL NAME]";
  }

  function buildSackSVG(options) {
    const id = nextUid("sack");
    const vKey = options.variety || "super_sinandomeng";
    const style = VARIETY_STYLES[vKey] || VARIETY_STYLES.super_sinandomeng;
    const sizeKg = options.sizeKg === 50 ? 50 : 25;
    const scaleMap = { 25: 0.94, 50: 1.14 };
    const sc = scaleMap[sizeKg] || 0.94;
    const brandText = getSiteLabel();

    return (
      '<svg class="scene-svg" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<radialGradient id="' + id + '-bg" cx="50%" cy="42%" r="65%">' +
            '<stop offset="0%" stop-color="#f8f6f0"/>' +
            '<stop offset="100%" stop-color="#cfc9bc"/>' +
          '</radialGradient>' +
          '<linearGradient id="' + id + '-body" x1="0%" y1="0%" x2="100%" y2="100%">' +
            '<stop offset="0%" stop-color="' + style.sackHighlight + '"/>' +
            '<stop offset="55%" stop-color="' + style.sackBase + '"/>' +
            '<stop offset="100%" stop-color="' + style.sackDark + '"/>' +
          '</linearGradient>' +
          '<pattern id="' + id + '-weave" width="8" height="8" patternUnits="userSpaceOnUse">' +
            '<path d="M0 4 H8 M4 0 V8" stroke="rgba(0,0,0,0.06)" stroke-width="1"/>' +
          '</pattern>' +
        '</defs>' +
        '<rect width="400" height="300" fill="url(#' + id + '-bg)"/>' +
        '<rect y="235" width="400" height="65" fill="#b8b1a2" opacity="0.55"/>' +
        '<ellipse cx="200" cy="252" rx="' + Math.round(92 * sc) + '" ry="16" fill="rgba(0,0,0,0.24)"/>' +
        '<g transform="translate(200, 152) scale(' + sc + ') translate(-200, -152)">' +
          '<path d="M132 54 L148 76 L252 76 L268 54 Q235 64 200 62 Q165 64 132 54 Z" fill="' + style.sackDark + '" stroke="#3c3830" stroke-width="1.5"/>' +
          '<path d="M126 76 Q108 155 118 232 Q122 248 144 248 L256 248 Q278 248 282 232 Q292 155 274 76 Z" fill="url(#' + id + '-body)" stroke="#3c3830" stroke-width="1.8"/>' +
          '<path d="M126 76 Q108 155 118 232 Q122 248 144 248 L256 248 Q278 248 282 232 Q292 155 274 76 Z" fill="url(#' + id + '-weave)"/>' +
          '<path d="M142 92 Q128 160 138 232" stroke="rgba(255,255,255,0.45)" stroke-width="5" fill="none" stroke-linecap="round"/>' +
          '<path d="M258 92 Q270 160 260 232" stroke="rgba(0,0,0,0.14)" stroke-width="6" fill="none" stroke-linecap="round"/>' +
          '<line x1="138" y1="76" x2="262" y2="76" stroke="' + style.band + '" stroke-width="3.5" stroke-dasharray="6 4"/>' +
          '<rect x="142" y="104" width="116" height="106" rx="6" fill="#fcfbf7" stroke="' + style.band + '" stroke-width="2"/>' +
          '<rect x="142" y="104" width="116" height="22" rx="4" fill="' + style.band + '"/>' +
          '<text x="200" y="119" text-anchor="middle" font-size="10" font-weight="bold" fill="#ffffff" letter-spacing="1">' + brandText + '</text>' +
          '<text x="200" y="143" text-anchor="middle" font-size="11" font-weight="bold" fill="#222220">' + style.label + '</text>' +
          '<ellipse cx="186" cy="166" rx="9" ry="4" transform="rotate(-24 186 166)" fill="' + style.grainMain + '" stroke="#555" stroke-width="1"/>' +
          '<ellipse cx="202" cy="164" rx="9" ry="4" transform="rotate(14 202 164)" fill="' + style.grainMain + '" stroke="#555" stroke-width="1"/>' +
          '<ellipse cx="214" cy="168" rx="9" ry="4" transform="rotate(-12 214 168)" fill="' + style.grainMain + '" stroke="#555" stroke-width="1"/>' +
          '<rect x="168" y="182" width="64" height="19" rx="4" fill="#eae8e1"/>' +
          '<text x="200" y="195" text-anchor="middle" font-size="11" font-weight="bold" fill="#1e1e1c">' + sizeKg + ' kg</text>' +
        '</g>' +
      '</svg>'
    );
  }

  function buildGrainsSVG(options) {
    const id = nextUid("grains");
    const vKey = options.variety || "super_sinandomeng";
    const style = VARIETY_STYLES[vKey] || VARIETY_STYLES.super_sinandomeng;
    const rng = createSeededRng("grains-" + vKey);

    let kernels = "";
    for (let i = 0; i < 52; i++) {
      const cx = Math.round(28 + rng() * 344);
      const cy = Math.round(24 + rng() * 252);
      const angle = Math.round(rng() * 180 - 90);
      const rx = (18 + rng() * 5).toFixed(1);
      const ry = (6.2 + rng() * 2.2).toFixed(1);
      kernels +=
        '<g transform="translate(' + cx + ',' + cy + ') rotate(' + angle + ')">' +
          '<ellipse cx="2" cy="3" rx="' + rx + '" ry="' + ry + '" fill="rgba(0,0,0,0.32)"/>' +
          '<ellipse cx="0" cy="0" rx="' + rx + '" ry="' + ry + '" fill="url(#' + id + '-kgrad)" stroke="rgba(0,0,0,0.18)" stroke-width="0.8"/>' +
          '<ellipse cx="-4" cy="-1.8" rx="' + (Number(rx) * 0.55).toFixed(1) + '" ry="' + (Number(ry) * 0.36).toFixed(1) + '" fill="' + style.grainSpec + '" opacity="0.65"/>' +
        '</g>';
    }

    return (
      '<svg class="scene-svg" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
            '<stop offset="0%" stop-color="#4c463d"/>' +
            '<stop offset="100%" stop-color="' + style.bgTint + '"/>' +
          '</radialGradient>' +
          '<linearGradient id="' + id + '-kgrad" x1="0%" y1="0%" x2="100%" y2="100%">' +
            '<stop offset="0%" stop-color="' + style.grainMain + '"/>' +
            '<stop offset="100%" stop-color="' + style.grainShade + '"/>' +
          '</linearGradient>' +
          '<radialGradient id="' + id + '-vig" cx="50%" cy="50%" r="65%">' +
            '<stop offset="60%" stop-color="rgba(0,0,0,0)"/>' +
            '<stop offset="100%" stop-color="rgba(0,0,0,0.48)"/>' +
          '</radialGradient>' +
        '</defs>' +
        '<rect width="400" height="300" fill="url(#' + id + '-bg)"/>' +
        kernels +
        '<rect width="400" height="300" fill="url(#' + id + '-vig)"/>' +
      '</svg>'
    );
  }

  function buildHeroSVG() {
    const id = nextUid("hero");
    let stalks = "";
    for (let i = 0; i < 18; i++) {
      const x = 15 + i * 34;
      stalks +=
        '<g class="anim-sway" style="transform-origin:' + x + 'px 340px;">' +
          '<path d="M' + x + ' 340 Q' + (x - 8) + ' 275 ' + (x + 12) + ' 228" stroke="#d49b35" stroke-width="3" fill="none"/>' +
          '<ellipse cx="' + (x + 12) + '" cy="228" rx="4" ry="11" transform="rotate(18 ' + (x + 12) + ' 228)" fill="#ecc154"/>' +
          '<ellipse cx="' + (x + 5) + '" cy="242" rx="3.5" ry="9" transform="rotate(12 ' + (x + 5) + ' 242)" fill="#e2b144"/>' +
        '</g>';
    }

    return (
      '<svg class="scene-svg" viewBox="0 0 600 338" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<linearGradient id="' + id + '-sky" x1="0%" y1="0%" x2="0%" y2="100%">' +
            '<stop offset="0%" stop-color="#d89b56"/>' +
            '<stop offset="48%" stop-color="#f3c979"/>' +
            '<stop offset="100%" stop-color="#f9e5b4"/>' +
          '</linearGradient>' +
          '<radialGradient id="' + id + '-sun" cx="72%" cy="38%" r="35%">' +
            '<stop offset="0%" stop-color="#fffbe0"/>' +
            '<stop offset="40%" stop-color="#f9d375" stop-opacity="0.7"/>' +
            '<stop offset="100%" stop-color="#f9d375" stop-opacity="0"/>' +
          '</radialGradient>' +
          '<linearGradient id="' + id + '-paddy" x1="0%" y1="0%" x2="0%" y2="100%">' +
            '<stop offset="0%" stop-color="#7c9662"/>' +
            '<stop offset="50%" stop-color="#5a7a4c"/>' +
            '<stop offset="100%" stop-color="#3c5636"/>' +
          '</linearGradient>' +
        '</defs>' +
        '<rect width="600" height="338" fill="url(#' + id + '-sky)"/>' +
        '<circle cx="432" cy="128" r="115" fill="url(#' + id + '-sun)"/>' +
        '<circle cx="432" cy="128" r="34" fill="#fff7d1" opacity="0.92"/>' +
        '<path d="M0 190 Q120 135 260 175 T520 155 L600 170 L600 230 L0 230 Z" fill="#9a8c6c" opacity="0.65"/>' +
        '<path d="M0 205 Q170 165 340 195 T600 182 L600 240 L0 240 Z" fill="#6f7a58" opacity="0.85"/>' +
        '<g fill="#3a3d32">' +
          '<rect x="118" y="148" width="66" height="44"/>' +
          '<polygon points="112,148 151,122 190,148"/>' +
          '<rect x="190" y="136" width="24" height="56" rx="3"/>' +
          '<rect x="218" y="136" width="24" height="56" rx="3"/>' +
          '<rect x="132" y="102" width="9" height="46"/>' +
          '<circle cx="136" cy="92" r="7" fill="rgba(255,255,255,0.45)"/>' +
          '<circle cx="144" cy="80" r="10" fill="rgba(255,255,255,0.3)"/>' +
        '</g>' +
        '<rect y="192" width="600" height="146" fill="url(#' + id + '-paddy)"/>' +
        '<path d="M0 218 L600 208 M0 245 L600 232 M0 278 L600 264" stroke="#d8c37c" stroke-width="2" opacity="0.45"/>' +
        stalks +
      '</svg>'
    );
  }

  function buildStageSVG(options) {
    const id = nextUid("stage");
    const idx = global.clamp(Number(options.stageIndex || 0), 0, 7);
    const brandText = getSiteLabel();

    if (idx === 0) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<linearGradient id="' + id + '-sky" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#8ab8d0"/><stop offset="100%" stop-color="#dfeee2"/>' +
            '</linearGradient>' +
            '<linearGradient id="' + id + '-fld" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#7fa368"/><stop offset="100%" stop-color="#486b43"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-sky)"/>' +
          '<circle cx="380" cy="64" r="32" fill="#fff6c7"/>' +
          '<path d="M0 155 Q130 115 260 148 T480 135 L480 180 L0 180 Z" fill="#8fa882"/>' +
          '<rect y="160" width="480" height="110" fill="url(#' + id + '-fld)"/>' +
          '<path d="M0 190 L480 182 M0 222 L480 214" stroke="#c5dfa8" stroke-width="2" opacity="0.5"/>' +
          '<g class="anim-sway" style="transform-origin:100px 260px;"><path d="M100 260 Q92 185 114 128" stroke="#d8ab3e" stroke-width="4" fill="none"/><ellipse cx="114" cy="128" rx="6" ry="15" fill="#ecd06f"/></g>' +
          '<g class="anim-sway" style="transform-origin:185px 260px;"><path d="M185 260 Q178 180 198 118" stroke="#d8ab3e" stroke-width="4" fill="none"/><ellipse cx="198" cy="118" rx="6" ry="15" fill="#ecd06f"/></g>' +
          '<g class="anim-sway" style="transform-origin:275px 260px;"><path d="M275 260 Q268 182 290 122" stroke="#d8ab3e" stroke-width="4" fill="none"/><ellipse cx="290" cy="122" rx="6" ry="15" fill="#ecd06f"/></g>' +
          '<g class="anim-sway" style="transform-origin:365px 260px;"><path d="M365 260 Q358 185 378 126" stroke="#d8ab3e" stroke-width="4" fill="none"/><ellipse cx="378" cy="126" rx="6" ry="15" fill="#ecd06f"/></g>' +
        '</svg>'
      );
    }
    if (idx === 1) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<linearGradient id="' + id + '-bg" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#edd9a3"/><stop offset="100%" stop-color="#b59457"/>' +
            '</linearGradient>' +
            '<linearGradient id="' + id + '-bsk" x1="0" y1="0" x2="1" y2="1">' +
              '<stop offset="0%" stop-color="#c99b59"/><stop offset="100%" stop-color="#855d28"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-bg)"/>' +
          '<ellipse cx="240" cy="242" rx="135" ry="18" fill="rgba(0,0,0,0.22)"/>' +
          '<ellipse class="anim-fall-1" cx="205" cy="60" rx="6" ry="11" fill="#e5b94c" stroke="#6b4e16"/>' +
          '<ellipse class="anim-fall-2" cx="240" cy="48" rx="6" ry="11" fill="#f0c965" stroke="#6b4e16"/>' +
          '<ellipse class="anim-fall-3" cx="275" cy="62" rx="6" ry="11" fill="#e5b94c" stroke="#6b4e16"/>' +
          '<path d="M135 145 Q240 98 345 145 Z" fill="#e8be56" stroke="#7d5c1d" stroke-width="2"/>' +
          '<path d="M125 142 L355 142 L322 236 Q240 248 158 236 Z" fill="url(#' + id + '-bsk)" stroke="#4d3312" stroke-width="2.5"/>' +
          '<line x1="142" y1="175" x2="338" y2="175" stroke="#5c3d16" stroke-width="2.5" stroke-dasharray="10 6"/>' +
          '<line x1="150" y1="205" x2="330" y2="205" stroke="#5c3d16" stroke-width="2.5" stroke-dasharray="10 6"/>' +
        '</svg>'
      );
    }
    if (idx === 2) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<linearGradient id="' + id + '-sun" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#f7d586"/><stop offset="100%" stop-color="#d8b474"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-sun)"/>' +
          '<circle cx="92" cy="56" r="34" fill="#fff8c9"/>' +
          '<polygon points="45,155 315,155 355,245 15,245" fill="#c79e5b" stroke="#6e5023" stroke-width="2"/>' +
          '<ellipse cx="185" cy="198" rx="115" ry="32" fill="#e6be53"/>' +
          '<path d="M95 195 Q185 180 275 195 M105 210 Q185 196 265 210" stroke="#b88e28" stroke-width="3" fill="none"/>' +
          '<rect x="358" y="34" width="64" height="104" rx="6" fill="#ffffff" stroke="#262626" stroke-width="2.5"/>' +
          '<rect class="anim-moisture" x="364" y="42" width="52" height="76" fill="#4f7a5a"/>' +
          '<text x="390" y="156" text-anchor="middle" font-size="11" font-weight="bold" fill="#222">24% to 14%</text>' +
        '</svg>'
      );
    }
    if (idx === 3) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<linearGradient id="' + id + '-m" x1="0" y1="0" x2="1" y2="1">' +
              '<stop offset="0%" stop-color="#e4e6e4"/><stop offset="100%" stop-color="#b2b6b2"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-m)"/>' +
          '<polygon points="150,25 270,25 245,88 175,88" fill="#6f7570" stroke="#262626" stroke-width="2"/>' +
          '<line x1="95" y1="125" x2="365" y2="142" stroke="#262626" stroke-width="5" stroke-dasharray="12 6"/>' +
          '<rect x="115" y="175" width="190" height="70" rx="6" fill="#8b948c" stroke="#262626" stroke-width="2"/>' +
          '<circle class="anim-debris-1" cx="235" cy="112" r="5" fill="#5c4938"/>' +
          '<circle class="anim-debris-2" cx="285" cy="116" r="4.5" fill="#5c4938"/>' +
          '<ellipse class="anim-fall-1" cx="185" cy="145" rx="5" ry="9" fill="#d9b24c"/>' +
          '<ellipse class="anim-fall-2" cx="225" cy="148" rx="5" ry="9" fill="#d9b24c"/>' +
        '</svg>'
      );
    }
    if (idx === 4) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<linearGradient id="' + id + '-h" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#dcd9d0"/><stop offset="100%" stop-color="#aaa599"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-h)"/>' +
          '<rect x="90" y="32" width="300" height="206" rx="12" fill="#f0efe9" stroke="#2f2e2b" stroke-width="3"/>' +
          '<circle cx="155" cy="135" r="38" fill="#4a4845" stroke="#1e1e1c" stroke-width="3"/>' +
          '<circle cx="325" cy="135" r="38" fill="#4a4845" stroke="#1e1e1c" stroke-width="3"/>' +
          '<ellipse cx="240" cy="135" rx="18" ry="34" fill="#9e7846" stroke="#262626" stroke-width="2"/>' +
          '<path class="anim-husk-l" d="M236 94 Q198 135 236 176" fill="#d9be7a" stroke="#5c491e" stroke-width="2"/>' +
          '<path class="anim-husk-r" d="M244 94 Q282 135 244 176" fill="#d9be7a" stroke="#5c491e" stroke-width="2"/>' +
        '</svg>'
      );
    }
    if (idx === 5) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<radialGradient id="' + id + '-p" cx="50%" cy="50%" r="60%">' +
              '<stop offset="0%" stop-color="#ffffff"/><stop offset="100%" stop-color="#cfd8d1"/>' +
            '</radialGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-p)"/>' +
          '<rect x="85" y="42" width="310" height="186" rx="14" fill="#dfe5e0" stroke="#2b332d" stroke-width="2.5"/>' +
          '<circle cx="165" cy="135" r="34" fill="#b8c2ba" stroke="#2b332d" stroke-width="2.5"/>' +
          '<circle cx="315" cy="135" r="34" fill="#b8c2ba" stroke="#2b332d" stroke-width="2.5"/>' +
          '<ellipse class="anim-polish" cx="240" cy="135" rx="24" ry="42" fill="#9c7444" stroke="#262626" stroke-width="2.5"/>' +
          '<ellipse cx="233" cy="122" rx="7" ry="16" fill="rgba(255,255,255,0.55)"/>' +
        '</svg>'
      );
    }
    if (idx === 6) {
      return (
        '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<linearGradient id="' + id + '-pk" x1="0" y1="0" x2="0" y2="1">' +
              '<stop offset="0%" stop-color="#ebedea"/><stop offset="100%" stop-color="#c5cac3"/>' +
            '</linearGradient>' +
          '</defs>' +
          '<rect width="480" height="270" fill="url(#' + id + '-pk)"/>' +
          '<polygon points="195,18 285,18 262,62 218,62" fill="#7c857e" stroke="#262626" stroke-width="2"/>' +
          '<rect x="60" y="205" width="360" height="22" rx="8" fill="#464a47"/>' +
          '<circle cx="95" cy="216" r="7" fill="#bfc4c0"/><circle cx="240" cy="216" r="7" fill="#bfc4c0"/><circle cx="385" cy="216" r="7" fill="#bfc4c0"/>' +
          '<rect x="188" y="68" width="104" height="134" rx="10" fill="#f7f4e9" stroke="#262626" stroke-width="2.5"/>' +
          '<rect class="anim-sack-fill" x="192" y="74" width="96" height="58" fill="#4f7a5a"/>' +
          '<rect x="204" y="142" width="72" height="38" rx="4" fill="#ffffff" stroke="#4f7a5a" stroke-width="1.5"/>' +
          '<text x="240" y="164" text-anchor="middle" font-size="10" font-weight="bold" fill="#222">' + brandText + '</text>' +
        '</svg>'
      );
    }
    return (
      '<svg class="scene-svg" viewBox="0 0 480 270" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<radialGradient id="' + id + '-cb" cx="50%" cy="45%" r="65%">' +
            '<stop offset="0%" stop-color="#f5efe2"/><stop offset="100%" stop-color="#c9bda6"/>' +
          '</radialGradient>' +
        '</defs>' +
        '<rect width="480" height="270" fill="url(#' + id + '-cb)"/>' +
        '<rect y="200" width="480" height="70" fill="#9c7e54"/>' +
        '<ellipse cx="240" cy="222" rx="125" ry="18" fill="rgba(0,0,0,0.25)"/>' +
        '<path class="anim-steam-1" d="M195 75 Q188 48 198 26" stroke="#4f7a5a" stroke-width="3.5" fill="none" stroke-linecap="round"/>' +
        '<path class="anim-steam-2" d="M240 68 Q233 42 243 18" stroke="#4f7a5a" stroke-width="3.5" fill="none" stroke-linecap="round"/>' +
        '<path class="anim-steam-3" d="M285 75 Q278 48 288 26" stroke="#4f7a5a" stroke-width="3.5" fill="none" stroke-linecap="round"/>' +
        '<path d="M138 140 Q240 72 342 140 Z" fill="#ffffff" stroke="#d5d2c8" stroke-width="2"/>' +
        '<path d="M126 138 L354 138 L322 214 Q240 228 158 214 Z" fill="#3d5a46" stroke="#1e2d23" stroke-width="2.5"/>' +
        '<line x1="145" y1="154" x2="335" y2="154" stroke="#dfeae2" stroke-width="2"/>' +
      '</svg>'
    );
  }

  function buildDishSVG(options) {
    const id = nextUid("dish");
    const dishId = options.dishId || "sinangag";

    if (dishId === "sinangag") {
      return (
        '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
              '<stop offset="0%" stop-color="#8c6d49"/><stop offset="100%" stop-color="#4a3723"/>' +
            '</radialGradient>' +
            '<radialGradient id="' + id + '-rice" cx="45%" cy="45%" r="55%">' +
              '<stop offset="0%" stop-color="#fdfaf0"/><stop offset="100%" stop-color="#e5d8b5"/>' +
            '</radialGradient>' +
          '</defs>' +
          '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
          '<line x1="305" y1="195" x2="388" y2="242" stroke="#222" stroke-width="18" stroke-linecap="round"/>' +
          '<circle cx="200" cy="130" r="108" fill="#2b2b29" stroke="#141413" stroke-width="4"/>' +
          '<circle cx="200" cy="130" r="92" fill="url(#' + id + '-rice)"/>' +
          '<ellipse cx="236" cy="116" rx="36" ry="30" fill="#ffffff" stroke="#e2c986" stroke-width="2"/>' +
          '<circle cx="238" cy="116" r="14" fill="#f09c2b"/>' +
          '<circle cx="155" cy="105" r="4" fill="#b87624"/><circle cx="175" cy="148" r="4.5" fill="#b87624"/>' +
          '<circle cx="195" cy="92" r="4" fill="#b87624"/><circle cx="162" cy="168" r="4" fill="#b87624"/>' +
          '<circle cx="168" cy="126" r="3.5" fill="#4f7a5a"/><circle cx="212" cy="164" r="3.5" fill="#4f7a5a"/>' +
        '</svg>'
      );
    }
    if (dishId === "arroz_caldo") {
      return (
        '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
              '<stop offset="0%" stop-color="#9e8462"/><stop offset="100%" stop-color="#594631"/>' +
            '</radialGradient>' +
            '<radialGradient id="' + id + '-broth" cx="48%" cy="48%" r="55%">' +
              '<stop offset="0%" stop-color="#f8df8d"/><stop offset="100%" stop-color="#dfb44b"/>' +
            '</radialGradient>' +
          '</defs>' +
          '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
          '<circle cx="200" cy="130" r="106" fill="#f2efe9" stroke="#c7c2b8" stroke-width="4"/>' +
          '<circle cx="200" cy="130" r="90" fill="url(#' + id + '-broth)"/>' +
          '<ellipse cx="235" cy="112" rx="24" ry="19" fill="#ffffff"/><circle cx="235" cy="112" r="10" fill="#eb8c1f"/>' +
          '<path d="M148 118 L182 106 M152 142 L192 138 M168 164 L208 156" stroke="#f7f2e4" stroke-width="5" stroke-linecap="round"/>' +
          '<path d="M175 92 L198 98 M212 152 L236 162" stroke="#d4721c" stroke-width="2.5"/>' +
          '<circle cx="188" cy="124" r="4" fill="#3f7048"/><circle cx="208" cy="134" r="4" fill="#3f7048"/>' +
        '</svg>'
      );
    }
    if (dishId === "veggie_bowl") {
      return (
        '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
              '<stop offset="0%" stop-color="#d8d2c5"/><stop offset="100%" stop-color="#8c8475"/>' +
            '</radialGradient>' +
          '</defs>' +
          '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
          '<circle cx="200" cy="130" r="105" fill="#3b423c" stroke="#222622" stroke-width="4"/>' +
          '<circle cx="200" cy="130" r="88" fill="#f7f3e6"/>' +
          '<circle cx="156" cy="98" r="18" fill="#3f7848"/><circle cx="176" cy="84" r="16" fill="#4f8c58"/>' +
          '<circle cx="244" cy="102" r="13" fill="#e0742b"/><circle cx="258" cy="126" r="13" fill="#e0742b"/>' +
          '<ellipse cx="185" cy="168" rx="22" ry="12" fill="#63452c"/><ellipse cx="225" cy="162" rx="20" ry="11" fill="#63452c"/>' +
          '<circle cx="202" cy="126" r="2.5" fill="#b89d6b"/><circle cx="212" cy="132" r="2.5" fill="#b89d6b"/>' +
        '</svg>'
      );
    }
    if (dishId === "garlic_pilaf" || dishId === "red_pilaf") {
      return (
        '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
              '<stop offset="0%" stop-color="#785a46"/><stop offset="100%" stop-color="#3d2c21"/>' +
            '</radialGradient>' +
          '</defs>' +
          '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
          '<ellipse cx="200" cy="130" rx="145" ry="96" fill="#f7f4ed" stroke="#ccc6b8" stroke-width="4"/>' +
          '<ellipse cx="200" cy="130" rx="122" ry="76" fill="#ecdca6"/>' +
          '<ellipse cx="165" cy="112" rx="10" ry="6" fill="#c98e49"/><ellipse cx="228" cy="105" rx="10" ry="6" fill="#c98e49"/>' +
          '<ellipse cx="215" cy="148" rx="10" ry="6" fill="#c98e49"/><ellipse cx="152" cy="142" rx="10" ry="6" fill="#c98e49"/>' +
          '<polygon points="195,118 208,108 214,126 198,132" fill="#4f7a5a"/>' +
        '</svg>'
      );
    }
    if (dishId === "champorado" || dishId === "black_pudding") {
      return (
        '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
          '<defs>' +
            '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
              '<stop offset="0%" stop-color="#8c7561"/><stop offset="100%" stop-color="#423429"/>' +
            '</radialGradient>' +
          '</defs>' +
          '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
          '<circle cx="200" cy="130" r="104" fill="#e8e4dc" stroke="#b8b2a6" stroke-width="4"/>' +
          '<circle cx="200" cy="130" r="88" fill="#4a281c"/>' +
          '<path d="M162 128 Q185 92 222 112 Q248 128 218 158 Q188 175 172 145 Q182 125 205 132" fill="none" stroke="#fcfaf5" stroke-width="8" stroke-linecap="round"/>' +
          '<rect x="192" y="116" width="18" height="18" rx="4" fill="#d9a04c"/>' +
        '</svg>'
      );
    }
    return (
      '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
            '<stop offset="0%" stop-color="#c9a46b"/><stop offset="100%" stop-color="#7d5c2e"/>' +
          '</radialGradient>' +
          '<radialGradient id="' + id + '-biko" cx="50%" cy="45%" r="55%">' +
            '<stop offset="0%" stop-color="#b87430"/><stop offset="100%" stop-color="#7a4616"/>' +
          '</radialGradient>' +
        '</defs>' +
        '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
        '<circle cx="200" cy="130" r="110" fill="#3a6b3e" stroke="#254728" stroke-width="4"/>' +
        '<circle cx="200" cy="130" r="90" fill="url(#' + id + '-biko)"/>' +
        '<path d="M135 105 L265 155 M135 155 L265 105 M165 75 L235 185 M235 75 L165 185" stroke="rgba(255,235,200,0.28)" stroke-width="2"/>' +
        '<circle cx="182" cy="118" r="6" fill="#522b0a"/><circle cx="214" cy="112" r="6.5" fill="#522b0a"/>' +
        '<circle cx="198" cy="136" r="7" fill="#522b0a"/><circle cx="224" cy="144" r="5.5" fill="#522b0a"/>' +
        '<circle cx="172" cy="146" r="6" fill="#522b0a"/>' +
      '</svg>'
    );
  }

  function buildCookedSVG(options) {
    const id = nextUid("cooked");
    const tex = options.texture || "Fluffy";
    const rng = createSeededRng("cooked-" + tex);

    const rxBase = tex === "Fluffy" ? 12 : (tex === "Soft" ? 14 : 15);
    const ryBase = tex === "Fluffy" ? 4.5 : (tex === "Soft" ? 6.2 : 7.0);
    const sheenOpacity = tex === "Sticky" ? "0.85" : (tex === "Soft" ? "0.55" : "0.3");

    let grains = "";
    for (let i = 0; i < 36; i++) {
      const cx = Math.round(125 + rng() * 150);
      const cy = Math.round(95 + rng() * 68);
      const rot = Math.round(rng() * 140 - 70);
      grains +=
        '<g transform="translate(' + cx + ',' + cy + ') rotate(' + rot + ')">' +
          '<ellipse cx="0" cy="0" rx="' + rxBase + '" ry="' + ryBase + '" fill="#ffffff" stroke="#dcd9ce" stroke-width="1"/>' +
          '<ellipse cx="-3" cy="-1.5" rx="' + (rxBase * 0.5).toFixed(1) + '" ry="' + (ryBase * 0.4).toFixed(1) + '" fill="#eef5ef" opacity="' + sheenOpacity + '"/>' +
        '</g>';
    }

    return (
      '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<radialGradient id="' + id + '-bg" cx="50%" cy="50%" r="70%">' +
            '<stop offset="0%" stop-color="#e8e2d5"/><stop offset="100%" stop-color="#a89f8e"/>' +
          '</radialGradient>' +
        '</defs>' +
        '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
        '<ellipse cx="200" cy="222" rx="115" ry="18" fill="rgba(0,0,0,0.22)"/>' +
        '<path class="anim-steam-1" d="M165 65 Q160 40 168 20" stroke="#4f7a5a" stroke-width="3" fill="none" stroke-linecap="round"/>' +
        '<path class="anim-steam-2" d="M200 58 Q195 32 203 14" stroke="#4f7a5a" stroke-width="3" fill="none" stroke-linecap="round"/>' +
        '<path class="anim-steam-3" d="M235 65 Q230 40 238 20" stroke="#4f7a5a" stroke-width="3" fill="none" stroke-linecap="round"/>' +
        '<ellipse cx="200" cy="132" rx="96" ry="52" fill="#fcfbf7" stroke="#d5d0c3" stroke-width="2"/>' +
        grains +
        '<path d="M98 136 L302 136 L274 214 Q200 228 126 214 Z" fill="#4f7a5a" stroke="#2c4733" stroke-width="2.5"/>' +
      '</svg>'
    );
  }

  function buildMillerSVG() {
    const id = nextUid("miller");
    return (
      '<svg class="scene-svg" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<linearGradient id="' + id + '-bg" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="#d8c398"/><stop offset="100%" stop-color="#5e523e"/>' +
          '</linearGradient>' +
          '<linearGradient id="' + id + '-beam" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="rgba(255,248,215,0.45)"/><stop offset="100%" stop-color="rgba(255,248,215,0)"/>' +
          '</linearGradient>' +
        '</defs>' +
        '<rect width="400" height="260" fill="url(#' + id + '-bg)"/>' +
        '<rect x="42" y="30" width="58" height="190" fill="#4b453b" opacity="0.55"/>' +
        '<rect x="305" y="45" width="64" height="175" fill="#4b453b" opacity="0.55"/>' +
        '<polygon points="0,0 180,0 320,260 90,260" fill="url(#' + id + '-beam)"/>' +
        '<path d="M128 260 Q134 176 200 176 Q266 176 272 260 Z" fill="#3b5d44" stroke="#1f3324" stroke-width="2"/>' +
        '<rect x="172" y="192" width="56" height="68" fill="#d8cfc0"/>' +
        '<circle cx="200" cy="126" r="32" fill="#8c6d53" stroke="#3a2c20" stroke-width="2"/>' +
        '<path d="M164 114 Q200 84 236 114 L248 118 L158 118 Z" fill="#2c352e"/>' +
      '</svg>'
    );
  }

  function buildFarmSVG() {
    const id = nextUid("farm");
    return (
      '<svg class="scene-svg" viewBox="0 0 400 250" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<linearGradient id="' + id + '-sky" x1="0" y1="0" x2="0" y2="1">' +
            '<stop offset="0%" stop-color="#9cc5d9"/><stop offset="100%" stop-color="#f2e6c2"/>' +
          '</linearGradient>' +
        '</defs>' +
        '<rect width="400" height="250" fill="url(#' + id + '-sky)"/>' +
        '<circle cx="320" cy="58" r="26" fill="#fff5ba"/>' +
        '<path d="M0 145 Q110 105 230 138 T400 128 L400 175 L0 175 Z" fill="#88a376"/>' +
        '<rect x="85" y="118" width="58" height="36" fill="#d9ccb4" stroke="#4a4235" stroke-width="1.5"/>' +
        '<polygon points="78,118 114,94 150,118" fill="#8c4a32"/>' +
        '<rect y="154" width="400" height="96" fill="#5e8750"/>' +
        '<path d="M0 178 L400 168 M0 206 L400 194 M0 234 L400 222" stroke="#b8d494" stroke-width="2.5"/>' +
      '</svg>'
    );
  }

  function buildMillSVG() {
    const id = nextUid("mill");
    return (
      '<svg class="scene-svg" viewBox="0 0 400 250" preserveAspectRatio="xMidYMid slice">' +
        '<defs>' +
          '<linearGradient id="' + id + '-bg" x1="0" y1="0" x2="0" y2="1">' +
            '<stop offset="0%" stop-color="#d5dad6"/><stop offset="100%" stop-color="#969e98"/>' +
          '</linearGradient>' +
        '</defs>' +
        '<rect width="400" height="250" fill="url(#' + id + '-bg)"/>' +
        '<line x1="0" y1="32" x2="400" y2="32" stroke="#555b56" stroke-width="4"/>' +
        '<rect x="48" y="48" width="68" height="148" rx="6" fill="#b8c0ba" stroke="#333834" stroke-width="2"/>' +
        '<rect x="152" y="64" width="88" height="132" rx="6" fill="#cbd2cd" stroke="#333834" stroke-width="2"/>' +
        '<rect x="276" y="52" width="72" height="144" rx="6" fill="#b8c0ba" stroke="#333834" stroke-width="2"/>' +
        '<path d="M116 82 L152 82 M240 96 L276 96" stroke="#4f7a5a" stroke-width="8"/>' +
        '<rect x="25" y="196" width="350" height="18" rx="6" fill="#3a3f3b"/>' +
      '</svg>'
    );
  }

  function parseMediaSource(rawSrc) {
    const str = String(rawSrc || "");
    const match = str.match(/^(.*?)#t=([0-9.]+)(?:,([0-9.]+))?$/i);
    if (!match) {
      return { baseSrc: str, clipStart: 0, clipEnd: null };
    }
    const start = parseFloat(match[2]);
    const end = match[3] !== undefined ? parseFloat(match[3]) : null;
    return {
      baseSrc: match[1],
      clipStart: isNaN(start) ? 0 : Math.max(0, start),
      clipEnd: (end !== null && !isNaN(end) && end > start) ? end : null
    };
  }

  function isReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  function makeVisual(type, options) {
    const opts = options || {};
    const ratio = opts.ratio || "16x9";
    const slot = document.createElement("div");
    slot.className = "visual-slot visual-ratio-" + ratio;

    if (opts.mediaNote) {
      slot.setAttribute("data-media", opts.mediaNote);
    }

    if (type === "sack") {
      slot.dataset.sackSize = String(opts.sizeKg === 50 ? 50 : 25);
    }

    let svgMarkup = "";
    if (type === "sack") svgMarkup = buildSackSVG(opts);
    else if (type === "grains") svgMarkup = buildGrainsSVG(opts);
    else if (type === "hero") svgMarkup = buildHeroSVG(opts);
    else if (type === "stage") svgMarkup = buildStageSVG(opts);
    else if (type === "dish") svgMarkup = buildDishSVG(opts);
    else if (type === "cooked") svgMarkup = buildCookedSVG(opts);
    else if (type === "miller") svgMarkup = buildMillerSVG(opts);
    else if (type === "farm") svgMarkup = buildFarmSVG(opts);
    else if (type === "mill") svgMarkup = buildMillSVG(opts);
    else svgMarkup = buildGrainsSVG(opts);

    slot.innerHTML = svgMarkup;

    const mediaMap = (global.RICEMILL_DATA && global.RICEMILL_DATA.mediaFiles) || {};
    const resolvedSrc = opts.src || (opts.mediaKey && mediaMap[opts.mediaKey] ? mediaMap[opts.mediaKey] : "");
    const CUTOUT_PATTERNS = /225826101|225835979|225851842|225859057|225911455|225934899|225941861|225948888/;

    if (resolvedSrc) {
      const parsed = parseMediaSource(resolvedSrc);
      const isVideo = /\.(mp4|webm|ogg)(\?.*)?$/i.test(parsed.baseSrc);
      const isCutout = CUTOUT_PATTERNS.test(parsed.baseSrc);

      if (isVideo) {
        const vid = document.createElement("video");
        vid.className = "real-media-el";
        vid.preload = "metadata";
        vid.muted = true;
        vid.defaultMuted = true;
        vid.loop = parsed.clipEnd === null;
        vid.playsInline = true;
        vid.setAttribute("playsinline", "");
        vid.setAttribute("muted", "");
        vid._baseSrc = parsed.baseSrc;
        vid._clipStart = parsed.clipStart;
        vid._clipEnd = parsed.clipEnd;
        vid._userPaused = false;
        vid._srcLoaded = false;

        const reduced = isReducedMotion();
        vid.autoplay = false;

        function attachAndMaybePlay() {
          if (!vid._srcLoaded) {
            vid._srcLoaded = true;
            vid.src = vid._baseSrc;
            try { vid.load(); } catch (e) {}
          }
          if (!reduced && !vid._userPaused) {
            const p = vid.play();
            if (p && typeof p.catch === "function") p.catch(function () {});
          }
        }

        vid.addEventListener("loadedmetadata", function () {
          const startAt = vid._clipStart || 0;
          if (startAt > 0 && isFinite(vid.duration) && startAt < vid.duration) {
            try { vid.currentTime = startAt; } catch (e) {}
          }
          if (reduced || vid._userPaused) {
            vid.pause();
          } else {
            const p = vid.play();
            if (p && typeof p.catch === "function") p.catch(function () {});
          }
        });

        vid.addEventListener("timeupdate", function () {
          if (vid._clipEnd !== null && vid.currentTime >= vid._clipEnd - 0.08) {
            try { vid.currentTime = vid._clipStart || 0; } catch (e) {}
            if (!vid.paused) {
              const p = vid.play();
              if (p && typeof p.catch === "function") p.catch(function () {});
            }
          }
        });

        vid.onloadeddata = function () {
          const fallbackSvg = slot.querySelector("svg.scene-svg");
          if (fallbackSvg) fallbackSvg.remove();
        };
        vid.onerror = function () {
          if (vid.parentNode) vid.parentNode.removeChild(vid);
        };
        slot.appendChild(vid);

        function scheduleVideoLoad() {
          if ("IntersectionObserver" in window) {
            const io = new IntersectionObserver(function (entries) {
              for (let i = 0; i < entries.length; i++) {
                const entry = entries[i];
                if (entry.isIntersecting) {
                  attachAndMaybePlay();
                } else if (vid._srcLoaded && !vid.paused) {
                  vid.pause();
                }
              }
            }, { rootMargin: opts.eager ? "120px 0px" : "240px 0px", threshold: 0.05 });
            io.observe(slot);
          } else {
            attachAndMaybePlay();
          }
        }

        if (document.readyState === "complete") {
          setTimeout(scheduleVideoLoad, 50);
        } else {
          window.addEventListener("load", function () {
            setTimeout(scheduleVideoLoad, 50);
          }, { once: true });
        }
      } else {
        const img = document.createElement("img");
        img.className = "real-media-el" + (isCutout ? " real-media-contain" : "");
        if (opts.fetchPriority === "high") {
          img.loading = "eager";
          img.fetchPriority = "high";
        } else {
          img.loading = opts.eager ? "eager" : "lazy";
        }
        img.decoding = "async";
        img.src = parsed.baseSrc;
        img.alt = opts.label || (opts.variety ? (opts.variety.replace(/_/g, " ") + " " + type) : type);
        img.onload = function () {
          const fallbackSvg = slot.querySelector("svg.scene-svg");
          if (fallbackSvg) fallbackSvg.remove();
        };
        img.onerror = function () {
          if (img.parentNode) img.parentNode.removeChild(img);
        };
        slot.appendChild(img);
      }
    }

    if (type === "sack" && opts.showWeightBadge) {
      const weightBadge = document.createElement("span");
      weightBadge.className = "sack-weight-badge";
      weightBadge.textContent = (opts.sizeKg === 50 ? 50 : 25) + " kg";
      slot.appendChild(weightBadge);
    }

    return slot;
  }

  function makeVideoFrame(type, options) {
    const opts = options || {};
    const wrap = document.createElement("div");
    wrap.className = "video-frame-wrap playing";
    if (opts.mediaNote) {
      wrap.setAttribute("data-media", opts.mediaNote);
    }

    const innerOpts = Object.assign({}, opts, { mediaNote: "" });
    const visualEl = makeVisual(type, innerOpts);
    wrap.appendChild(visualEl);

    const realVid = visualEl.querySelector("video.real-media-el");

    const shimmer = document.createElement("div");
    shimmer.className = "video-shimmer-layer";
    wrap.appendChild(shimmer);

    const badge = document.createElement("div");
    badge.className = "video-duration-badge";
    wrap.appendChild(badge);

    const bar = document.createElement("div");
    bar.className = "video-control-bar";
    bar.innerHTML =
      '<button type="button" class="vframe-icon-btn vframe-play" aria-label="Pause preview clip">' +
        '<svg width="10" height="10" viewBox="0 0 10 10"><polygon points="2,1 9,5 2,9" fill="currentColor"/></svg>' +
      '</button>' +
      '<div class="vframe-progress-track" role="slider" tabindex="0" aria-label="Video preview progress" aria-valuemin="0" aria-valuemax="30" aria-valuenow="0" aria-valuetext="0:00 of 0:30">' +
        '<div class="vframe-progress-rail"><div class="vframe-progress-fill"></div></div>' +
      '</div>' +
      '<span class="vframe-time">0:00 / 0:30</span>' +
      (realVid
        ? '<button type="button" class="vframe-icon-btn vframe-mute" aria-label="Unmute video audio"></button>'
        : '<span class="vframe-vol" aria-hidden="true" style="display:inline-flex;align-items:center;">' +
            '<svg width="13" height="13" viewBox="0 0 16 16"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M12 5 Q14 8 12 11" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>' +
          '</span>');
    wrap.appendChild(bar);

    const playBtn = bar.querySelector(".vframe-play");
    const track = bar.querySelector(".vframe-progress-track");
    const fill = bar.querySelector(".vframe-progress-fill");
    const timeEl = bar.querySelector(".vframe-time");
    const muteBtn = bar.querySelector(".vframe-mute");

    if (realVid) {
      wrap.classList.add("has-real-video");
      wrap._baseSrc = realVid._baseSrc || "";

      function getSegmentBounds() {
        const start = realVid._clipStart || 0;
        const vidDur = (isFinite(realVid.duration) && realVid.duration > 0) ? realVid.duration : (opts.durationSec || 10);
        const end = (realVid._clipEnd !== null && realVid._clipEnd > start)
          ? Math.min(realVid._clipEnd, vidDur)
          : vidDur;
        return { start: start, end: Math.max(start + 1, end), span: Math.max(1, end - start) };
      }

      function syncRealVideoUI() {
        const b = getSegmentBounds();
        const cur = global.clamp((realVid.currentTime || b.start) - b.start, 0, b.span);
        const pct = global.clamp((cur / b.span) * 100, 0, 100);
        const playing = !realVid.paused && !realVid.ended;

        badge.textContent = formatSeconds(b.span);
        fill.style.width = pct.toFixed(1) + "%";
        timeEl.textContent = formatSeconds(cur) + " / " + formatSeconds(b.span);
        track.setAttribute("aria-valuemax", String(Math.round(b.span)));
        track.setAttribute("aria-valuenow", String(Math.round(cur)));
        track.setAttribute("aria-valuetext", formatSeconds(cur) + " of " + formatSeconds(b.span));
        playBtn.setAttribute("aria-label", playing ? "Pause video" : "Play video");
        playBtn.innerHTML = playing
          ? '<svg width="10" height="10" viewBox="0 0 10 10"><rect x="2" y="1" width="2.2" height="8" fill="currentColor"/><rect x="5.8" y="1" width="2.2" height="8" fill="currentColor"/></svg>'
          : '<svg width="10" height="10" viewBox="0 0 10 10"><polygon points="2,1 9,5 2,9" fill="currentColor"/></svg>';
        wrap.classList.toggle("playing", playing);

        if (muteBtn) {
          muteBtn.setAttribute("aria-label", realVid.muted ? "Unmute video audio" : "Mute video audio");
          muteBtn.innerHTML = realVid.muted
            ? '<svg width="13" height="13" viewBox="0 0 16 16"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5.5 L15 10.5 M15 5.5 L11.5 10.5" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>'
            : '<svg width="13" height="13" viewBox="0 0 16 16"><path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M12 5 Q14 8 12 11" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>';
        }
      }

      playBtn.onclick = function (e) {
        e.stopPropagation();
        global.playClick();
        if (!realVid._srcLoaded && realVid._baseSrc) {
          realVid._srcLoaded = true;
          realVid.src = realVid._baseSrc;
          try { realVid.load(); } catch (err) {}
        }
        if (realVid.paused) {
          realVid._userPaused = false;
          const b = getSegmentBounds();
          if (realVid.currentTime < b.start || realVid.currentTime >= b.end - 0.1) {
            try { realVid.currentTime = b.start; } catch (err) {}
          }
          const p = realVid.play();
          if (p && typeof p.catch === "function") p.catch(function () {});
        } else {
          realVid._userPaused = true;
          realVid.pause();
        }
        syncRealVideoUI();
      };

      if (muteBtn) {
        muteBtn.onclick = function (e) {
          e.stopPropagation();
          global.playClick();
          realVid.muted = !realVid.muted;
          syncRealVideoUI();
        };
      }

      track.onclick = function (e) {
        e.stopPropagation();
        const r = track.getBoundingClientRect();
        if (r.width > 0) {
          const b = getSegmentBounds();
          const ratioClick = global.clamp((e.clientX - r.left) / r.width, 0, 0.99);
          try { realVid.currentTime = b.start + ratioClick * b.span; } catch (err) {}
          syncRealVideoUI();
        }
      };

      track.addEventListener("keydown", function (e) {
        const b = getSegmentBounds();
        if (e.key === "ArrowRight" || e.key === "ArrowUp") {
          e.preventDefault();
          try { realVid.currentTime = global.clamp(realVid.currentTime + 2, b.start, b.end - 0.1); } catch (err) {}
          syncRealVideoUI();
        } else if (e.key === "ArrowLeft" || e.key === "ArrowDown") {
          e.preventDefault();
          try { realVid.currentTime = global.clamp(realVid.currentTime - 2, b.start, b.end - 0.1); } catch (err) {}
          syncRealVideoUI();
        } else if (e.key === "Home") {
          e.preventDefault();
          try { realVid.currentTime = b.start; } catch (err) {}
          syncRealVideoUI();
        } else if (e.key === "End") {
          e.preventDefault();
          try { realVid.currentTime = b.end - 0.2; } catch (err) {}
          syncRealVideoUI();
        }
      });

      realVid.addEventListener("loadedmetadata", syncRealVideoUI);
      realVid.addEventListener("timeupdate", syncRealVideoUI);
      realVid.addEventListener("play", syncRealVideoUI);
      realVid.addEventListener("pause", syncRealVideoUI);

      wrap.setClipSegment = function (newStart, newEnd) {
        realVid._clipStart = Math.max(0, Number(newStart) || 0);
        realVid._clipEnd = (newEnd !== null && newEnd !== undefined && Number(newEnd) > realVid._clipStart)
          ? Number(newEnd)
          : null;
        realVid.loop = realVid._clipEnd === null;
        if (!realVid._srcLoaded && realVid._baseSrc) {
          realVid._srcLoaded = true;
          realVid.src = realVid._baseSrc;
          try { realVid.load(); } catch (err) {}
        }
        if (realVid.readyState >= 1) {
          try { realVid.currentTime = realVid._clipStart; } catch (err) {}
        }
        if (!isReducedMotion() && !realVid._userPaused) {
          const p = realVid.play();
          if (p && typeof p.catch === "function") p.catch(function () {});
        }
        syncRealVideoUI();
      };

      syncRealVideoUI();
      return wrap;
    }

    const totalSec = opts.durationSec || 30;
    let elapsedSec = opts.initialSec || 7;
    let isPlaying = true;
    badge.textContent = formatSeconds(totalSec);
    track.setAttribute("aria-valuemax", String(totalSec));

    function syncBar() {
      const pct = global.clamp((elapsedSec / totalSec) * 100, 0, 100);
      fill.style.width = pct.toFixed(1) + "%";
      timeEl.textContent = formatSeconds(elapsedSec) + " / " + formatSeconds(totalSec);
      track.setAttribute("aria-valuenow", String(elapsedSec));
      track.setAttribute("aria-valuetext", formatSeconds(elapsedSec) + " of " + formatSeconds(totalSec));
      playBtn.setAttribute("aria-label", isPlaying ? "Pause preview clip" : "Play preview clip");
      playBtn.innerHTML = isPlaying
        ? '<svg width="10" height="10" viewBox="0 0 10 10"><rect x="2" y="1" width="2.2" height="8" fill="currentColor"/><rect x="5.8" y="1" width="2.2" height="8" fill="currentColor"/></svg>'
        : '<svg width="10" height="10" viewBox="0 0 10 10"><polygon points="2,1 9,5 2,9" fill="currentColor"/></svg>';
      wrap.classList.toggle("playing", isPlaying);
    }

    playBtn.onclick = function (e) {
      e.stopPropagation();
      global.playClick();
      isPlaying = !isPlaying;
      syncBar();
    };

    track.onclick = function (e) {
      e.stopPropagation();
      const r = track.getBoundingClientRect();
      if (r.width > 0) {
        elapsedSec = Math.round(global.clamp((e.clientX - r.left) / r.width, 0, 1) * totalSec);
        syncBar();
      }
    };

    track.addEventListener("keydown", function (e) {
      if (e.key === "ArrowRight" || e.key === "ArrowUp") {
        e.preventDefault();
        elapsedSec = global.clamp(elapsedSec + 2, 0, totalSec);
        syncBar();
      } else if (e.key === "ArrowLeft" || e.key === "ArrowDown") {
        e.preventDefault();
        elapsedSec = global.clamp(elapsedSec - 2, 0, totalSec);
        syncBar();
      } else if (e.key === "Home") {
        e.preventDefault();
        elapsedSec = 0;
        syncBar();
      } else if (e.key === "End") {
        e.preventDefault();
        elapsedSec = totalSec;
        syncBar();
      }
    });

    syncBar();

    const timerId = setInterval(function () {
      if (!wrap.isConnected) {
        clearInterval(timerId);
        return;
      }
      if (!isPlaying) return;
      elapsedSec = (elapsedSec + 1) % (totalSec + 1);
      syncBar();
    }, 1000);

    return wrap;
  }

  global.parseMediaSource = parseMediaSource;

  global.formatSeconds = formatSeconds;
  global.makeVisual = makeVisual;
  global.makeVideoFrame = makeVideoFrame;
})(window);
