/* Jhosz Rice Mill — Interactive 3D WebGL Enameled Cutaway Cooking Pot (Three.js) */
import * as THREE from '../vendor/three-pot.esm.js';

const HALF_CUT = (40 * Math.PI) / 180; // 80-deg crystal cutaway showcasing rich Deep Paddy Green enamel cheeks
const OUTER_R = 1.04;
const INNER_R = 0.94;
const FLOOR_Y = 0.145;
const MAX_INTERIOR_Y = 1.50;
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
    new THREE.MeshBasicMaterial({ color: '#ddece5', side: THREE.DoubleSide })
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

/* Procedural packed rice-kernel side texture for cutaway cross-section */
function createRiceWallTextures() {
  const w = 512;
  const h = 256;

  const colCanvas = document.createElement('canvas');
  colCanvas.width = w;
  colCanvas.height = h;
  const cCtx = colCanvas.getContext('2d');

  const bumpCanvas = document.createElement('canvas');
  bumpCanvas.width = w;
  bumpCanvas.height = h;
  const bCtx = bumpCanvas.getContext('2d');

  cCtx.fillStyle = '#d4c19c';
  cCtx.fillRect(0, 0, w, h);
  bCtx.fillStyle = '#484848';
  bCtx.fillRect(0, 0, w, h);

  let seed = 41297;
  const rand = () => {
    seed = (seed * 1664525 + 1013904223) >>> 0;
    return seed / 4294967296;
  };

  const tones = ['#fffdf7', '#fbf5e7', '#f4ead2', '#fffef9', '#ede0c2'];
  for (let i = 0; i < 620; i++) {
    const x = rand() * w;
    const y = rand() * h;
    const rx = 6.5 + rand() * 4.5;
    const ry = 2.6 + rand() * 1.4;
    const angle = (rand() - 0.5) * 1.1;
    const tone = tones[Math.floor(rand() * tones.length)];

    cCtx.save();
    cCtx.translate(x, y);
    cCtx.rotate(angle);
    cCtx.fillStyle = 'rgba(132, 112, 78, 0.24)';
    cCtx.beginPath();
    cCtx.ellipse(0.9, 1.1, rx, ry, 0, 0, Math.PI * 2);
    cCtx.fill();

    cCtx.fillStyle = tone;
    cCtx.beginPath();
    cCtx.ellipse(0, 0, rx, ry, 0, 0, Math.PI * 2);
    cCtx.fill();

    cCtx.fillStyle = 'rgba(255,255,255,0.55)';
    cCtx.beginPath();
    cCtx.ellipse(-rx * 0.22, -ry * 0.25, rx * 0.45, ry * 0.32, 0, 0, Math.PI * 2);
    cCtx.fill();
    cCtx.restore();

    bCtx.save();
    bCtx.translate(x, y);
    bCtx.rotate(angle);
    bCtx.fillStyle = '#dcdcdc';
    bCtx.beginPath();
    bCtx.ellipse(0, 0, rx, ry, 0, 0, Math.PI * 2);
    bCtx.fill();
    bCtx.restore();
  }

  const colorTex = new THREE.CanvasTexture(colCanvas);
  colorTex.colorSpace = THREE.SRGBColorSpace;
  colorTex.wrapS = THREE.RepeatWrapping;
  colorTex.wrapT = THREE.RepeatWrapping;
  colorTex.repeat.set(2, 1);

  const bumpTex = new THREE.CanvasTexture(bumpCanvas);
  bumpTex.wrapS = THREE.RepeatWrapping;
  bumpTex.wrapT = THREE.RepeatWrapping;
  bumpTex.repeat.set(2, 1);

  return { colorTex, bumpTex };
}

/* Soft studio floor contact shadow */
function createShadowTexture() {
  const canvas = document.createElement('canvas');
  canvas.width = 256;
  canvas.height = 256;
  const ctx = canvas.getContext('2d');
  const grad = ctx.createRadialGradient(128, 128, 14, 128, 128, 120);
  grad.addColorStop(0, 'rgba(20, 36, 29, 0.30)');
  grad.addColorStop(0.55, 'rgba(20, 36, 29, 0.14)');
  grad.addColorStop(0.82, 'rgba(20, 36, 29, 0.04)');
  grad.addColorStop(1, 'rgba(20, 36, 29, 0)');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, 256, 256);
  return new THREE.CanvasTexture(canvas);
}

/* Etched glass specular highlights + subtle cup gauge tick marks */
function createGlassGaugeTexture() {
  const canvas = document.createElement('canvas');
  canvas.width = 512;
  canvas.height = 512;
  const ctx = canvas.getContext('2d');
  ctx.clearRect(0, 0, 512, 512);

  // Subtle curved studio reflection bands along left & right edges of glass
  const leftGlint = ctx.createLinearGradient(16, 0, 88, 0);
  leftGlint.addColorStop(0, 'rgba(255,255,255,0)');
  leftGlint.addColorStop(0.42, 'rgba(255,255,255,0.34)');
  leftGlint.addColorStop(0.68, 'rgba(255,255,255,0.10)');
  leftGlint.addColorStop(1, 'rgba(255,255,255,0)');
  ctx.fillStyle = leftGlint;
  ctx.fillRect(16, 18, 72, 476);

  const rightGlint = ctx.createLinearGradient(420, 0, 488, 0);
  rightGlint.addColorStop(0, 'rgba(255,255,255,0)');
  rightGlint.addColorStop(0.55, 'rgba(255,255,255,0.22)');
  rightGlint.addColorStop(1, 'rgba(255,255,255,0)');
  ctx.fillStyle = rightGlint;
  ctx.fillRect(420, 26, 68, 460);

  // Etched calibration ticks along left side of cutaway window
  ctx.strokeStyle = 'rgba(255, 252, 244, 0.65)';
  ctx.fillStyle = 'rgba(31, 78, 61, 0.52)';
  ctx.font = '600 18px sans-serif';
  ctx.lineWidth = 2;
  const ticks = [
    { y: 420, label: '2' },
    { y: 342, label: '4' },
    { y: 264, label: '6' },
    { y: 186, label: '8' },
    { y: 108, label: '10' }
  ];
  for (let i = 0; i < ticks.length; i++) {
    const t = ticks[i];
    ctx.beginPath();
    ctx.moveTo(46, t.y);
    ctx.lineTo(74, t.y);
    ctx.stroke();
    ctx.fillText(t.label, 82, t.y + 6);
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
  grad.addColorStop(0, 'rgba(255, 253, 248, 0.68)');
  grad.addColorStop(0.45, 'rgba(246, 249, 246, 0.34)');
  grad.addColorStop(0.8, 'rgba(240, 246, 242, 0.08)');
  grad.addColorStop(1, 'rgba(240, 246, 242, 0)');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, 128, 128);
  const tex = new THREE.CanvasTexture(canvas);
  tex.colorSpace = THREE.SRGBColorSpace;
  return tex;
}

/* Custom polar-subdivided circular water disc so vertices ripple smoothly in 3D */
function createWaterDiscGeometry(radius, radialSegs, angularSegs) {
  const geo = new THREE.CircleGeometry(radius, angularSegs);
  geo.dispose();

  const positions = [];
  const uvs = [];
  const indices = [];

  // Center vertex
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
  // Center fan
  for (let a = 0; a < angularSegs; a++) {
    indices.push(0, 1 + a, 1 + a + 1);
  }
  // Concentric rings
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

/* Build sculpted ergonomic brass/gold side handle + mounting flanges */
function createHandleAssembly(sideSign, goldMat) {
  const group = new THREE.Group();
  const curve = new THREE.CatmullRomCurve3([
    new THREE.Vector3(sideSign * (OUTER_R - 0.03), 1.38, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R + 0.23), 1.44, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R + 0.27), 1.29, -0.05),
    new THREE.Vector3(sideSign * (OUTER_R + 0.20), 1.15, -0.05),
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

/* Main 3D Pot Scene Controller bound to a DOM container */
function createPot3DInstance(container) {
  const isCompact = container.id === 'prod-mini-pot-holder';

  container.classList.add('pot3d-mounted');
  container.innerHTML =
    '<div class="pot3d-stage' + (isCompact ? ' pot3d-stage-compact' : '') + '">' +
      '<canvas class="pot3d-canvas" role="img" aria-label="Interactive 3D rice cooking pot preview"></canvas>' +
      '<svg class="pot3d-leaders" aria-hidden="true" focusable="false">' +
        '<line class="pot3d-water-line" x1="0" y1="0" x2="0" y2="0"/>' +
        '<circle class="pot3d-water-dot" cx="0" cy="0" r="3.5"/>' +
        '<line class="pot3d-rice-line" x1="0" y1="0" x2="0" y2="0"/>' +
        '<circle class="pot3d-rice-dot" cx="0" cy="0" r="3.2"/>' +
      '</svg>' +
      '<div class="pot3d-callout pot3d-callout-water">' +
        '<strong class="pot3d-callout-water-main">2.5 cups water</strong>' +
        '<span class="pot3d-callout-water-sub">600 ml</span>' +
      '</div>' +
      '<div class="pot3d-callout pot3d-callout-rice">' +
        '<span class="pot3d-callout-rice-text">2 cups rice</span>' +
      '</div>' +
      '<div class="pot3d-hint-bar">' +
        '<span class="pot3d-drag-hint">' +
          '<svg width="13" height="13" viewBox="0 0 16 16" fill="none" aria-hidden="true">' +
            '<path d="M2.5 8a5.5 5.5 0 0 1 9.4-3.8M13.5 8a5.5 5.5 0 0 1-9.4 3.8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>' +
            '<path d="M11.6 2.2v2.4H9.2M4.4 13.8v-2.4h2.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>' +
          '</svg>' +
          '<span>Drag to rotate 3D</span>' +
        '</span>' +
        '<button type="button" class="pot3d-reset-view-btn" hidden aria-label="Reset 3D camera view">Reset view</button>' +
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
  const resetViewBtn = container.querySelector('.pot3d-reset-view-btn');

  const renderer = new THREE.WebGLRenderer({
    canvas,
    antialias: true,
    alpha: true,
    powerPreference: 'high-performance'
  });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;

  const scene = new THREE.Scene();
  const envRT = createStudioEnvironment(renderer);
  scene.environment = envRT.texture;

  const camera = new THREE.PerspectiveCamera(31, 4 / 3, 0.1, 30);

  // Studio 3-point warm lighting
  const hemiLight = new THREE.HemisphereLight('#fffcf4', '#d8cfbe', 0.9);
  scene.add(hemiLight);

  const keyLight = new THREE.DirectionalLight('#fff8eb', 1.45);
  keyLight.position.set(-3.6, 5.2, 4.4);
  scene.add(keyLight);

  const fillLight = new THREE.DirectionalLight('#d6ebe1', 0.65);
  fillLight.position.set(4.2, 2.8, 2.6);
  scene.add(fillLight);

  const rimLight = new THREE.PointLight('#f3cf7a', 1.4, 12);
  rimLight.position.set(2.2, 3.0, -3.6);
  scene.add(rimLight);

  // Root pot group (rotated smoothly by user drag)
  const potGroup = new THREE.Group();
  scene.add(potGroup);

  // Ground soft shadow
  const shadowTex = createShadowTexture();
  const shadowMesh = new THREE.Mesh(
    new THREE.PlaneGeometry(3.15, 3.15),
    new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, depthWrite: false })
  );
  shadowMesh.rotation.x = -Math.PI / 2;
  shadowMesh.position.y = 0.004;
  scene.add(shadowMesh);

  // Materials
  const enamelOuterMat = new THREE.MeshPhysicalMaterial({
    color: '#174333',
    roughness: 0.22,
    metalness: 0.08,
    clearcoat: 1.0,
    clearcoatRoughness: 0.12,
    reflectivity: 0.9
  });

  const enamelInnerMat = new THREE.MeshStandardMaterial({
    color: '#e1d8c7',
    roughness: 0.52,
    metalness: 0.02,
    side: THREE.BackSide
  });

  const goldMat = new THREE.MeshStandardMaterial({
    color: '#d4a644',
    metalness: 0.86,
    roughness: 0.2
  });

  const cutWallCapMat = new THREE.MeshStandardMaterial({
    color: '#163529',
    metalness: 0.35,
    roughness: 0.42
  });

  // 1. Sculpted Outer Enameled Pot Body (252 deg around back/sides, open 108 deg front)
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

  // Solid base underside disc (spans full 360 deg so cutaway floor has real base support)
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

  // 2. Luminous Warm Ivory Ceramic Interior Wall + Floor
  const innerProfile = [
    new THREE.Vector2(INNER_R, 0.145),
    new THREE.Vector2(INNER_R, 1.59)
  ];
  const innerGeo = new THREE.LatheGeometry(innerProfile, 48, HALF_CUT, Math.PI * 2 - HALF_CUT * 2);
  const innerWall = new THREE.Mesh(innerGeo, enamelInnerMat);
  potGroup.add(innerWall);

  const innerFloor = new THREE.Mesh(
    new THREE.CircleGeometry(INNER_R + 0.005, 48),
    new THREE.MeshStandardMaterial({ color: '#e9e2d2', roughness: 0.55, metalness: 0.02 })
  );
  innerFloor.rotation.x = -Math.PI / 2;
  innerFloor.position.y = FLOOR_Y;
  potGroup.add(innerFloor);

  // 3. Thick Cross-Section Vertical Wall Caps + Gold Trim Strips along Cutaway Edges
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

  // 4. Brushed Palay Gold Rolled Rim, Base Accent Ring & Sculpted Side Handles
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

  // 5. 3D Rice Bed Volume + 220 Sculpted Instanced Top Rice Kernels
  const riceTextures = createRiceWallTextures();
  const riceSideMat = new THREE.MeshStandardMaterial({
    map: riceTextures.colorTex,
    bumpMap: riceTextures.bumpTex,
    bumpScale: 0.025,
    roughness: 0.72,
    metalness: 0.02
  });
  const riceTopCapMat = new THREE.MeshStandardMaterial({
    color: '#f2e8d2',
    roughness: 0.78,
    metalness: 0.01
  });

  const riceCylinderGeo = new THREE.CylinderGeometry(INNER_R - 0.012, INNER_R - 0.012, 1, 52, 1, false);
  const riceVolumeMesh = new THREE.Mesh(riceCylinderGeo, [riceSideMat, riceTopCapMat, riceTopCapMat]);
  potGroup.add(riceVolumeMesh);

  const riceTopGroup = new THREE.Group();
  potGroup.add(riceTopGroup);

  const GRAIN_COUNT = 220;
  const grainGeo = new THREE.SphereGeometry(0.052, 8, 6);
  grainGeo.scale(1.12, 0.44, 0.56);
  const grainMat = new THREE.MeshStandardMaterial({
    color: '#faf4e6',
    roughness: 0.48,
    metalness: 0.03
  });
  const riceGrainsMesh = new THREE.InstancedMesh(grainGeo, grainMat, GRAIN_COUNT);
  const dummy = new THREE.Object3D();
  const grainColor = new THREE.Color();
  const grainPalette = ['#fdfaf0', '#f7efdc', '#f1e5ca', '#fffdf8', '#ece0c6'];
  let gSeed = 88421;
  const gRand = () => {
    gSeed = (gSeed * 1664525 + 1013904223) >>> 0;
    return gSeed / 4294967296;
  };

  for (let i = 0; i < GRAIN_COUNT; i++) {
    const r = Math.sqrt(gRand()) * (INNER_R - 0.085);
    const theta = gRand() * Math.PI * 2;
    const moundLift = (1 - (r / (INNER_R - 0.08))) * 0.045;
    const jitterY = gRand() * 0.024;
    dummy.position.set(Math.sin(theta) * r, moundLift + jitterY, Math.cos(theta) * r);
    dummy.rotation.set((gRand() - 0.5) * 0.55, gRand() * Math.PI * 2, (gRand() - 0.5) * 0.55);
    const sc = 0.84 + gRand() * 0.34;
    dummy.scale.set(sc, sc, sc);
    dummy.updateMatrix();
    riceGrainsMesh.setMatrixAt(i, dummy.matrix);
    grainColor.set(grainPalette[i % grainPalette.length]);
    riceGrainsMesh.setColorAt(i, grainColor);
  }
  riceGrainsMesh.instanceMatrix.needsUpdate = true;
  if (riceGrainsMesh.instanceColor) riceGrainsMesh.instanceColor.needsUpdate = true;
  riceTopGroup.add(riceGrainsMesh);

  // Subtle golden border arc along the rice surface at the front glass seam
  const riceLineArc = new THREE.Mesh(
    new THREE.TorusGeometry(INNER_R - 0.006, 0.011, 8, 42, HALF_CUT * 2),
    new THREE.MeshBasicMaterial({ color: '#c89b3c' })
  );
  riceLineArc.rotation.x = Math.PI / 2;
  riceLineArc.rotation.z = Math.PI / 2 - HALF_CUT;
  potGroup.add(riceLineArc);

  // 6. Translucent Rippling 3D Water Layer + Crisp Meniscus Arc
  const waterSideMat = new THREE.MeshPhysicalMaterial({
    color: '#6bb89e',
    transparent: true,
    opacity: 0.42,
    roughness: 0.08,
    metalness: 0.0,
    clearcoat: 0.92,
    clearcoatRoughness: 0.08,
    depthWrite: false,
    side: THREE.DoubleSide
  });
  const waterSideGeo = new THREE.CylinderGeometry(INNER_R - 0.008, INNER_R - 0.008, 1, 52, 1, true);
  const waterVolumeMesh = new THREE.Mesh(waterSideGeo, waterSideMat);
  waterVolumeMesh.renderOrder = 2;
  potGroup.add(waterVolumeMesh);

  const waterDiscGeo = createWaterDiscGeometry(INNER_R - 0.008, 8, 40);
  const waterBasePos = new Float32Array(waterDiscGeo.attributes.position.array);
  const waterTopMat = new THREE.MeshPhysicalMaterial({
    color: '#88ccb4',
    transparent: true,
    opacity: 0.58,
    roughness: 0.06,
    metalness: 0.04,
    clearcoat: 1.0,
    clearcoatRoughness: 0.05,
    depthWrite: false,
    side: THREE.DoubleSide
  });
  const waterSurfaceMesh = new THREE.Mesh(waterDiscGeo, waterTopMat);
  waterSurfaceMesh.renderOrder = 3;
  potGroup.add(waterSurfaceMesh);

  const waterMeniscusArc = new THREE.Mesh(
    new THREE.TorusGeometry(INNER_R - 0.004, 0.013, 8, 44, HALF_CUT * 2),
    new THREE.MeshBasicMaterial({ color: '#1f4e3d' })
  );
  waterMeniscusArc.rotation.x = Math.PI / 2;
  waterMeniscusArc.rotation.z = Math.PI / 2 - HALF_CUT;
  waterMeniscusArc.renderOrder = 4;
  potGroup.add(waterMeniscusArc);

  // 7. Crystal-Clear Front Cutaway Borosilicate Glass with Subtle Cup Gauge Ticks
  const glassTex = createGlassGaugeTexture();
  const glassPaneMat = new THREE.MeshPhysicalMaterial({
    color: '#ffffff',
    map: glassTex,
    transparent: true,
    opacity: 0.34,
    roughness: 0.05,
    metalness: 0.05,
    clearcoat: 1.0,
    clearcoatRoughness: 0.04,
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

  // 8. 3D Simmering Bubbles (InstancedMesh strictly bounded between riceY & waterY)
  const BUBBLE_COUNT = 30;
  const bubbleGeo = new THREE.SphereGeometry(0.032, 10, 8);
  const bubbleMat = new THREE.MeshPhysicalMaterial({
    color: '#eaf7f1',
    transparent: true,
    opacity: 0.72,
    roughness: 0.05,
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
      speed: 0.45 + Math.random() * 0.65,
      size: 0.55 + Math.random() * 0.85,
      wobble: Math.random() * Math.PI * 2
    });
  }

  // 9. Soft Volumetric Rising Steam Wisps
  const STEAM_COUNT = 16;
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
    const rad = Math.sqrt(Math.random()) * 0.52;
    sp.userData = {
      baseX: Math.sin(ang) * rad,
      baseZ: Math.cos(ang) * rad,
      phase: i / STEAM_COUNT,
      speed: 0.24 + Math.random() * 0.18,
      driftX: (Math.random() - 0.5) * 0.28,
      driftZ: (Math.random() - 0.5) * 0.18,
      baseScale: 0.58 + Math.random() * 0.44
    };
    steamGroup.add(sp);
    steamSprites.push(sp);
  }

  // Live animation & interaction state
  const DEFAULT_YAW = -0.22;
  const DEFAULT_PITCH = 0.33;
  const state = {
    cups: 2,
    waterCups: 2.5,
    waterMl: 600,
    isBoiling: false,
    targetRiceH: 0.24,
    currentRiceH: 0.24,
    targetWaterY: 0.48,
    currentWaterY: 0.48,
    boilBlend: 0,
    targetYaw: DEFAULT_YAW,
    currentYaw: DEFAULT_YAW,
    targetPitch: DEFAULT_PITCH,
    currentPitch: DEFAULT_PITCH,
    dragging: false,
    lastPointerX: 0,
    lastPointerY: 0,
    activePointerId: null,
    userRotated: false,
    inView: true,
    disposed: false,
    rafId: null,
    lastTime: performance.now(),
    elapsed: 0
  };

  function computeTargets(calc, cups) {
    const cupFrac = clamp((cups - 1) / 9, 0, 1);
    const riceH = (0.14 + cupFrac * 0.36) * INTERIOR_SPAN;
    const riceTop = FLOOR_Y + riceH;
    const waterFrac = clamp((calc.waterMl - 200) / 3800, 0, 1);
    const waterAbove = (0.12 + waterFrac * 0.36) * INTERIOR_SPAN;
    const waterY = Math.min(MAX_INTERIOR_Y - 0.04, riceTop + waterAbove);
    return { riceH, waterY };
  }

  function applyFillGeometry() {
    const riceH = Math.max(0.08, state.currentRiceH);
    const riceTop = FLOOR_Y + riceH;
    const waterY = Math.max(riceTop + 0.06, state.currentWaterY);
    const waterAboveH = Math.max(0.04, waterY - riceTop);

    riceVolumeMesh.scale.set(1, riceH, 1);
    riceVolumeMesh.position.y = FLOOR_Y + riceH * 0.5;
    riceTopGroup.position.y = riceTop - 0.008;
    riceLineArc.position.y = riceTop;

    waterVolumeMesh.scale.set(1, waterAboveH, 1);
    waterVolumeMesh.position.y = riceTop + waterAboveH * 0.5;
    waterSurfaceMesh.position.y = waterY;
    waterMeniscusArc.position.y = waterY;
  }

  const tmpWaterAnchor = new THREE.Vector3();
  const tmpRiceAnchor = new THREE.Vector3();

  function updateProjectedCallouts() {
    const width = stageEl.clientWidth;
    const height = stageEl.clientHeight;
    if (width <= 0 || height <= 0) return;

    const riceTop = FLOOR_Y + state.currentRiceH;
    const riceMidY = FLOOR_Y + state.currentRiceH * 0.52;
    const anchorR = OUTER_R + 0.015;
    const anchorX = Math.sin(HALF_CUT) * anchorR;
    const anchorZ = Math.cos(HALF_CUT) * anchorR;

    potGroup.updateMatrixWorld(true);

    tmpWaterAnchor.set(anchorX, state.currentWaterY, anchorZ).applyMatrix4(potGroup.matrixWorld).project(camera);
    tmpRiceAnchor.set(anchorX, riceMidY, anchorZ).applyMatrix4(potGroup.matrixWorld).project(camera);

    const wx = (tmpWaterAnchor.x * 0.5 + 0.5) * width;
    const wy = (-tmpWaterAnchor.y * 0.5 + 0.5) * height;
    const rx = (tmpRiceAnchor.x * 0.5 + 0.5) * width;
    const ry = (-tmpRiceAnchor.y * 0.5 + 0.5) * height;

    const badgeRightEdge = width - (isCompact ? 10 : 16);
    const badgeWidth = waterBadgeEl.offsetWidth || 128;
    const badgeX = Math.max(wx + 24, badgeRightEdge - badgeWidth);

    const clampedWaterY = clamp(wy, 34, height - 86);
    const clampedRiceY = clamp(Math.max(ry, clampedWaterY + 38), 72, height - 42);

    waterBadgeEl.style.transform = 'translate3d(' + Math.round(badgeX) + 'px, ' + Math.round(clampedWaterY - 21) + 'px, 0)';
    riceBadgeEl.style.transform = 'translate3d(' + Math.round(badgeX) + 'px, ' + Math.round(clampedRiceY - 12) + 'px, 0)';

    leaderSvg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);
    waterDotEl.setAttribute('cx', wx.toFixed(1));
    waterDotEl.setAttribute('cy', wy.toFixed(1));
    waterLineEl.setAttribute('x1', wx.toFixed(1));
    waterLineEl.setAttribute('y1', wy.toFixed(1));
    waterLineEl.setAttribute('x2', (badgeX - 4).toFixed(1));
    waterLineEl.setAttribute('y2', clampedWaterY.toFixed(1));

    riceDotEl.setAttribute('cx', rx.toFixed(1));
    riceDotEl.setAttribute('cy', ry.toFixed(1));
    riceLineEl.setAttribute('x1', rx.toFixed(1));
    riceLineEl.setAttribute('y1', ry.toFixed(1));
    riceLineEl.setAttribute('x2', (badgeX - 4).toFixed(1));
    riceLineEl.setAttribute('y2', clampedRiceY.toFixed(1));
  }

  function updateCameraPosition() {
    const width = stageEl.clientWidth || 400;
    const height = stageEl.clientHeight || 300;
    const aspect = width / Math.max(1, height);
    const dist = aspect < 1.15 ? 6.55 : (isCompact ? 6.05 : 5.85);
    const lookX = aspect < 1.05 ? 0.28 : 0.36;
    const lookY = 0.88;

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
    const pos = waterDiscGeo.attributes.position;
    const amp = 0.006 + state.boilBlend * 0.022;
    const speed = 1.9 + state.boilBlend * 4.4;
    for (let i = 0; i < pos.count; i++) {
      const bx = waterBasePos[i * 3];
      const bz = waterBasePos[i * 3 + 2];
      const dist = Math.hypot(bx, bz);
      const edgeFade = 1 - Math.pow(clamp(dist / (INNER_R - 0.008), 0, 1), 2.4);
      const wave =
        Math.sin(dist * 9.5 - t * speed) * 0.6 +
        Math.cos(bx * 5.2 + bz * 4.8 + t * (speed * 0.85)) * 0.4;
      pos.setY(i, wave * amp * edgeFade);
    }
    pos.needsUpdate = true;
    waterDiscGeo.computeVertexNormals();
  }

  function updateBubblesAndSteam(dt, t) {
    const showBoil = state.boilBlend > 0.02;
    bubblesMesh.visible = showBoil;

    const riceTop = FLOOR_Y + state.currentRiceH;
    const span = Math.max(0.08, state.currentWaterY - riceTop - 0.03);

    if (showBoil) {
      bubbleMat.opacity = 0.72 * state.boilBlend;
      for (let i = 0; i < BUBBLE_COUNT; i++) {
        const b = bubblesData[i];
        b.phase = (b.phase + dt * b.speed) % 1;
        const y = riceTop + 0.02 + b.phase * span;
        const wob = Math.sin(t * 5 + b.wobble) * 0.032;
        const sc = b.size * (0.6 + b.phase * 0.75) * state.boilBlend;
        dummy.position.set(b.x + wob, y, b.z + Math.cos(t * 4.2 + b.wobble) * 0.028);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(sc, sc, sc);
        dummy.updateMatrix();
        bubblesMesh.setMatrixAt(i, dummy.matrix);
      }
      bubblesMesh.instanceMatrix.needsUpdate = true;
    }

    for (let i = 0; i < STEAM_COUNT; i++) {
      const sp = steamSprites[i];
      const d = sp.userData;
      if (!showBoil) {
        sp.material.opacity = 0;
        continue;
      }
      d.phase = (d.phase + dt * d.speed) % 1;
      const life = d.phase;
      const fade = Math.sin(life * Math.PI);
      sp.position.set(
        d.baseX + d.driftX * life + Math.sin(t * 1.4 + i) * 0.06,
        state.currentWaterY + 0.12 + life * 1.35,
        d.baseZ + d.driftZ * life
      );
      const sc = d.baseScale * (0.55 + life * 1.15);
      sp.scale.set(sc, sc, 1);
      sp.material.opacity = fade * 0.42 * state.boilBlend;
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
    applyFillGeometry();
    updateCameraPosition();
    renderer.render(scene, camera);
    updateProjectedCallouts();
  }

  function tick(now) {
    if (state.disposed) return;
    state.rafId = null;

    if (!state.inView || document.hidden) return;

    const dt = Math.min(0.05, Math.max(0.001, (now - state.lastTime) / 1000));
    state.lastTime = now;
    state.elapsed += dt;

    const lerpRate = 1 - Math.exp(-8.5 * dt);
    state.currentRiceH += (state.targetRiceH - state.currentRiceH) * lerpRate;
    state.currentWaterY += (state.targetWaterY - state.currentWaterY) * lerpRate;
    state.currentYaw += (state.targetYaw - state.currentYaw) * lerpRate;
    state.currentPitch += (state.targetPitch - state.currentPitch) * lerpRate;
    state.boilBlend += ((state.isBoiling ? 1 : 0) - state.boilBlend) * (1 - Math.exp(-5.5 * dt));

    // Gentle breathing sway when user has not manually rotated
    const idleSway = (!state.dragging && !state.userRotated)
      ? Math.sin(state.elapsed * 0.7) * 0.045
      : 0;

    applyFillGeometry();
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
      state.currentRiceH = state.targetRiceH;
      state.currentWaterY = state.targetWaterY;
      state.currentYaw = state.targetYaw;
      state.currentPitch = state.targetPitch;
      state.boilBlend = state.isBoiling ? 1 : 0;
      applyFillGeometry();
      updateBubblesAndSteam(0.016, 0.5);
      renderOnce();
      return;
    }
    if (!state.rafId && state.inView && !document.hidden) {
      state.lastTime = performance.now();
      state.rafId = requestAnimationFrame(tick);
    }
  }

  // Smooth damped pointer drag-to-rotate (horizontal + gentle tilt, preserves vertical scroll)
  stageEl.addEventListener('pointerdown', (e) => {
    if (e.target && e.target.closest && e.target.closest('button')) return;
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
    if (!state.dragging || e.pointerId !== state.activePointerId) return;
    const dx = e.clientX - state.lastPointerX;
    const dy = e.clientY - state.lastPointerY;
    state.lastPointerX = e.clientX;
    state.lastPointerY = e.clientY;

    state.targetYaw = clamp(state.targetYaw + dx * 0.0085, -0.78, 0.72);
    state.targetPitch = clamp(state.targetPitch + dy * 0.005, 0.16, 0.62);
    state.userRotated = true;
    if (resetViewBtn) resetViewBtn.hidden = false;

    if (isReducedMotion()) {
      state.currentYaw = state.targetYaw;
      state.currentPitch = state.targetPitch;
      renderOnce();
    } else {
      ensureRunning();
    }
  });

  function stopDrag(e) {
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

  if (resetViewBtn) {
    resetViewBtn.addEventListener('click', () => {
      if (typeof window.playClick === 'function') window.playClick();
      state.targetYaw = DEFAULT_YAW;
      state.targetPitch = DEFAULT_PITCH;
      state.userRotated = false;
      resetViewBtn.hidden = true;
      ensureRunning();
    });
  }

  // Pause rendering cleanly when scrolled out of view or backgrounded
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

  function update(calc, cups, isBoiling) {
    state.cups = cups;
    state.waterCups = calc.waterCups;
    state.waterMl = calc.waterMl;
    state.isBoiling = Boolean(isBoiling);

    const targets = computeTargets(calc, cups);
    state.targetRiceH = targets.riceH;
    state.targetWaterY = targets.waterY;

    if (waterMainEl) waterMainEl.textContent = calc.waterCups + ' cups water';
    if (waterSubEl) waterSubEl.textContent = calc.waterMl + ' ml';
    if (riceTextEl) riceTextEl.textContent = cups + (cups === 1 ? ' cup rice' : ' cups rice');

    canvas.setAttribute(
      'aria-label',
      'Interactive 3D rice pot with ' + cups + (cups === 1 ? ' cup' : ' cups') +
      ' dry rice and ' + calc.waterCups + ' cups (' + calc.waterMl + ' ml) water' +
      (state.isBoiling ? ', simmering with steam' : '')
    );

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
    riceTextures.colorTex.dispose();
    riceTextures.bumpTex.dispose();
    shadowTex.dispose();
    glassTex.dispose();
    steamTex.dispose();
    envRT.dispose();
    renderer.dispose();
  }

  // Initial sizing & first frame
  resize();
  ensureRunning();

  return { update, dispose };
}

const Pot3DStudio = {
  isSupported: isWebGLSupported,

  render(container, calc, cups, isBoiling) {
    if (!container || !isWebGLSupported()) return false;
    try {
      let inst = instances.get(container);
      if (!inst || !container.querySelector('.pot3d-canvas')) {
        if (inst) inst.dispose();
        inst = createPot3DInstance(container);
        instances.set(container, inst);
      }
      inst.update(calc, cups, isBoiling);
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

// Upgrade any containers queued before this ES module finished initializing
document.querySelectorAll('[data-pot3d-pending="1"]').forEach((el) => {
  const pending = el._pendingPot3D;
  el.removeAttribute('data-pot3d-pending');
  if (pending && el.isConnected) {
    Pot3DStudio.render(el, pending.calc, pending.cups, pending.isBoiling);
  }
});
