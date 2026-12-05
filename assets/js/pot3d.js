/* Jhosz Rice Mill — Interactive 3D WebGL Enameled Cutaway Cooking Pot (Three.js)
   Features: Closer studio framing, interactive rotate + zoom (+/-, double-tap, pinch),
   crisp etched cup gauge, vivid water/rice contrast, and realistic water-absorption + grain-plumping cooking physics. */
import * as THREE from '../vendor/three-pot.esm.js';

const HALF_CUT = (44 * Math.PI) / 180; // Wide 88-deg crystal cutaway for crystal-clear inside inspection
const OUTER_R = 1.04;
const INNER_R = 0.94;
const FLOOR_Y = 0.145;
const MAX_INTERIOR_Y = 1.52;
const INTERIOR_SPAN = MAX_INTERIOR_Y - FLOOR_Y;
const RIM_Y = 1.60;

let webglSupportCache = null;
const instances = new WeakMap();

function isReducedMotion() {
  return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
}

function clamp(v, min, max) {
  return Math.max(min, Math.min(max, v));
}

function lerp(a, b, t) {
  return a + (b - a) * t;
}

function smoothstep(edge0, edge1, x) {
  const t = clamp((x - edge0) / (edge1 - edge0), 0, 1);
  return t * t * (3 - 2 * t);
}

function isWebGLSupported() {
  if (webglSupportCache !== null) return webglSupportCache;
  try {
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl2') || canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
    webglSupportCache = Boolean(gl);
    if (gl && typeof gl.getExtension === 'function') {
      const ext = gl.getExtension('WEBGL_lose_context');
      if (ext) ext.loseContext();
    }
  } catch (e) {
    webglSupportCache = false;
  }
  return webglSupportCache;
}

/* Procedural studio environment for crisp enamel lacquer & brushed gold highlights */
function createStudioEnvironment(renderer) {
  const pmrem = new THREE.PMREMGenerator(renderer);
  const envScene = new THREE.Scene();
  envScene.background = new THREE.Color('#efeae0');

  const topLight = new THREE.Mesh(
    new THREE.PlaneGeometry(10, 10),
    new THREE.MeshBasicMaterial({ color: '#fffbf0', side: THREE.DoubleSide })
  );
  topLight.position.set(0, 5.5, 1.5);
  topLight.rotation.x = Math.PI / 2;
  envScene.add(topLight);

  const keySoftbox = new THREE.Mesh(
    new THREE.PlaneGeometry(7, 5),
    new THREE.MeshBasicMaterial({ color: '#fff5df', side: THREE.DoubleSide })
  );
  keySoftbox.position.set(-5.5, 2.8, 4.5);
  keySoftbox.lookAt(0, 0.8, 0);
  envScene.add(keySoftbox);

  const fillSoftbox = new THREE.Mesh(
    new THREE.PlaneGeometry(6, 5),
    new THREE.MeshBasicMaterial({ color: '#d7ece4', side: THREE.DoubleSide })
  );
  fillSoftbox.position.set(5.5, 2.2, 3.2);
  fillSoftbox.lookAt(0, 0.8, 0);
  envScene.add(fillSoftbox);

  const rimGoldCard = new THREE.Mesh(
    new THREE.PlaneGeometry(5, 3.5),
    new THREE.MeshBasicMaterial({ color: '#f2d99b', side: THREE.DoubleSide })
  );
  rimGoldCard.position.set(2.5, 3.2, -5.5);
  rimGoldCard.lookAt(0, 1.0, 0);
  envScene.add(rimGoldCard);

  const floorCard = new THREE.Mesh(
    new THREE.PlaneGeometry(14, 14),
    new THREE.MeshBasicMaterial({ color: '#d7cfc0', side: THREE.DoubleSide })
  );
  floorCard.position.set(0, -3.5, 0);
  floorCard.rotation.x = -Math.PI / 2;
  envScene.add(floorCard);

  const envRT = pmrem.fromScene(envScene, 0.04);
  pmrem.dispose();
  envScene.traverse((obj) => {
    if (obj.geometry) obj.geometry.dispose();
    if (obj.material) obj.material.dispose();
  });
  return envRT;
}

/* Fine-grain ambient-occlusion core backing behind the 3D instanced rice kernels
   (provides realistic deep packed-rice shadows without any dark blotches or flat painted-grain look) */
function createRiceCoreTextures() {
  const w = 256;
  const h = 256;

  const rawCanvas = document.createElement('canvas');
  rawCanvas.width = w;
  rawCanvas.height = h;
  const rCtx = rawCanvas.getContext('2d');

  const cookedCanvas = document.createElement('canvas');
  cookedCanvas.width = w;
  cookedCanvas.height = h;
  const kCtx = cookedCanvas.getContext('2d');

  // Warm creamy packed-grain ambient occlusion behind raw kernels; soft steam-ivory behind cooked kernels
  rCtx.fillStyle = '#d4c096';
  rCtx.fillRect(0, 0, w, h);

  kCtx.fillStyle = '#d9d4c8';
  kCtx.fillRect(0, 0, w, h);

  let seed = 41297;
  const rand = () => {
    seed = (seed * 1664525 + 1013904223) >>> 0;
    return seed / 4294967296;
  };

  const rawTones = ['#e7d8b5', '#decba0', '#efe3c6', '#cbb486', '#f2e8cf'];
  const cookedTones = ['#ece9e1', '#e2ded4', '#f4f2ec', '#d6d1c6', '#f7f6f0'];

  for (let i = 0; i < 1400; i++) {
    const x = rand() * w;
    const y = rand() * h;
    const rx = 2.4 + rand() * 2.1;
    const ry = 1.0 + rand() * 0.7;
    const angle = (rand() - 0.5) * 1.6;

    rCtx.save();
    rCtx.translate(x, y);
    rCtx.rotate(angle);
    rCtx.fillStyle = rawTones[Math.floor(rand() * rawTones.length)];
    rCtx.beginPath();
    rCtx.ellipse(0, 0, rx, ry, 0, 0, Math.PI * 2);
    rCtx.fill();
    rCtx.restore();

    kCtx.save();
    kCtx.translate(x, y);
    kCtx.rotate(angle);
    kCtx.fillStyle = cookedTones[Math.floor(rand() * cookedTones.length)];
    kCtx.beginPath();
    kCtx.ellipse(0, 0, rx * 1.15, ry * 1.25, 0, 0, Math.PI * 2);
    kCtx.fill();
    kCtx.restore();
  }

  const rawTex = new THREE.CanvasTexture(rawCanvas);
  rawTex.colorSpace = THREE.SRGBColorSpace;
  rawTex.wrapS = THREE.RepeatWrapping;
  rawTex.wrapT = THREE.RepeatWrapping;
  rawTex.repeat.set(3, 2);

  const cookedTex = new THREE.CanvasTexture(cookedCanvas);
  cookedTex.colorSpace = THREE.SRGBColorSpace;
  cookedTex.wrapS = THREE.RepeatWrapping;
  cookedTex.wrapT = THREE.RepeatWrapping;
  cookedTex.repeat.set(3, 2);

  return { rawTex, cookedTex };
}

/* Ultra-lean sculpted tapered rice kernel geometry (~7mm real-scale proportions, only 20 tris/grain!) */
function createRiceGrainGeometry() {
  const profile = [
    new THREE.Vector2(0.0, -0.036),
    new THREE.Vector2(0.0148, -0.015),
    new THREE.Vector2(0.0152, 0.015),
    new THREE.Vector2(0.0, 0.036)
  ];
  const geo = new THREE.LatheGeometry(profile, 5);
  geo.rotateZ(Math.PI / 2); // Align grain length along X axis
  geo.scale(1.0, 0.80, 1.0); // Slight natural oval cross-section
  geo.computeVertexNormals();
  return geo;
}

/* Soft studio floor contact shadow */
function createShadowTexture() {
  const canvas = document.createElement('canvas');
  canvas.width = 256;
  canvas.height = 256;
  const ctx = canvas.getContext('2d');
  const grad = ctx.createRadialGradient(128, 128, 14, 128, 128, 120);
  grad.addColorStop(0, 'rgba(20, 36, 29, 0.32)');
  grad.addColorStop(0.55, 'rgba(20, 36, 29, 0.14)');
  grad.addColorStop(0.82, 'rgba(20, 36, 29, 0.04)');
  grad.addColorStop(1, 'rgba(20, 36, 29, 0)');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, 256, 256);
  return new THREE.CanvasTexture(canvas);
}

/* Subtle warm burner heat glow ring underneath the pot while actively simmering */
function createBurnerGlowTexture() {
  const canvas = document.createElement('canvas');
  canvas.width = 256;
  canvas.height = 256;
  const ctx = canvas.getContext('2d');
  const grad = ctx.createRadialGradient(128, 128, 22, 128, 128, 118);
  grad.addColorStop(0, 'rgba(255, 146, 52, 0.72)');
  grad.addColorStop(0.45, 'rgba(234, 108, 28, 0.44)');
  grad.addColorStop(0.75, 'rgba(218, 92, 24, 0.14)');
  grad.addColorStop(1, 'rgba(218, 92, 24, 0)');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, 256, 256);
  const tex = new THREE.CanvasTexture(canvas);
  tex.colorSpace = THREE.SRGBColorSpace;
  return tex;
}

/* High-contrast etched cup gauge markings + crisp glass edge glints */
function createGlassGaugeTexture() {
  const canvas = document.createElement('canvas');
  canvas.width = 512;
  canvas.height = 512;
  const ctx = canvas.getContext('2d');
  ctx.clearRect(0, 0, 512, 512);

  // Subtle curved studio reflection bands along left & right edges of glass
  const leftGlint = ctx.createLinearGradient(8, 0, 56, 0);
  leftGlint.addColorStop(0, 'rgba(255,255,255,0)');
  leftGlint.addColorStop(0.45, 'rgba(255,255,255,0.24)');
  leftGlint.addColorStop(1, 'rgba(255,255,255,0)');
  ctx.fillStyle = leftGlint;
  ctx.fillRect(8, 14, 48, 484);

  const rightGlint = ctx.createLinearGradient(452, 0, 502, 0);
  rightGlint.addColorStop(0, 'rgba(255,255,255,0)');
  rightGlint.addColorStop(0.55, 'rgba(255,255,255,0.20)');
  rightGlint.addColorStop(1, 'rgba(255,255,255,0)');
  ctx.fillStyle = rightGlint;
  ctx.fillRect(452, 18, 50, 476);

  // Calibrated high-visibility cup measurement ruler facing cleanly toward the viewer (x = 96..168)
  // Positions align with real rice-cooker total fill lines for 2, 4, 6, 8, and 10 cups + water
  ctx.lineCap = 'round';
  const ticks = [
    { y: 372, label: '', major: false },
    { y: 330, label: '2c', major: true },
    { y: 298, label: '', major: false },
    { y: 266, label: '4c', major: true },
    { y: 233, label: '', major: false },
    { y: 200, label: '6c', major: true },
    { y: 168, label: '', major: false },
    { y: 136, label: '8c', major: true },
    { y: 105, label: '', major: false },
    { y: 74, label: '10c', major: true }
  ];

  const spineX = 96;

  // White halo + deep forest vertical ruler spine
  ctx.strokeStyle = 'rgba(255, 253, 248, 0.82)';
  ctx.lineWidth = 5;
  ctx.beginPath();
  ctx.moveTo(spineX, 64);
  ctx.lineTo(spineX, 386);
  ctx.stroke();

  ctx.strokeStyle = 'rgba(18, 56, 42, 0.72)';
  ctx.lineWidth = 2.4;
  ctx.beginPath();
  ctx.moveTo(spineX, 64);
  ctx.lineTo(spineX, 386);
  ctx.stroke();

  ctx.font = '800 26px system-ui, -apple-system, sans-serif';
  for (let i = 0; i < ticks.length; i++) {
    const t = ticks[i];
    const endX = t.major ? spineX + 34 : spineX + 18;

    // White halo behind tick for strong readability against both light & dark layers
    ctx.strokeStyle = 'rgba(255, 253, 248, 0.92)';
    ctx.lineWidth = t.major ? 6 : 4;
    ctx.beginPath();
    ctx.moveTo(spineX, t.y);
    ctx.lineTo(endX, t.y);
    ctx.stroke();

    // Deep forest green precision tick
    ctx.strokeStyle = '#113A2B';
    ctx.lineWidth = t.major ? 3.0 : 2.0;
    ctx.beginPath();
    ctx.moveTo(spineX, t.y);
    ctx.lineTo(endX, t.y);
    ctx.stroke();

    if (t.label) {
      const labelX = endX + 9;
      const labelY = t.y + 9;
      ctx.lineJoin = 'round';
      ctx.lineWidth = 6.5;
      ctx.strokeStyle = 'rgba(255, 253, 248, 0.94)';
      ctx.strokeText(t.label, labelX, labelY);
      ctx.fillStyle = '#0F3628';
      ctx.fillText(t.label, labelX, labelY);
    }
  }

  const tex = new THREE.CanvasTexture(canvas);
  tex.colorSpace = THREE.SRGBColorSpace;
  return tex;
}

/* Soft volumetric steam puff sprite texture */
function createSteamTexture() {
  const canvas = document.createElement('canvas');
  canvas.width = 128;
  canvas.height = 128;
  const ctx = canvas.getContext('2d');
  const grad = ctx.createRadialGradient(64, 64, 6, 64, 64, 58);
  grad.addColorStop(0, 'rgba(255, 254, 250, 0.78)');
  grad.addColorStop(0.45, 'rgba(246, 250, 248, 0.42)');
  grad.addColorStop(0.8, 'rgba(240, 246, 242, 0.10)');
  grad.addColorStop(1, 'rgba(240, 246, 242, 0)');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, 128, 128);
  const tex = new THREE.CanvasTexture(canvas);
  tex.colorSpace = THREE.SRGBColorSpace;
  return tex;
}

/* Polar-subdivided circular water disc so vertices ripple smoothly in 3D */
function createWaterDiscGeometry(radius, radialSegs, angularSegs) {
  const positions = [];
  const uvs = [];
  const indices = [];

  positions.push(0, 0, 0);
  uvs.push(0.5, 0.5);

  for (let r = 1; r <= radialSegs; r++) {
    const rad = (r / radialSegs) * radius;
    for (let a = 0; a <= angularSegs; a++) {
      const theta = (a / angularSegs) * Math.PI * 2;
      const x = Math.sin(theta) * rad;
      const z = Math.cos(theta) * rad;
      positions.push(x, 0, z);
      uvs.push(0.5 + (x / (radius * 2)), 0.5 + (z / (radius * 2)));
    }
  }

  const ringStride = angularSegs + 1;
  for (let a = 0; a < angularSegs; a++) {
    indices.push(0, 1 + a, 1 + a + 1);
  }
  for (let r = 1; r < radialSegs; r++) {
    const startCur = 1 + (r - 1) * ringStride;
    const startNext = 1 + r * ringStride;
    for (let a = 0; a < angularSegs; a++) {
      const c0 = startCur + a;
      const c1 = startCur + a + 1;
      const n0 = startNext + a;
      const n1 = startNext + a + 1;
      indices.push(c0, n0, n1);
      indices.push(c0, n1, c1);
    }
  }

  const bufGeo = new THREE.BufferGeometry();
  bufGeo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  bufGeo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
  bufGeo.setIndex(indices);
  bufGeo.computeVertexNormals();
  return bufGeo;
}

/* Sculpted ergonomic brushed-gold side handles + mounting flanges */
function createHandleAssembly(sideSign, goldMat) {
  const group = new THREE.Group();
  const curve = new THREE.CatmullRomCurve3([
    new THREE.Vector3(sideSign * (OUTER_R - 0.03), 1.38, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R + 0.22), 1.44, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R + 0.26), 1.29, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R + 0.19), 1.15, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R - 0.03), 1.16, -0.05)
  ]);

  const tubeGeo = new THREE.TubeGeometry(curve, 24, 0.042, 12, false);
  const tube = new THREE.Mesh(tubeGeo, goldMat);
  group.add(tube);

  const flangeGeo = new THREE.CylinderGeometry(0.072, 0.078, 0.035, 16);
  const topFlange = new THREE.Mesh(flangeGeo, goldMat);
  topFlange.rotation.z = Math.PI / 2;
  topFlange.position.set(sideSign * (OUTER_R - 0.005), 1.38, -0.05);
  group.add(topFlange);

  const botFlange = new THREE.Mesh(flangeGeo, goldMat);
  botFlange.rotation.z = Math.PI / 2;
  botFlange.position.set(sideSign * (OUTER_R - 0.005), 1.16, -0.05);
  group.add(botFlange);

  return group;
}

/* Parse cookState whether passed as legacy boolean or rich { isBoiling, cookProgress, phase, texture } */
function normalizeCookOptions(cookArg) {
  if (cookArg && typeof cookArg === 'object') {
    const progress = clamp(Number(cookArg.cookProgress) || 0, 0, 1);
    const phase = String(cookArg.phase || (cookArg.isBoiling ? 'simmering' : (progress >= 0.99 ? 'cooked' : 'ready')));
    return {
      isBoiling: Boolean(cookArg.isBoiling),
      cookProgress: progress,
      phase: phase,
      texture: String(cookArg.texture || 'Fluffy')
    };
  }
  const boiling = Boolean(cookArg);
  return {
    isBoiling: boiling,
    cookProgress: 0,
    phase: boiling ? 'simmering' : 'ready',
    texture: 'Fluffy'
  };
}

/* Main 3D Pot Scene Controller bound to a DOM container */
function createPot3DInstance(container) {
  const isCompact = container.id === 'prod-mini-pot-holder';

  container.classList.add('pot3d-mounted');
  container.innerHTML =
    '<div class="pot3d-stage' + (isCompact ? ' pot3d-stage-compact' : '') + '">' +
      '<canvas class="pot3d-canvas" role="img" aria-label="Interactive 3D rice cooking pot preview"></canvas>' +
      '<svg class="pot3d-leaders" aria-hidden="true" focusable="false">' +
        '<line class="pot3d-water-line" x1="0" y1="0" x2="0" y2="0"/>' +
        '<circle class="pot3d-water-dot" cx="0" cy="0" r="4"/>' +
        '<line class="pot3d-rice-line" x1="0" y1="0" x2="0" y2="0"/>' +
        '<circle class="pot3d-rice-dot" cx="0" cy="0" r="3.8"/>' +
      '</svg>' +
      '<div class="pot3d-callout pot3d-callout-water">' +
        '<strong class="pot3d-callout-water-main">2.5 cups water</strong>' +
        '<span class="pot3d-callout-water-sub">600 ml</span>' +
      '</div>' +
      '<div class="pot3d-callout pot3d-callout-rice">' +
        '<span class="pot3d-callout-rice-text">2 cups rice</span>' +
      '</div>' +
      '<div class="pot3d-zoom-controls" role="group" aria-label="3D view zoom controls">' +
        '<button type="button" class="pot3d-zoom-btn pot3d-zoom-out" aria-label="Zoom out" title="Zoom out">&minus;</button>' +
        '<span class="pot3d-zoom-readout" aria-live="polite">1.0&times;</span>' +
        '<button type="button" class="pot3d-zoom-btn pot3d-zoom-in" aria-label="Zoom in closer" title="Zoom in closer">+</button>' +
      '</div>' +
      '<div class="pot3d-hint-bar">' +
        '<span class="pot3d-drag-hint">' +
          '<svg width="13" height="13" viewBox="0 0 16 16" fill="none" aria-hidden="true">' +
            '<path d="M2.5 8a5.5 5.5 0 0 1 9.4-3.8M13.5 8a5.5 5.5 0 0 1-9.4 3.8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>' +
            '<path d="M11.6 2.2v2.4H9.2M4.4 13.8v-2.4h2.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>' +
          '</svg>' +
          '<span>Drag to rotate &middot; Zoom +/&minus;</span>' +
        '</span>' +
        '<button type="button" class="pot3d-reset-view-btn" hidden aria-label="Reset 3D camera view">Reset</button>' +
      '</div>' +
    '</div>';

  const stageEl = container.querySelector('.pot3d-stage');
  const canvas = container.querySelector('.pot3d-canvas');
  const leaderSvg = container.querySelector('.pot3d-leaders');
  const waterLineEl = container.querySelector('.pot3d-water-line');
  const waterDotEl = container.querySelector('.pot3d-water-dot');
  const riceLineEl = container.querySelector('.pot3d-rice-line');
  const riceDotEl = container.querySelector('.pot3d-rice-dot');
  const waterBadgeEl = container.querySelector('.pot3d-callout-water');
  const waterMainEl = container.querySelector('.pot3d-callout-water-main');
  const waterSubEl = container.querySelector('.pot3d-callout-water-sub');
  const riceBadgeEl = container.querySelector('.pot3d-callout-rice');
  const riceTextEl = container.querySelector('.pot3d-callout-rice-text');
  const zoomInBtn = container.querySelector('.pot3d-zoom-in');
  const zoomOutBtn = container.querySelector('.pot3d-zoom-out');
  const zoomReadoutEl = container.querySelector('.pot3d-zoom-readout');
  const resetViewBtn = container.querySelector('.pot3d-reset-view-btn');

  const renderer = new THREE.WebGLRenderer({
    canvas,
    antialias: true,
    alpha: true,
    powerPreference: 'high-performance'
  });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.06;

  const scene = new THREE.Scene();
  const envRT = createStudioEnvironment(renderer);
  scene.environment = envRT.texture;

  const camera = new THREE.PerspectiveCamera(30, 4 / 3, 0.1, 30);

  // Studio 3-point warm lighting with crisp interior fill
  const hemiLight = new THREE.HemisphereLight('#fffdf6', '#cfc4b2', 0.92);
  scene.add(hemiLight);

  const keyLight = new THREE.DirectionalLight('#fff8eb', 1.48);
  keyLight.position.set(-3.4, 5.2, 4.6);
  scene.add(keyLight);

  const fillLight = new THREE.DirectionalLight('#d4ece2', 0.72);
  fillLight.position.set(4.0, 2.8, 3.0);
  scene.add(fillLight);

  const rimLight = new THREE.PointLight('#f3cf7a', 1.45, 12);
  rimLight.position.set(2.2, 3.0, -3.6);
  scene.add(rimLight);

  const potGroup = new THREE.Group();
  scene.add(potGroup);

  // Ground contact shadow + burner heat glow under pot during active cooking
  const shadowTex = createShadowTexture();
  const shadowMesh = new THREE.Mesh(
    new THREE.PlaneGeometry(3.15, 3.15),
    new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false })
  );
  shadowMesh.rotation.x = -Math.PI / 2;
  shadowMesh.position.y = 0.004;
  scene.add(shadowMesh);

  const burnerTex = createBurnerGlowTexture();
  const burnerMat = new THREE.MeshBasicMaterial({
    map: burnerTex,
    transparent: true,
    opacity: 0,
    depthWrite: false
  });
  const burnerMesh = new THREE.Mesh(new THREE.PlaneGeometry(2.35, 2.35), burnerMat);
  burnerMesh.rotation.x = -Math.PI / 2;
  burnerMesh.position.y = 0.012;
  scene.add(burnerMesh);

  // Materials — richer warm-slate ceramic interior so white rice & teal water pop dramatically!
  const enamelOuterMat = new THREE.MeshPhysicalMaterial({
    color: '#174333',
    roughness: 0.22,
    metalness: 0.08,
    clearcoat: 1.0,
    clearcoatRoughness: 0.12,
    reflectivity: 0.9
  });

  const enamelInnerMat = new THREE.MeshStandardMaterial({
    color: '#c9bea9',
    roughness: 0.56,
    metalness: 0.03,
    side: THREE.BackSide
  });

  const goldMat = new THREE.MeshStandardMaterial({
    color: '#d4a644',
    metalness: 0.86,
    roughness: 0.2
  });

  const cutWallCapMat = new THREE.MeshStandardMaterial({
    color: '#153428',
    metalness: 0.35,
    roughness: 0.42
  });

  // 1. Sculpted Outer Enameled Pot Body
  const outerProfile = [
    new THREE.Vector2(0.0, 0.04),
    new THREE.Vector2(0.84, 0.04),
    new THREE.Vector2(0.96, 0.075),
    new THREE.Vector2(1.02, 0.18),
    new THREE.Vector2(OUTER_R, 0.46),
    new THREE.Vector2(OUTER_R, 1.48),
    new THREE.Vector2(OUTER_R + 0.025, 1.58),
    new THREE.Vector2(OUTER_R - 0.02, 1.61)
  ];
  const outerGeo = new THREE.LatheGeometry(outerProfile, 56, HALF_CUT, Math.PI * 2 - HALF_CUT * 2);
  const outerShell = new THREE.Mesh(outerGeo, enamelOuterMat);
  potGroup.add(outerShell);

  const fullBaseProfile = [
    new THREE.Vector2(0.0, 0.04),
    new THREE.Vector2(0.84, 0.04),
    new THREE.Vector2(0.96, 0.075),
    new THREE.Vector2(1.01, 0.145),
    new THREE.Vector2(INNER_R, 0.145)
  ];
  const fullBaseGeo = new THREE.LatheGeometry(fullBaseProfile, 56);
  const fullBaseMesh = new THREE.Mesh(fullBaseGeo, enamelOuterMat);
  potGroup.add(fullBaseMesh);

  // 2. Ceramic Interior Wall + Floor
  const innerProfile = [
    new THREE.Vector2(INNER_R, 0.145),
    new THREE.Vector2(INNER_R, 1.59)
  ];
  const innerGeo = new THREE.LatheGeometry(innerProfile, 48, HALF_CUT, Math.PI * 2 - HALF_CUT * 2);
  const innerWall = new THREE.Mesh(innerGeo, enamelInnerMat);
  potGroup.add(innerWall);

  const innerFloor = new THREE.Mesh(
    new THREE.CircleGeometry(INNER_R + 0.005, 48),
    new THREE.MeshStandardMaterial({ color: '#d4cab7', roughness: 0.58, metalness: 0.02 })
  );
  innerFloor.rotation.x = -Math.PI / 2;
  innerFloor.position.y = FLOOR_Y;
  potGroup.add(innerFloor);

  // 3. Cross-Section Wall Caps + Brushed Gold Trim
  const wallThick = OUTER_R - INNER_R;
  const wallMidR = (OUTER_R + INNER_R) * 0.5;
  const wallHeight = 1.45;
  const wallCapGeo = new THREE.BoxGeometry(0.024, wallHeight, wallThick + 0.01);
  const goldTrimGeo = new THREE.BoxGeometry(0.016, wallHeight + 0.01, 0.018);

  [-HALF_CUT, HALF_CUT].forEach((ang) => {
    const capGroup = new THREE.Group();
    capGroup.rotation.y = ang;

    const cap = new THREE.Mesh(wallCapGeo, cutWallCapMat);
    cap.position.set(0, 0.87, wallMidR);
    capGroup.add(cap);

    const trim = new THREE.Mesh(goldTrimGeo, goldMat);
    trim.position.set(ang > 0 ? -0.012 : 0.012, 0.87, OUTER_R + 0.002);
    capGroup.add(trim);

    potGroup.add(capGroup);
  });

  // 4. Brushed Palay Gold Rolled Rim, Base Ring & Handles
  const rimMesh = new THREE.Mesh(new THREE.TorusGeometry(0.995, 0.052, 18, 72), goldMat);
  rimMesh.rotation.x = Math.PI / 2;
  rimMesh.position.y = RIM_Y;
  potGroup.add(rimMesh);

  const baseRing = new THREE.Mesh(new THREE.TorusGeometry(0.962, 0.022, 12, 64), goldMat);
  baseRing.rotation.x = Math.PI / 2;
  baseRing.position.y = 0.075;
  potGroup.add(baseRing);

  potGroup.add(createHandleAssembly(-1, goldMat));
  potGroup.add(createHandleAssembly(1, goldMat));

  // 5. Recessed Shadow-Grout Rice Core + Real-Scale 3D Instanced Rice Grains (Cutaway Wall + Top Bed!)
  const riceTextures = createRiceCoreTextures();
  const rawSideColor = new THREE.Color('#eadcc0');
  const cookedSideColor = new THREE.Color('#e2ddd2');
  const rawTopColor = new THREE.Color('#d8c499');
  const cookedTopColor = new THREE.Color('#dbd6ca');

  const riceSideMat = new THREE.MeshStandardMaterial({
    map: riceTextures.rawTex,
    color: rawSideColor.clone(),
    roughness: 0.88,
    metalness: 0.0
  });
  const riceTopCapMat = new THREE.MeshStandardMaterial({
    color: rawTopColor.clone(),
    roughness: 0.90,
    metalness: 0.0
  });

  // Inset backing volume sits behind the 3D instanced grains so tiny gaps show authentic inter-grain shadow
  const riceCylinderGeo = new THREE.CylinderGeometry(INNER_R - 0.030, INNER_R - 0.030, 1, 44, 1, false);
  const riceVolumeMesh = new THREE.Mesh(riceCylinderGeo, [riceSideMat, riceTopCapMat, riceTopCapMat]);
  potGroup.add(riceVolumeMesh);

  // Lean adaptive instance budget: ~20 tris/grain + dynamic wallGrainsMesh.count keeps 60 FPS on mobile & desktop
  const isLowTier = isCompact || window.innerWidth <= 600 || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 4);
  const WALL_COLS = isLowTier ? 28 : 36;
  const WALL_ROWS = isLowTier ? 28 : 36;
  const WALL_GRAIN_COUNT = WALL_COLS * WALL_ROWS;
  const TOP_BED_COUNT = isLowTier ? 680 : 1120;
  const FRONT_CREST_COUNT = isLowTier ? 72 : 108;
  const TOP_GRAIN_COUNT = TOP_BED_COUNT + FRONT_CREST_COUNT;

  const grainGeo = createRiceGrainGeometry();
  const rawGrainTint = new THREE.Color('#f7edd6');
  const cookedGrainTint = new THREE.Color('#fbfaf6');
  const grainMat = new THREE.MeshStandardMaterial({
    color: rawGrainTint.clone(),
    roughness: 0.34,
    metalness: 0.01,
    envMapIntensity: 0.55
  });

  const dummy = new THREE.Object3D();
  const tmpMat = new THREE.Matrix4();
  const tmpPos = new THREE.Vector3();
  const tmpScale = new THREE.Vector3();
  const tmpColor = new THREE.Color();

  // Natural per-kernel pearl/ivory tonal variation (free on GPU via instanceColor)
  const grainPalette = ['#ffffff', '#faf3e1', '#f2e7cb', '#fdfaf1', '#e8dcbe', '#f7f0dd'];

  let gSeed = 88421;
  const gRand = () => {
    gSeed = (gSeed * 1664525 + 1013904223) >>> 0;
    return gSeed / 4294967296;
  };

  // 5A. Cutaway Front-Window 3D Rice Grains sorted bottom-to-top so wallGrainsMesh.count culls hidden rows on GPU!
  const wallGrainsMesh = new THREE.InstancedMesh(grainGeo, grainMat, WALL_GRAIN_COUNT);
  wallGrainsMesh.frustumCulled = false;
  const wallMeta = [];
  const cutArcPad = 0.062;
  const cutArcSpan = (HALF_CUT - cutArcPad) * 2;
  const wallYMin = FLOOR_Y + 0.014;
  const wallYSpan = MAX_INTERIOR_Y - 0.045 - wallYMin;

  for (let row = 0; row < WALL_ROWS; row++) {
    for (let col = 0; col < WALL_COLS; col++) {
      const u = (col + 0.5 + (gRand() - 0.5) * 0.86) / WALL_COLS;
      const v = (row + 0.5 + (gRand() - 0.5) * 0.80) / WALL_ROWS;
      const theta = -HALF_CUT + cutArcPad + u * cutArcSpan;
      const r = INNER_R - 0.020 + (gRand() - 0.5) * 0.012;
      const rawY = wallYMin + v * wallYSpan;

      dummy.rotation.set(
        (gRand() - 0.5) * 0.62,
        -theta + (gRand() - 0.5) * 0.48,
        (gRand() - 0.5) * 0.90
      );
      dummy.updateMatrix();
      const quat = dummy.quaternion.clone();

      wallMeta.push({
        x: Math.sin(theta) * r,
        z: Math.cos(theta) * r,
        rawY: rawY,
        quat: quat,
        baseLen: 0.92 + gRand() * 0.28,
        baseGirth: 0.96 + gRand() * 0.26,
        colorHex: grainPalette[Math.floor(gRand() * grainPalette.length)]
      });
    }
  }
  // Sort strictly ascending by rawY so activeCount slices cleanly from index 0..activeCount
  wallMeta.sort((a, b) => a.rawY - b.rawY);
  for (let i = 0; i < WALL_GRAIN_COUNT; i++) {
    tmpColor.set(wallMeta[i].colorHex);
    wallGrainsMesh.setColorAt(i, tmpColor);
  }
  if (wallGrainsMesh.instanceColor) wallGrainsMesh.instanceColor.needsUpdate = true;
  potGroup.add(wallGrainsMesh);

  // 5B. Top Rice Bed 3D Kernels (2 dense interlocking Vogel-spiral strata + front cutaway crest!)
  const riceTopGroup = new THREE.Group();
  potGroup.add(riceTopGroup);

  const topGrainsMesh = new THREE.InstancedMesh(grainGeo, grainMat, TOP_GRAIN_COUNT);
  topGrainsMesh.frustumCulled = false;
  const topMeta = [];
  const GOLDEN_ANGLE = 2.399963229728653;
  const topMaxR = INNER_R - 0.044;

  for (let i = 0; i < TOP_BED_COUNT; i++) {
    const isUpperLayer = i >= Math.floor(TOP_BED_COUNT * 0.52);
    const layerIndex = isUpperLayer ? (i - Math.floor(TOP_BED_COUNT * 0.52)) : i;
    const layerTotal = isUpperLayer ? (TOP_BED_COUNT - Math.floor(TOP_BED_COUNT * 0.52)) : Math.floor(TOP_BED_COUNT * 0.52);

    const frac = (layerIndex + 0.5) / layerTotal;
    const r = Math.min(topMaxR, Math.sqrt(frac) * topMaxR + (gRand() - 0.5) * 0.025);
    const theta = layerIndex * GOLDEN_ANGLE + (isUpperLayer ? 1.15 : 0) + (gRand() - 0.5) * 0.22;
    const rFrac = clamp(r / topMaxR, 0, 1);
    const baseMound = (1 - rFrac * rFrac) * 0.042;
    const layerY = isUpperLayer ? (0.014 + gRand() * 0.018) : (gRand() * 0.012);

    dummy.rotation.set(
      (gRand() - 0.5) * 0.72,
      gRand() * Math.PI * 2,
      (gRand() - 0.5) * 0.72
    );
    dummy.updateMatrix();
    const quat = dummy.quaternion.clone();

    topMeta.push({
      x: Math.sin(theta) * r,
      z: Math.cos(theta) * r,
      rFrac: rFrac,
      baseY: baseMound + layerY,
      quat: quat,
      baseLen: 0.88 + gRand() * 0.28,
      baseGirth: 0.90 + gRand() * 0.24,
      jostles: isUpperLayer && (i % 2 === 0),
      phase: gRand() * Math.PI * 2
    });

    tmpColor.set(grainPalette[Math.floor(gRand() * grainPalette.length)]);
    topGrainsMesh.setColorAt(i, tmpColor);
  }

  // Front-edge crest grains seamlessly bridging the vertical cutaway wall into the top surface
  for (let j = 0; j < FRONT_CREST_COUNT; j++) {
    const idx = TOP_BED_COUNT + j;
    const u = (j + 0.5 + (gRand() - 0.5) * 0.8) / FRONT_CREST_COUNT;
    const theta = -HALF_CUT + cutArcPad + u * cutArcSpan;
    const r = INNER_R - 0.026 - gRand() * 0.038;

    dummy.rotation.set(
      (gRand() - 0.5) * 0.65,
      -theta + (gRand() - 0.5) * 1.1,
      (gRand() - 0.5) * 0.65
    );
    dummy.updateMatrix();
    const quat = dummy.quaternion.clone();

    topMeta.push({
      x: Math.sin(theta) * r,
      z: Math.cos(theta) * r,
      rFrac: 0.96,
      baseY: -0.004 + gRand() * 0.018,
      quat: quat,
      baseLen: 0.88 + gRand() * 0.26,
      baseGirth: 0.90 + gRand() * 0.22,
      jostles: j % 2 === 0,
      phase: gRand() * Math.PI * 2
    });

    tmpColor.set(grainPalette[Math.floor(gRand() * grainPalette.length)]);
    topGrainsMesh.setColorAt(idx, tmpColor);
  }
  if (topGrainsMesh.instanceColor) topGrainsMesh.instanceColor.needsUpdate = true;
  riceTopGroup.add(topGrainsMesh);

  // Delicate translucent golden horizon hairline separating dry rice from water (fades out once cooked)
  const rawRiceArcColor = new THREE.Color('#c48e2c');
  const riceLineArcMat = new THREE.MeshBasicMaterial({
    color: rawRiceArcColor.clone(),
    transparent: true,
    opacity: 0.72,
    depthWrite: false
  });
  const riceLineArc = new THREE.Mesh(
    new THREE.TorusGeometry(INNER_R - 0.004, 0.0075, 8, 44, HALF_CUT * 2),
    riceLineArcMat
  );
  riceLineArc.rotation.x = Math.PI / 2;
  riceLineArc.rotation.z = Math.PI / 2 - HALF_CUT;
  riceLineArc.renderOrder = 3;
  potGroup.add(riceLineArc);

  // 6. Vivid Translucent Crystal-Teal 3D Water Layer (clear enough from above to see submerged rice grains!)
  const freshWaterSideColor = new THREE.Color('#2e9a87');
  const starchyWaterSideColor = new THREE.Color('#8ec8bc');
  const freshWaterTopColor = new THREE.Color('#62c2b0');
  const starchyWaterTopColor = new THREE.Color('#c4e4dc');

  const waterSideMat = new THREE.MeshPhysicalMaterial({
    color: freshWaterSideColor.clone(),
    transparent: true,
    opacity: 0.56,
    roughness: 0.07,
    metalness: 0.0,
    clearcoat: 0.94,
    clearcoatRoughness: 0.08,
    depthWrite: false,
    side: THREE.DoubleSide
  });
  const waterSideGeo = new THREE.CylinderGeometry(INNER_R - 0.008, INNER_R - 0.008, 1, 52, 1, true);
  const waterVolumeMesh = new THREE.Mesh(waterSideGeo, waterSideMat);
  waterVolumeMesh.renderOrder = 2;
  potGroup.add(waterVolumeMesh);

  const waterDiscGeo = createWaterDiscGeometry(INNER_R - 0.008, 9, 42);
  const waterBasePos = new Float32Array(waterDiscGeo.attributes.position.array);
  const waterTopMat = new THREE.MeshPhysicalMaterial({
    color: freshWaterTopColor.clone(),
    transparent: true,
    opacity: 0.42,
    roughness: 0.04,
    metalness: 0.04,
    clearcoat: 1.0,
    clearcoatRoughness: 0.04,
    depthWrite: false,
    side: THREE.DoubleSide
  });
  const waterSurfaceMesh = new THREE.Mesh(waterDiscGeo, waterTopMat);
  waterSurfaceMesh.renderOrder = 3;
  potGroup.add(waterSurfaceMesh);

  const waterMeniscusMat = new THREE.MeshBasicMaterial({
    color: '#114634',
    transparent: true,
    opacity: 1
  });
  const waterMeniscusArc = new THREE.Mesh(
    new THREE.TorusGeometry(INNER_R - 0.004, 0.018, 8, 44, HALF_CUT * 2),
    waterMeniscusMat
  );
  waterMeniscusArc.rotation.x = Math.PI / 2;
  waterMeniscusArc.rotation.z = Math.PI / 2 - HALF_CUT;
  waterMeniscusArc.renderOrder = 4;
  potGroup.add(waterMeniscusArc);

  // Subtle frothy starch-foam ring hugging the meniscus during active simmering
  const starchFoamMat = new THREE.MeshBasicMaterial({
    color: '#fbf9f2',
    transparent: true,
    opacity: 0,
    depthWrite: false
  });
  const starchFoamMesh = new THREE.Mesh(
    new THREE.TorusGeometry(INNER_R - 0.055, 0.036, 10, 48),
    starchFoamMat
  );
  starchFoamMesh.rotation.x = Math.PI / 2;
  starchFoamMesh.visible = false;
  starchFoamMesh.renderOrder = 4;
  potGroup.add(starchFoamMesh);

  // 7. Crystal-Clear Cutaway Glass Pane + Separate High-Contrast Etched Cup Scale
  const glassTex = createGlassGaugeTexture();
  const glassPaneMat = new THREE.MeshBasicMaterial({
    map: glassTex,
    transparent: true,
    opacity: 0.92,
    depthWrite: false,
    side: THREE.FrontSide
  });
  const glassPaneGeo = new THREE.CylinderGeometry(
    INNER_R + 0.032,
    INNER_R + 0.032,
    1.44,
    36,
    1,
    true,
    -HALF_CUT,
    HALF_CUT * 2
  );
  const glassPaneMesh = new THREE.Mesh(glassPaneGeo, glassPaneMat);
  glassPaneMesh.position.y = 0.865;
  glassPaneMesh.renderOrder = 5;
  potGroup.add(glassPaneMesh);

  // 8. 3D Simmering Bubbles
  const BUBBLE_COUNT = 34;
  const bubbleGeo = new THREE.SphereGeometry(0.034, 10, 8);
  const bubbleMat = new THREE.MeshPhysicalMaterial({
    color: '#f2fbf7',
    transparent: true,
    opacity: 0.78,
    roughness: 0.04,
    clearcoat: 1.0,
    depthWrite: false
  });
  const bubblesMesh = new THREE.InstancedMesh(bubbleGeo, bubbleMat, BUBBLE_COUNT);
  bubblesMesh.visible = false;
  bubblesMesh.renderOrder = 4;
  potGroup.add(bubblesMesh);

  const bubblesData = [];
  for (let i = 0; i < BUBBLE_COUNT; i++) {
    const rad = Math.sqrt(Math.random()) * (INNER_R - 0.14);
    const ang = Math.random() * Math.PI * 2;
    bubblesData.push({
      x: Math.sin(ang) * rad,
      z: Math.cos(ang) * rad,
      phase: Math.random(),
      speed: 0.5 + Math.random() * 0.72,
      size: 0.55 + Math.random() * 0.9,
      wobble: Math.random() * Math.PI * 2
    });
  }

  // 9. Soft Volumetric Rising Steam Wisps
  const STEAM_COUNT = 18;
  const steamTex = createSteamTexture();
  const steamGroup = new THREE.Group();
  potGroup.add(steamGroup);
  const steamSprites = [];
  for (let i = 0; i < STEAM_COUNT; i++) {
    const spMat = new THREE.SpriteMaterial({
      map: steamTex,
      transparent: true,
      opacity: 0,
      depthWrite: false
    });
    const sp = new THREE.Sprite(spMat);
    const ang = Math.random() * Math.PI * 2;
    const rad = Math.sqrt(Math.random()) * 0.54;
    sp.userData = {
      baseX: Math.sin(ang) * rad,
      baseZ: Math.cos(ang) * rad,
      phase: i / STEAM_COUNT,
      speed: 0.25 + Math.random() * 0.20,
      driftX: (Math.random() - 0.5) * 0.28,
      driftZ: (Math.random() - 0.5) * 0.18,
      baseScale: 0.62 + Math.random() * 0.46
    };
    steamGroup.add(sp);
    steamSprites.push(sp);
  }

  // Live animation, camera zoom & cooking-physics state
  const DEFAULT_YAW = -0.10;
  const DEFAULT_PITCH = 0.28;
  const DEFAULT_ZOOM = 1.0;
  const MIN_ZOOM = 0.85;
  const MAX_ZOOM = 1.80;

  const state = {
    cups: 2,
    waterCups: 2.5,
    waterMl: 600,
    isBoiling: false,
    phase: 'ready',
    texture: 'Fluffy',
    targetCookProgress: 0,
    currentCookProgress: 0,
    baseRiceH: 0.26,
    baseWaterY: 0.54,
    currentRiceH: 0.26,
    currentWaterY: 0.54,
    currentWaterAlpha: 1,
    boilBlend: 0,
    steamBlend: 0,
    usingCookedTex: false,
    lastStaticGrainKey: '',
    targetYaw: DEFAULT_YAW,
    currentYaw: DEFAULT_YAW,
    targetPitch: DEFAULT_PITCH,
    currentPitch: DEFAULT_PITCH,
    targetZoom: DEFAULT_ZOOM,
    currentZoom: DEFAULT_ZOOM,
    dragging: false,
    lastPointerX: 0,
    lastPointerY: 0,
    activePointerId: null,
    activeTouches: new Map(),
    lastPinchDist: 0,
    userAdjustedCamera: false,
    inView: true,
    disposed: false,
    rafId: null,
    lastTime: performance.now(),
    lastRenderAt: 0,
    elapsed: 0
  };

  function getExpansionFactor() {
    if (state.texture === 'Firm') return 1.50;
    if (state.texture === 'Soft') return 1.72;
    return 1.62;
  }

  function computeRawTargets(calc, cups) {
    const cupFrac = clamp((cups - 1) / 9, 0, 1);
    const riceH = (0.16 + cupFrac * 0.34) * INTERIOR_SPAN;
    const riceTop = FLOOR_Y + riceH;
    const waterFrac = clamp((calc.waterMl - 200) / 3600, 0, 1);
    const waterAbove = (0.15 + waterFrac * 0.33) * INTERIOR_SPAN;
    const waterY = Math.min(MAX_INTERIOR_Y - 0.05, riceTop + waterAbove);
    return { riceH, waterY };
  }

  function computeCookedStateForProgress(p) {
    // 0.00 -> 0.20: heating & active boil (little absorption yet)
    // 0.20 -> 0.85: rapid water absorption + rice swelling & plumping
    // 0.85 -> 1.00: final steaming finish (water fully absorbed into fluffy mound)
    const absorbT = smoothstep(0.16, 0.84, p);
    const swellT = smoothstep(0.18, 0.94, p);

    const rawRiceTop = FLOOR_Y + state.baseRiceH;
    const rawWaterAbove = Math.max(0.08, state.baseWaterY - rawRiceTop);
    const expandedRiceH = Math.min(
      INTERIOR_SPAN - 0.08,
      state.baseRiceH * getExpansionFactor()
    );
    const riceH = lerp(state.baseRiceH, expandedRiceH, swellT);
    const riceTop = FLOOR_Y + riceH;

    // Free water depth shrinks smoothly from rawWaterAbove -> 0 as rice absorbs it
    const remainingWaterAbove = rawWaterAbove * (1 - absorbT);
    const waterY = Math.min(MAX_INTERIOR_Y - 0.03, riceTop + remainingWaterAbove);
    const waterAlpha = 1 - smoothstep(0.74, 0.90, p);

    return { riceH, riceTop, waterY, remainingWaterAbove, waterAlpha, absorbT, swellT };
  }

  function updateZoomUI() {
    if (zoomReadoutEl) {
      zoomReadoutEl.textContent = state.targetZoom.toFixed(1) + '×';
    }
    if (zoomInBtn) zoomInBtn.disabled = state.targetZoom >= MAX_ZOOM - 0.01;
    if (zoomOutBtn) zoomOutBtn.disabled = state.targetZoom <= MIN_ZOOM + 0.01;
    if (resetViewBtn) {
      const moved = state.userAdjustedCamera || Math.abs(state.targetZoom - DEFAULT_ZOOM) > 0.03;
      resetViewBtn.hidden = !moved;
    }
  }

  function setZoom(nextZoom) {
    state.targetZoom = clamp(Math.round(nextZoom * 20) / 20, MIN_ZOOM, MAX_ZOOM);
    updateZoomUI();
    if (isReducedMotion()) {
      state.currentZoom = state.targetZoom;
      renderOnce();
    } else {
      ensureRunning();
    }
  }

  function applyFillAndCookingVisuals(t) {
    const p = state.currentCookProgress;
    const sim = computeCookedStateForProgress(p);

    state.currentRiceH = sim.riceH;
    state.currentWaterY = sim.waterY;
    state.currentWaterAlpha = sim.waterAlpha;

    const riceH = Math.max(0.08, sim.riceH);
    const riceTop = sim.riceTop;
    const waterAboveH = Math.max(0, sim.remainingWaterAbove);

    // 1. Update inset shadow-grout backing cylinder & delicate water/rice horizon line
    const coreH = Math.max(0.05, riceH - 0.014);
    riceVolumeMesh.scale.set(1, coreH, 1);
    riceVolumeMesh.position.y = FLOOR_Y + coreH * 0.5;
    riceTopGroup.position.y = riceTop - 0.014;
    riceLineArc.position.y = riceTop;

    const whitenT = smoothstep(0.22, 0.88, p);
    const shouldUseCookedTex = whitenT > 0.52;
    if (shouldUseCookedTex !== state.usingCookedTex) {
      state.usingCookedTex = shouldUseCookedTex;
      riceSideMat.map = shouldUseCookedTex ? riceTextures.cookedTex : riceTextures.rawTex;
      riceSideMat.needsUpdate = true;
    }
    riceSideMat.color.copy(rawSideColor).lerp(cookedSideColor, whitenT);
    riceTopCapMat.color.copy(rawTopColor).lerp(cookedTopColor, whitenT);
    grainMat.color.copy(rawGrainTint).lerp(cookedGrainTint, whitenT);
    grainMat.roughness = lerp(0.30, state.texture === 'Soft' ? 0.36 : 0.55, whitenT);
    riceLineArcMat.opacity = 0.72 * (1 - smoothstep(0.62, 0.88, p));
    riceLineArc.visible = riceLineArcMat.opacity > 0.02;

    // 2. Real-scale 3D instanced grains (zero CPU matrix rebuilds when idle!)
    const plumpLen = lerp(1.0, state.texture === 'Soft' ? 1.28 : (state.texture === 'Firm' ? 1.18 : 1.24), sim.swellT);
    const plumpGirth = lerp(1.0, state.texture === 'Soft' ? 1.56 : (state.texture === 'Firm' ? 1.38 : 1.48), sim.swellT);
    const moundExtra = sim.swellT * 0.058;
    const jostleAmp = state.boilBlend * (1 - smoothstep(0.68, 0.92, p)) * 0.013;

    const staticKey =
      state.baseRiceH.toFixed(4) + '|' +
      sim.swellT.toFixed(3) + '|' +
      state.texture;
    const needsFullRebuild = staticKey !== state.lastStaticGrainKey;

    if (needsFullRebuild) {
      state.lastStaticGrainKey = staticKey;
      const rawRiceTop = FLOOR_Y + state.baseRiceH;
      const expandScale = state.baseRiceH > 0.001 ? (sim.riceH / state.baseRiceH) : 1;

      // Update cutaway front-wall grains: true grain size, GPU-culled via wallGrainsMesh.count!
      const wallCutY = rawRiceTop - 0.005;
      let activeWallCount = 0;
      for (let i = 0; i < WALL_GRAIN_COUNT; i++) {
        const m = wallMeta[i];
        if (m.rawY > wallCutY) break;
        const y = FLOOR_Y + (m.rawY - FLOOR_Y) * expandScale;
        tmpMat.compose(
          tmpPos.set(m.x, y, m.z),
          m.quat,
          tmpScale.set(m.baseLen * plumpLen, m.baseGirth * plumpGirth, m.baseGirth * plumpGirth)
        );
        wallGrainsMesh.setMatrixAt(activeWallCount, tmpMat);
        activeWallCount++;
      }
      wallGrainsMesh.count = activeWallCount;
      wallGrainsMesh.instanceMatrix.needsUpdate = true;

      // Update full top bed + front-edge crest grains
      for (let i = 0; i < TOP_GRAIN_COUNT; i++) {
        const m = topMeta[i];
        const dome = (1 - m.rFrac * m.rFrac) * moundExtra;
        const jostle = (jostleAmp > 0.0005 && m.jostles) ? Math.sin(t * 9.5 + m.phase) * jostleAmp : 0;
        tmpMat.compose(
          tmpPos.set(m.x, m.baseY + dome + jostle, m.z),
          m.quat,
          tmpScale.set(m.baseLen * plumpLen, m.baseGirth * plumpGirth, m.baseGirth * plumpGirth)
        );
        topGrainsMesh.setMatrixAt(i, tmpMat);
      }
      topGrainsMesh.instanceMatrix.needsUpdate = true;
    } else if (jostleAmp > 0.0005) {
      // During steady simmer, only jostle the subset of upper surface kernels (~300-450 grains)
      for (let i = 0; i < TOP_GRAIN_COUNT; i++) {
        const m = topMeta[i];
        if (!m.jostles) continue;
        const dome = (1 - m.rFrac * m.rFrac) * moundExtra;
        const jostle = Math.sin(t * 9.5 + m.phase) * jostleAmp;
        tmpMat.compose(
          tmpPos.set(m.x, m.baseY + dome + jostle, m.z),
          m.quat,
          tmpScale.set(m.baseLen * plumpLen, m.baseGirth * plumpGirth, m.baseGirth * plumpGirth)
        );
        topGrainsMesh.setMatrixAt(i, tmpMat);
      }
      topGrainsMesh.instanceMatrix.needsUpdate = true;
    }

    // 3. Water Column & Surface (visibly drops, turns gently starchy while boiling, then disappears once absorbed!)
    const showWater = sim.waterAlpha > 0.02 && waterAboveH > 0.008;
    waterVolumeMesh.visible = showWater;
    waterSurfaceMesh.visible = showWater;
    waterMeniscusArc.visible = showWater;

    if (showWater) {
      const starchT = smoothstep(0.10, 0.65, p);
      waterSideMat.color.copy(freshWaterSideColor).lerp(starchyWaterSideColor, starchT);
      waterTopMat.color.copy(freshWaterTopColor).lerp(starchyWaterTopColor, starchT);
      waterSideMat.opacity = 0.52 * sim.waterAlpha;
      waterTopMat.opacity = lerp(0.36, 0.54, starchT) * sim.waterAlpha;
      waterMeniscusMat.opacity = sim.waterAlpha;

      waterVolumeMesh.scale.set(1, Math.max(0.01, waterAboveH), 1);
      waterVolumeMesh.position.y = riceTop + waterAboveH * 0.5;
      waterSurfaceMesh.position.y = sim.waterY;
      waterMeniscusArc.position.y = sim.waterY;

      // Frothy boiling starch ring appears during rolling boil and melts away as water absorbs
      const foamEnergy = state.boilBlend * smoothstep(0.08, 0.34, p) * (1 - smoothstep(0.68, 0.86, p));
      starchFoamMesh.visible = foamEnergy > 0.03;
      if (starchFoamMesh.visible) {
        starchFoamMesh.position.y = sim.waterY + 0.008;
        const pulse = 1 + Math.sin(t * 7.2) * 0.012;
        starchFoamMesh.scale.set(pulse, 0.65 + foamEnergy * 0.45, pulse);
        starchFoamMat.opacity = 0.68 * foamEnergy;
      }
    } else {
      starchFoamMesh.visible = false;
    }

    // 4. Burner heat glow under pot while actively simmering/steaming
    const heatIntensity = state.boilBlend * (1 - smoothstep(0.84, 1.0, p));
    burnerMat.opacity = heatIntensity * (0.72 + Math.sin(t * 7.5) * 0.08);

    // 5. Dynamic callout pill copy reflecting live absorption & cooking progress!
    if (waterMainEl && waterSubEl && waterBadgeEl && riceTextEl) {
      if (p < 0.05 && state.phase === 'ready') {
        waterBadgeEl.classList.remove('is-absorbed');
        waterMainEl.textContent = state.waterCups + ' cups water';
        waterSubEl.textContent = state.waterMl + ' ml';
        riceTextEl.textContent = state.cups + (state.cups === 1 ? ' cup dry rice' : ' cups dry rice');
      } else if (p < 0.85) {
        waterBadgeEl.classList.remove('is-absorbed');
        const remCups = Math.max(0.1, Number((state.waterCups * (1 - sim.absorbT)).toFixed(1)));
        const remMl = Math.max(10, Math.round(state.waterMl * (1 - sim.absorbT)));
        waterMainEl.textContent = 'Absorbing · ' + remCups + 'c left';
        waterSubEl.textContent = remMl + ' ml remaining';
        const pctPlump = Math.round(sim.swellT * 100);
        riceTextEl.textContent = 'Plumping rice · ' + pctPlump + '%';
      } else {
        waterBadgeEl.classList.add('is-absorbed');
        waterMainEl.textContent = 'Water absorbed';
        waterSubEl.textContent = state.waterMl + ' ml steamed in';
        riceTextEl.textContent = state.texture + ' cooked rice';
      }
    }
  }

  const tmpWaterAnchor = new THREE.Vector3();
  const tmpRiceAnchor = new THREE.Vector3();

  function updateProjectedCallouts() {
    const width = stageEl.clientWidth;
    const height = stageEl.clientHeight;
    if (width <= 0 || height <= 0) return;

    const riceMidY = FLOOR_Y + state.currentRiceH * 0.54;
    const anchorR = OUTER_R + 0.015;
    const anchorX = Math.sin(HALF_CUT) * anchorR;
    const anchorZ = Math.cos(HALF_CUT) * anchorR;

    potGroup.updateMatrixWorld(true);

    const waterAnchorY = state.currentWaterAlpha > 0.05
      ? state.currentWaterY
      : (FLOOR_Y + state.currentRiceH + 0.08);

    tmpWaterAnchor.set(anchorX, waterAnchorY, anchorZ).applyMatrix4(potGroup.matrixWorld).project(camera);
    tmpRiceAnchor.set(anchorX, riceMidY, anchorZ).applyMatrix4(potGroup.matrixWorld).project(camera);

    const wx = (tmpWaterAnchor.x * 0.5 + 0.5) * width;
    const wy = (-tmpWaterAnchor.y * 0.5 + 0.5) * height;
    const rx = (tmpRiceAnchor.x * 0.5 + 0.5) * width;
    const ry = (-tmpRiceAnchor.y * 0.5 + 0.5) * height;

    const badgeRightEdge = width - (isCompact ? 10 : 12);
    const waterW = waterBadgeEl.offsetWidth || 134;
    const riceW = riceBadgeEl.offsetWidth || 124;
    const maxBadgeW = Math.max(waterW, riceW);
    const sharedRightX = clamp(Math.max(wx + 18, badgeRightEdge - maxBadgeW), 10, width - maxBadgeW - 8);
    const waterBadgeX = clamp(sharedRightX, 10, width - waterW - 8);
    const riceBadgeX = clamp(sharedRightX, 10, width - riceW - 8);

    const clampedWaterY = clamp(wy, 54, height - 92);
    const clampedRiceY = clamp(Math.max(ry, clampedWaterY + 40), 94, height - 44);

    waterBadgeEl.style.transform = 'translate3d(' + Math.round(waterBadgeX) + 'px, ' + Math.round(clampedWaterY - 22) + 'px, 0)';
    riceBadgeEl.style.transform = 'translate3d(' + Math.round(riceBadgeX) + 'px, ' + Math.round(clampedRiceY - 14) + 'px, 0)';

    leaderSvg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);
    const showWaterLeader = state.currentWaterAlpha > 0.08;
    waterDotEl.style.opacity = showWaterLeader ? '1' : '0.35';
    waterLineEl.style.opacity = showWaterLeader ? '1' : '0.35';

    waterDotEl.setAttribute('cx', wx.toFixed(1));
    waterDotEl.setAttribute('cy', wy.toFixed(1));
    waterLineEl.setAttribute('x1', wx.toFixed(1));
    waterLineEl.setAttribute('y1', wy.toFixed(1));
    waterLineEl.setAttribute('x2', (waterBadgeX - 4).toFixed(1));
    waterLineEl.setAttribute('y2', clampedWaterY.toFixed(1));

    riceDotEl.setAttribute('cx', rx.toFixed(1));
    riceDotEl.setAttribute('cy', ry.toFixed(1));
    riceLineEl.setAttribute('x1', rx.toFixed(1));
    riceLineEl.setAttribute('y1', ry.toFixed(1));
    riceLineEl.setAttribute('x2', (riceBadgeX - 4).toFixed(1));
    riceLineEl.setAttribute('y2', clampedRiceY.toFixed(1));
  }

  function updateCameraPosition() {
    const width = stageEl.clientWidth || 400;
    const height = stageEl.clientHeight || 300;
    const aspect = width / Math.max(1, height);

    // Balanced closer studio framing: full pot + both handles cleanly framed, room for callouts & hint bar below!
    const isNarrow = aspect < 1.12;
    const baseDist = isNarrow ? 6.0 : (isCompact ? 5.25 : 5.15);
    const dist = baseDist / state.currentZoom;
    const zoomFrac = clamp((state.currentZoom - 1) / 0.8, 0, 1);
    const lookX = (isNarrow ? 0.24 : 0.21) * lerp(1.0, 0.24, zoomFrac);
    const lookY = lerp(isNarrow ? 0.78 : 0.73, 0.66, zoomFrac);

    const pitch = state.currentPitch;
    camera.position.set(
      lookX,
      lookY + Math.sin(pitch) * dist,
      Math.cos(pitch) * dist
    );
    camera.lookAt(lookX, lookY, 0);
    potGroup.rotation.y = state.currentYaw;
  }

  function updateWaterRipples(t) {
    if (!waterSurfaceMesh.visible) return;
    const pos = waterDiscGeo.attributes.position;
    const amp = 0.006 + state.boilBlend * 0.028;
    const speed = 1.9 + state.boilBlend * 5.2;
    for (let i = 0; i < pos.count; i++) {
      const bx = waterBasePos[i * 3];
      const bz = waterBasePos[i * 3 + 2];
      const dist = Math.hypot(bx, bz);
      const edgeFade = 1 - Math.pow(clamp(dist / (INNER_R - 0.008), 0, 1), 2.4);
      const wave =
        Math.sin(dist * 10.5 - t * speed) * 0.6 +
        Math.cos(bx * 5.4 + bz * 5.0 + t * (speed * 0.88)) * 0.4;
      pos.setY(i, wave * amp * edgeFade);
    }
    pos.needsUpdate = true;
    waterDiscGeo.computeVertexNormals();
  }

  function updateBubblesAndSteam(dt, t) {
    const p = state.currentCookProgress;
    const waterBubbleEnergy = state.boilBlend * (1 - smoothstep(0.65, 0.88, p));
    const showBubbles = waterBubbleEnergy > 0.02;
    bubblesMesh.visible = showBubbles;

    const riceTop = FLOOR_Y + state.currentRiceH;
    const span = Math.max(0.05, state.currentWaterY - riceTop - 0.02);

    if (showBubbles) {
      bubbleMat.opacity = 0.80 * waterBubbleEnergy;
      for (let i = 0; i < BUBBLE_COUNT; i++) {
        const b = bubblesData[i];
        b.phase = (b.phase + dt * b.speed) % 1;
        const y = riceTop + 0.015 + b.phase * span;
        const wob = Math.sin(t * 5.6 + b.wobble) * 0.032;
        const sc = b.size * (0.62 + b.phase * 0.78) * waterBubbleEnergy;
        dummy.position.set(b.x + wob, y, b.z + Math.cos(t * 4.4 + b.wobble) * 0.028);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(sc, sc, sc);
        dummy.updateMatrix();
        bubblesMesh.setMatrixAt(i, dummy.matrix);
      }
      bubblesMesh.instanceMatrix.needsUpdate = true;
    }

    // Lush steam during boiling AND gentle warm aromatic steam wisps while freshly cooked!
    const steamTarget = state.isBoiling ? 1.0 : (state.phase === 'cooked' ? 0.48 : 0);
    state.steamBlend += (steamTarget - state.steamBlend) * (1 - Math.exp(-4.5 * dt));
    const showSteam = state.steamBlend > 0.02;
    const steamOriginY = Math.max(riceTop, state.currentWaterY) + 0.08;

    for (let i = 0; i < STEAM_COUNT; i++) {
      const sp = steamSprites[i];
      const d = sp.userData;
      if (!showSteam) {
        sp.material.opacity = 0;
        continue;
      }
      d.phase = (d.phase + dt * d.speed) % 1;
      const life = d.phase;
      const fade = Math.sin(life * Math.PI);
      sp.position.set(
        d.baseX + d.driftX * life + Math.sin(t * 1.4 + i) * 0.06,
        steamOriginY + life * 1.25,
        d.baseZ + d.driftZ * life
      );
      const sc = d.baseScale * (0.58 + life * 1.15);
      sp.scale.set(sc, sc, 1);
      sp.material.opacity = fade * 0.46 * state.steamBlend;
    }
  }

  function resize() {
    const width = stageEl.clientWidth;
    const height = stageEl.clientHeight;
    if (width <= 0 || height <= 0) return;
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
    updateCameraPosition();
    renderer.render(scene, camera);
    updateProjectedCallouts();
  }

  function renderOnce() {
    if (state.disposed) return;
    applyFillAndCookingVisuals(state.elapsed);
    updateCameraPosition();
    renderer.render(scene, camera);
    updateProjectedCallouts();
  }

  function tick(now) {
    if (state.disposed) return;
    state.rafId = null;

    if (!state.inView || document.hidden) return;

    // Run uncapped 60fps during active interaction/cooking/transitions; throttle subtle ambient idle shimmer to ~30fps
    const isActiveMotion =
      state.dragging ||
      state.isBoiling ||
      Math.abs(state.targetCookProgress - state.currentCookProgress) > 0.002 ||
      Math.abs(state.targetYaw - state.currentYaw) > 0.002 ||
      Math.abs(state.targetPitch - state.currentPitch) > 0.002 ||
      Math.abs(state.targetZoom - state.currentZoom) > 0.002 ||
      state.boilBlend > 0.02 ||
      state.steamBlend > 0.02;

    if (!isActiveMotion && state.lastRenderAt && (now - state.lastRenderAt) < 31) {
      if (!isReducedMotion()) {
        state.rafId = requestAnimationFrame(tick);
      }
      return;
    }
    state.lastRenderAt = now;

    const dt = Math.min(0.05, Math.max(0.001, (now - state.lastTime) / 1000));
    state.lastTime = now;
    state.elapsed += dt;

    const lerpRate = 1 - Math.exp(-8.5 * dt);
    state.currentCookProgress += (state.targetCookProgress - state.currentCookProgress) * (1 - Math.exp(-6.5 * dt));
    state.currentYaw += (state.targetYaw - state.currentYaw) * lerpRate;
    state.currentPitch += (state.targetPitch - state.currentPitch) * lerpRate;
    state.currentZoom += (state.targetZoom - state.currentZoom) * lerpRate;
    state.boilBlend += ((state.isBoiling ? 1 : 0) - state.boilBlend) * (1 - Math.exp(-5.5 * dt));

    const idleSway = (!state.dragging && !state.userAdjustedCamera)
      ? Math.sin(state.elapsed * 0.7) * 0.04
      : 0;

    applyFillAndCookingVisuals(state.elapsed);
    updateWaterRipples(state.elapsed);
    updateBubblesAndSteam(dt, state.elapsed);
    updateCameraPosition();
    potGroup.rotation.y = state.currentYaw + idleSway;

    renderer.render(scene, camera);
    updateProjectedCallouts();

    if (!isReducedMotion()) {
      state.rafId = requestAnimationFrame(tick);
    }
  }

  function ensureRunning() {
    if (state.disposed) return;
    if (isReducedMotion()) {
      state.currentCookProgress = state.targetCookProgress;
      state.currentYaw = state.targetYaw;
      state.currentPitch = state.targetPitch;
      state.currentZoom = state.targetZoom;
      state.boilBlend = state.isBoiling ? 1 : 0;
      state.steamBlend = state.isBoiling ? 1 : (state.phase === 'cooked' ? 0.45 : 0);
      applyFillAndCookingVisuals(0.5);
      updateBubblesAndSteam(0.016, 0.5);
      renderOnce();
      return;
    }
    if (!state.rafId && state.inView && !document.hidden) {
      state.lastTime = performance.now();
      state.rafId = requestAnimationFrame(tick);
    }
  }

  // Smooth damped pointer drag-to-rotate + two-finger pinch-to-zoom on mobile
  stageEl.addEventListener('pointerdown', (e) => {
    if (e.target && e.target.closest && e.target.closest('button')) return;
    state.activeTouches.set(e.pointerId, { x: e.clientX, y: e.clientY });

    if (state.activeTouches.size === 2) {
      const pts = Array.from(state.activeTouches.values());
      state.lastPinchDist = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
      state.dragging = false;
      return;
    }

    state.dragging = true;
    state.activePointerId = e.pointerId;
    state.lastPointerX = e.clientX;
    state.lastPointerY = e.clientY;
    stageEl.classList.add('is-dragging');
    if (typeof stageEl.setPointerCapture === 'function') {
      try { stageEl.setPointerCapture(e.pointerId); } catch (err) {}
    }
  });

  stageEl.addEventListener('pointermove', (e) => {
    if (state.activeTouches.has(e.pointerId)) {
      state.activeTouches.set(e.pointerId, { x: e.clientX, y: e.clientY });
    }

    if (state.activeTouches.size === 2) {
      const pts = Array.from(state.activeTouches.values());
      const dist = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
      if (state.lastPinchDist > 0) {
        const delta = (dist - state.lastPinchDist) * 0.0045;
        setZoom(state.targetZoom + delta);
      }
      state.lastPinchDist = dist;
      return;
    }

    if (!state.dragging || e.pointerId !== state.activePointerId) return;
    const dx = e.clientX - state.lastPointerX;
    const dy = e.clientY - state.lastPointerY;
    state.lastPointerX = e.clientX;
    state.lastPointerY = e.clientY;

    state.targetYaw = clamp(state.targetYaw + dx * 0.0085, -0.78, 0.72);
    state.targetPitch = clamp(state.targetPitch + dy * 0.005, 0.14, 0.62);
    state.userAdjustedCamera = true;
    updateZoomUI();

    if (isReducedMotion()) {
      state.currentYaw = state.targetYaw;
      state.currentPitch = state.targetPitch;
      renderOnce();
    } else {
      ensureRunning();
    }
  });

  function stopDrag(e) {
    if (e) state.activeTouches.delete(e.pointerId);
    if (state.activeTouches.size < 2) state.lastPinchDist = 0;
    if (!state.dragging) return;
    state.dragging = false;
    stageEl.classList.remove('is-dragging');
    if (e && state.activePointerId !== null && typeof stageEl.releasePointerCapture === 'function') {
      try {
        if (stageEl.hasPointerCapture && stageEl.hasPointerCapture(state.activePointerId)) {
          stageEl.releasePointerCapture(state.activePointerId);
        }
      } catch (err) {}
    }
    state.activePointerId = null;
  }

  stageEl.addEventListener('pointerup', stopDrag);
  stageEl.addEventListener('pointercancel', stopDrag);
  stageEl.addEventListener('lostpointercapture', stopDrag);

  // Double-click / double-tap canvas toggles close-up inspection zoom!
  stageEl.addEventListener('dblclick', (e) => {
    if (e.target && e.target.closest && e.target.closest('button')) return;
    if (typeof window.playClick === 'function') window.playClick();
    setZoom(state.targetZoom < 1.25 ? 1.45 : DEFAULT_ZOOM);
  });

  if (zoomInBtn) {
    zoomInBtn.addEventListener('click', () => {
      if (typeof window.playClick === 'function') window.playClick();
      setZoom(state.targetZoom + 0.2);
    });
  }

  if (zoomOutBtn) {
    zoomOutBtn.addEventListener('click', () => {
      if (typeof window.playClick === 'function') window.playClick();
      setZoom(state.targetZoom - 0.2);
    });
  }

  if (resetViewBtn) {
    resetViewBtn.addEventListener('click', () => {
      if (typeof window.playClick === 'function') window.playClick();
      state.targetYaw = DEFAULT_YAW;
      state.targetPitch = DEFAULT_PITCH;
      state.targetZoom = DEFAULT_ZOOM;
      state.userAdjustedCamera = false;
      updateZoomUI();
      if (isReducedMotion()) {
        state.currentYaw = DEFAULT_YAW;
        state.currentPitch = DEFAULT_PITCH;
        state.currentZoom = DEFAULT_ZOOM;
        renderOnce();
      } else {
        ensureRunning();
      }
    });
  }

  const resizeObserver = ('ResizeObserver' in window)
    ? new ResizeObserver(() => resize())
    : null;
  if (resizeObserver) resizeObserver.observe(stageEl);

  const intersectionObserver = ('IntersectionObserver' in window)
    ? new IntersectionObserver((entries) => {
        for (let i = 0; i < entries.length; i++) {
          state.inView = entries[i].isIntersecting;
          if (state.inView) {
            ensureRunning();
          } else if (state.rafId) {
            cancelAnimationFrame(state.rafId);
            state.rafId = null;
          }
        }
      }, { threshold: 0.05 })
    : null;
  if (intersectionObserver) intersectionObserver.observe(stageEl);

  const onVisibility = () => {
    if (document.hidden && state.rafId) {
      cancelAnimationFrame(state.rafId);
      state.rafId = null;
    } else if (!document.hidden && state.inView) {
      ensureRunning();
    }
  };
  document.addEventListener('visibilitychange', onVisibility);

  function update(calc, cups, cookArg) {
    const opts = normalizeCookOptions(cookArg);
    state.cups = cups;
    state.waterCups = calc.waterCups;
    state.waterMl = calc.waterMl;
    state.isBoiling = opts.isBoiling;
    state.phase = opts.phase;
    state.texture = opts.texture;
    state.targetCookProgress = opts.cookProgress;

    const rawTargets = computeRawTargets(calc, cups);
    state.baseRiceH = rawTargets.riceH;
    state.baseWaterY = rawTargets.waterY;

    // Snap immediately when resetting to ready so user sees fresh dry rice + water cleanly
    if (opts.phase === 'ready' && opts.cookProgress === 0) {
      state.currentCookProgress = 0;
    }

    canvas.setAttribute(
      'aria-label',
      opts.phase === 'cooked'
        ? ('Interactive 3D rice pot showing cooked ' + opts.texture.toLowerCase() + ' rice with ' + calc.waterMl + ' ml water fully absorbed')
        : ('Interactive 3D rice pot with ' + cups + (cups === 1 ? ' cup' : ' cups') +
          ' rice and ' + calc.waterCups + ' cups (' + calc.waterMl + ' ml) water' +
          (state.isBoiling ? ', simmering and absorbing water' : ''))
    );

    updateZoomUI();
    ensureRunning();
  }

  function dispose() {
    if (state.disposed) return;
    state.disposed = true;
    if (state.rafId) {
      cancelAnimationFrame(state.rafId);
      state.rafId = null;
    }
    if (resizeObserver) resizeObserver.disconnect();
    if (intersectionObserver) intersectionObserver.disconnect();
    document.removeEventListener('visibilitychange', onVisibility);

    scene.traverse((obj) => {
      if (obj.geometry) obj.geometry.dispose();
      if (obj.material) {
        if (Array.isArray(obj.material)) {
          obj.material.forEach((m) => m.dispose());
        } else {
          obj.material.dispose();
        }
      }
    });
    riceTextures.rawTex.dispose();
    riceTextures.cookedTex.dispose();
    shadowTex.dispose();
    burnerTex.dispose();
    glassTex.dispose();
    steamTex.dispose();
    envRT.dispose();
    renderer.dispose();
  }

  resize();
  updateZoomUI();
  ensureRunning();

  return { update, dispose };
}

const Pot3DStudio = {
  isSupported: isWebGLSupported,

  render(container, calc, cups, cookArg) {
    if (!container || !isWebGLSupported()) return false;
    try {
      let inst = instances.get(container);
      if (!inst || !container.querySelector('.pot3d-canvas')) {
        if (inst) inst.dispose();
        inst = createPot3DInstance(container);
        instances.set(container, inst);
      }
      inst.update(calc, cups, cookArg);
      return true;
    } catch (e) {
      return false;
    }
  },

  dispose(container) {
    if (!container) return;
    const inst = instances.get(container);
    if (inst) {
      inst.dispose();
      instances.delete(container);
    }
  }
};

window.Pot3DStudio = Pot3DStudio;

document.querySelectorAll('[data-pot3d-pending="1"]').forEach((el) => {
  const pending = el._pendingPot3D;
  el.removeAttribute('data-pot3d-pending');
  if (pending && el.isConnected) {
    Pot3DStudio.render(el, pending.calc, pending.cups, pending.cookArg);
  }
});
