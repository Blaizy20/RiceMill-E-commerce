/* Instant Progressive PJAX Router + Hover/Idle Prefetching + Scroll Reveal */
(function (global) {
  const PAGE_CACHE = new Map();
  const INFLIGHT = new Map();
  const CACHE_TTL_MS = 15000;
  let currentMountedPage = null;
  let navToken = 0;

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

  function updateActiveNav(pageName) {
    const links = document.querySelectorAll(".site-header .nav-btn[data-nav-page]");
    for (let i = 0; i < links.length; i++) {
      const target = links[i].getAttribute("data-nav-page");
      const isMatch = (target === pageName) || (pageName === "product" && target === "shop");
      links[i].classList.toggle("active", isMatch);
      if (isMatch) links[i].setAttribute("aria-current", "page");
      else links[i].removeAttribute("aria-current");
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
    const reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const targets = document.querySelectorAll("#main-content .grid-3 > *, #main-content .grid-6 > *, #main-content .redirect-grid > *");
    if (!targets.length) return;

    if (reduced || !("IntersectionObserver" in window)) {
      for (let i = 0; i < targets.length; i++) {
        targets[i].classList.remove("reveal-item");
        targets[i].classList.add("is-visible");
      }
      return;
    }

    const obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-visible");
        obs.unobserve(entry.target);
      });
    }, { rootMargin: "40px 0px", threshold: 0.05 });

    for (let i = 0; i < targets.length; i++) {
      const rect = targets[i].getBoundingClientRect();
      if (rect.top < window.innerHeight * 0.95) {
        targets[i].classList.add("is-visible");
      } else {
        targets[i].classList.add("reveal-item");
        targets[i].style.transitionDelay = ((i % 4) * 45) + "ms";
        obs.observe(targets[i]);
      }
    }
  }

  function mountCurrentPage() {
    const data = readBootstrapData();
    const pageName = data.page || "home";
    currentMountedPage = pageName;
    updateActiveNav(pageName);

    if (data.cart && typeof global.renderCartDrawer === "function") {
      global.renderCartDrawer(data.cart);
    }

    const pages = global.RICEMILL_PAGES || {};
    if (pages[pageName] && typeof pages[pageName].mount === "function") {
      pages[pageName].mount();
    }

    initScrollReveals();
  }

  function unmountCurrentPage() {
    if (typeof global.closeKitchenClipModal === "function") global.closeKitchenClipModal();
    if (typeof global.closeMillerModal === "function") global.closeMillerModal();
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
    if (mainEl) mainEl.classList.add("is-leaving");
    setProgressBar(42, true);

    fetchPageHtml(urlKey)
      .then(function (html) {
        if (token !== navToken) return;
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, "text/html");
        const nextMain = doc.getElementById("main-content");
        if (!nextMain || !mainEl) {
          window.location.href = urlKey;
          return;
        }

        unmountCurrentPage();

        document.title = doc.title || document.title;
        mainEl.innerHTML = nextMain.innerHTML;
        mainEl.classList.remove("is-leaving", "page-enter");

        if (!opts.isPopState) {
          window.history.pushState({ url: urlKey }, document.title, urlKey);
        }

        window.scrollTo(0, 0);
        setProgressBar(100, true);
        setTimeout(function () { setProgressBar(0, false); }, 180);

        mountCurrentPage();

        requestAnimationFrame(function () {
          mainEl.classList.add("page-enter");
        });
      })
      .catch(function () {
        setProgressBar(0, false);
        window.location.href = urlKey;
      });
  }

  /* INTERCEPT INTERNAL NAVIGATION CLICKS & PREFETCH ON HOVER/FOCUS */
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
    navigateTo(urlKey);
  });

  document.addEventListener("pointerenter", function (e) {
    const link = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (link) prefetchUrl(link.getAttribute("href"));
  }, true);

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
