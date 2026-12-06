/* Instant Progressive PJAX Router + Shared-Element View Transitions + Prefetching */
(function (global) {
  const PAGE_CACHE = new Map();
  const INFLIGHT = new Map();
  const CACHE_TTL_MS = 15000;
  let currentMountedPage = null;
  let navToken = 0;

  function isReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
  }

  function normalizeUrl(rawUrl) {
    try {
      const u = new URL(rawUrl, window.location.href);
      if (u.origin !== window.location.origin) return null;
      if (!/\.php$/i.test(u.pathname) && u.pathname !== "/") return null;
      return u.pathname + u.search;
    } catch (e) {
      return null;
    }
  }

  function invalidateRouteCache() {
    PAGE_CACHE.clear();
  }

  function fetchPageHtml(urlKey) {
    const cached = PAGE_CACHE.get(urlKey);
    if (cached && (Date.now() - cached.ts) < CACHE_TTL_MS) {
      return Promise.resolve(cached.html);
    }
    if (INFLIGHT.has(urlKey)) {
      return INFLIGHT.get(urlKey);
    }

    const req = fetch(urlKey, {
      headers: { "X-Requested-With": "RiceMill-PJAX" },
      credentials: "same-origin"
    })
      .then(function (res) {
        if (!res.ok) throw new Error("HTTP " + res.status);
        return res.text();
      })
      .then(function (html) {
        PAGE_CACHE.set(urlKey, { html: html, ts: Date.now() });
        INFLIGHT.delete(urlKey);
        return html;
      })
      .catch(function (err) {
        INFLIGHT.delete(urlKey);
        throw err;
      });

    INFLIGHT.set(urlKey, req);
    return req;
  }

  function prefetchUrl(rawUrl) {
    const key = normalizeUrl(rawUrl);
    if (!key) return;
    if (key === (window.location.pathname + window.location.search)) return;
    fetchPageHtml(key).catch(function () {});
  }

  function setProgressBar(pct, active) {
    const bar = document.getElementById("nav-progress-bar");
    if (!bar) return;
    bar.style.width = pct + "%";
    bar.classList.toggle("active", active);
  }

  function updateActiveNav(pageName, animate) {
    const links = document.querySelectorAll(".site-header .nav-btn[data-nav-page], .site-footer [data-nav-page]");
    for (let i = 0; i < links.length; i++) {
      const target = links[i].getAttribute("data-nav-page");
      const isMatch = (target === pageName) || (pageName === "product" && target === "shop");
      links[i].classList.toggle("active", isMatch);
      if (isMatch) links[i].setAttribute("aria-current", "page");
      else links[i].removeAttribute("aria-current");
    }
    const navTrack = document.querySelector(".site-header .nav-links");
    if (navTrack && global.RiceMotion) {
      global.RiceMotion.updateGlideTrack(navTrack, Boolean(animate));
    }
  }

  function readBootstrapData() {
    const el = document.getElementById("ricemill-page-data");
    if (el && el.textContent) {
      try {
        global.RICEMILL_DATA = JSON.parse(el.textContent);
      } catch (e) {}
    }
    return global.RICEMILL_DATA || {};
  }

  function initScrollReveals() {
    if (global.RiceMotion) {
      global.RiceMotion.syncGlideTracks(document.getElementById("main-content"), false);
      global.RiceMotion.initScrollSettlers(document);
    }
  }

  function clearAllTransitionNames() {
    const tagged = document.querySelectorAll("[data-vt-active='1']");
    for (let i = 0; i < tagged.length; i++) {
      tagged[i].style.viewTransitionName = "";
      tagged[i].removeAttribute("data-vt-active");
    }
  }

  function tagTransitionEl(el, vtName) {
    if (!el) return;
    el.style.viewTransitionName = vtName;
    el.setAttribute("data-vt-active", "1");
  }

  function focusPageHeading() {
    const heading =
      document.getElementById("prod-title") ||
      document.getElementById("shop-page-title") ||
      document.querySelector("#main-content h1");
    if (heading && typeof heading.focus === "function") {
      if (!heading.hasAttribute("tabindex")) {
        heading.setAttribute("tabindex", "-1");
      }
      try {
        heading.focus({ preventScroll: true });
      } catch (e) {
        heading.focus();
      }
    }
  }

  function runFlipHeroFallback(sourceRect, targetImg) {
    if (!sourceRect || !targetImg || isReducedMotion() || typeof targetImg.animate !== "function") return;
    const destRect = targetImg.getBoundingClientRect();
    if (destRect.width <= 0 || destRect.height <= 0) return;

    const dx = sourceRect.left - destRect.left;
    const dy = sourceRect.top - destRect.top;
    const sx = sourceRect.width / destRect.width;
    const sy = sourceRect.height / destRect.height;

    targetImg.animate(
      [
        { transformOrigin: "top left", transform: "translate(" + dx + "px, " + dy + "px) scale(" + sx + ", " + sy + ")" },
        { transformOrigin: "top left", transform: "translate(0px, 0px) scale(1, 1)" }
      ],
      {
        duration: 420,
        easing: "cubic-bezier(0.22, 1, 0.36, 1)"
      }
    );
  }

  function collectAssetFingerprints(rootDoc) {
    const set = [];
    const nodes = rootDoc.querySelectorAll('link[rel="stylesheet"][href^="assets/"], script[src^="assets/"]');
    for (let i = 0; i < nodes.length; i++) {
      const attr = nodes[i].tagName === "LINK" ? nodes[i].getAttribute("href") : nodes[i].getAttribute("src");
      if (attr) set.push(attr);
    }
    return set.sort().join("|");
  }

  function hasAssetVersionChanged(fetchedDoc) {
    try {
      const currentFp = collectAssetFingerprints(document);
      const nextFp = collectAssetFingerprints(fetchedDoc);
      return Boolean(currentFp && nextFp && currentFp !== nextFp);
    } catch (e) {
      return false;
    }
  }

  function mountCurrentPage() {
    const data = readBootstrapData();
    const pageName = data.page || "home";
    const wasMounted = currentMountedPage !== null;
    currentMountedPage = pageName;
    document.body.setAttribute("data-page", pageName);
    updateActiveNav(pageName, wasMounted);

    if (data.cart && typeof global.renderCartDrawer === "function") {
      global.renderCartDrawer(data.cart);
    }
    if (data.inventory && typeof global.syncStockBadgesOnPage === "function") {
      global.syncStockBadgesOnPage(data.inventory);
    }
    if ("customer" in data && typeof global.syncHeaderAccountUI === "function") {
      global.syncHeaderAccountUI(data.customer);
    }

    const pages = global.RICEMILL_PAGES || {};
    if (pages[pageName] && typeof pages[pageName].mount === "function") {
      pages[pageName].mount();
    }

    initScrollReveals();
    return pageName;
  }

  function unmountCurrentPage() {
    if (typeof global.closeKitchenClipModal === "function") global.closeKitchenClipModal();
    if (typeof global.closeMillerModal === "function") global.closeMillerModal();
    if (typeof global.closeCheckoutModal === "function") global.closeCheckoutModal();
    if (typeof global.closeAccountModal === "function") global.closeAccountModal();
    if (typeof global.toggleCartDrawer === "function") global.toggleCartDrawer(false);
    if (typeof global.cancelSpeech === "function") global.cancelSpeech();

    const pages = global.RICEMILL_PAGES || {};
    if (currentMountedPage && pages[currentMountedPage] && typeof pages[currentMountedPage].unmount === "function") {
      pages[currentMountedPage].unmount();
    }
  }

  function navigateTo(rawUrl, options) {
    const opts = options || {};
    const urlKey = normalizeUrl(rawUrl);
    if (!urlKey) {
      window.location.href = rawUrl;
      return;
    }

    const currentKey = window.location.pathname + window.location.search;
    if (urlKey === currentKey && !opts.force) {
      window.scrollTo({ top: 0, behavior: "smooth" });
      return;
    }

    const token = ++navToken;
    const mainEl = document.getElementById("main-content");
    const useSharedHero = Boolean((opts.transitionProductId || opts.backProductId) && !isReducedMotion());
    const sourceImgEl = opts.sourceImgEl || null;
    const sourceRect = sourceImgEl ? sourceImgEl.getBoundingClientRect() : null;

    if (mainEl && !useSharedHero) mainEl.classList.add("is-leaving");
    setProgressBar(42, true);

    fetchPageHtml(urlKey)
      .then(function (html) {
        if (token !== navToken) return;
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, "text/html");
        const nextMain = doc.getElementById("main-content");
        if (!nextMain || !mainEl || hasAssetVersionChanged(doc)) {
          window.location.href = urlKey;
          return;
        }

        clearAllTransitionNames();
        const canViewTransition = useSharedHero && typeof document.startViewTransition === "function";

        if (canViewTransition && sourceImgEl && sourceImgEl.isConnected) {
          tagTransitionEl(sourceImgEl, "product-hero-image");
        }

        const applyDomSwap = function () {
          unmountCurrentPage();

          document.title = doc.title || document.title;
          mainEl.innerHTML = nextMain.innerHTML;
          mainEl.classList.remove("is-leaving", "page-enter");

          if (!opts.isPopState) {
            window.history.pushState({ url: urlKey }, document.title, urlKey);
          }

          window.scrollTo(0, 0);
          const mountedPage = mountCurrentPage();

          if (mountedPage === "product") {
            const heroPhoto = document.getElementById("prod-hero-photo");
            const prodContainer = document.querySelector(".product-page-container");
            if (canViewTransition && heroPhoto) {
              tagTransitionEl(heroPhoto, "product-hero-image");
            }
            if (prodContainer && !isReducedMotion()) {
              prodContainer.classList.add("prod-detail-reveal");
            }
          } else if (mountedPage === "shop" && opts.backProductId && canViewTransition) {
            const returnImg = document.querySelector("#shop-card-" + CSS.escape(opts.backProductId) + " .shop-card-photo");
            if (returnImg) {
              const card = document.getElementById("shop-card-" + opts.backProductId);
              if (card) {
                try { card.scrollIntoView({ behavior: "instant", block: "center" }); } catch (e) {}
              }
              tagTransitionEl(returnImg, "product-hero-image");
            }
          }

          setProgressBar(100, true);
          setTimeout(function () { setProgressBar(0, false); }, 180);
        };

        if (canViewTransition) {
          let transition;
          try {
            transition = document.startViewTransition(applyDomSwap);
          } catch (e) {
            clearAllTransitionNames();
            applyDomSwap();
            focusPageHeading();
            return;
          }
          transition.finished.finally(function () {
            clearAllTransitionNames();
            focusPageHeading();
          });
        } else {
          applyDomSwap();
          if (useSharedHero && sourceRect) {
            const heroPhoto = document.getElementById("prod-hero-photo");
            if (heroPhoto) {
              runFlipHeroFallback(sourceRect, heroPhoto);
            }
          } else {
            requestAnimationFrame(function () {
              mainEl.classList.add("page-enter");
            });
          }
          focusPageHeading();
        }
      })
      .catch(function () {
        clearAllTransitionNames();
        setProgressBar(0, false);
        window.location.href = urlKey;
      });
  }

  /* INTERCEPT INTERNAL NAVIGATION CLICKS & PREFETCH ON HOVER/TOUCH/FOCUS */
  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target.closest("a[href]");
    if (!link) return;
    if (link.hasAttribute("download") || link.getAttribute("target") === "_blank") return;

    const href = link.getAttribute("href") || "";
    if (!href || href.charAt(0) === "#") return;

    const urlKey = normalizeUrl(href);
    if (!urlKey) return;

    e.preventDefault();
    if (typeof global.playClick === "function") global.playClick();

    const navOpts = {};
    const prodTransId = link.getAttribute("data-transition-product");
    const backProdId = link.getAttribute("data-back-product");

    if (prodTransId) {
      navOpts.transitionProductId = prodTransId;
      const card = link.closest(".shop-card, .variety-card") || document.getElementById("shop-card-" + prodTransId);
      const cardImg = card ? card.querySelector(".shop-card-photo, .variety-card-media img") : null;
      if (cardImg) navOpts.sourceImgEl = cardImg;
    } else if (backProdId) {
      const heroBox = document.getElementById("prod-hero-media-box");
      const heroPhoto = document.getElementById("prod-hero-photo");
      if (heroPhoto && (!heroBox || heroBox.getAttribute("data-media-mode") === "photo")) {
        navOpts.backProductId = backProdId;
        navOpts.sourceImgEl = heroPhoto;
      }
    }

    navigateTo(urlKey, navOpts);
  });

  document.addEventListener("pointerenter", function (e) {
    const link = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (link) prefetchUrl(link.getAttribute("href"));
  }, true);

  document.addEventListener("touchstart", function (e) {
    const link = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (link) prefetchUrl(link.getAttribute("href"));
  }, { passive: true });

  document.addEventListener("focusin", function (e) {
    const link = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (link) prefetchUrl(link.getAttribute("href"));
  });

  window.addEventListener("popstate", function () {
    navigateTo(window.location.pathname + window.location.search, { isPopState: true, force: true });
  });

  document.addEventListener("DOMContentLoaded", function () {
    mountCurrentPage();

    // Warm primary navigation pages in the background once idle
    const warmPages = function () {
      ["index.php", "kitchen.php", "shop.php", "admin.php"].forEach(function (p) {
        prefetchUrl(p);
      });
    };
    if ("requestIdleCallback" in window) {
      window.requestIdleCallback(warmPages, { timeout: 1500 });
    } else {
      setTimeout(warmPages, 450);
    }
  });

  global.navigateTo = navigateTo;
  global.prefetchUrl = prefetchUrl;
  global.invalidateRouteCache = invalidateRouteCache;
})(window);
