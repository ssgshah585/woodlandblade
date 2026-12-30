/**
 * WOODLAND BLADE — Storefront Interactive Engine
 * Zero heavy dependencies; GPU transform/opacity animations; prefers-reduced-motion aware.
 */
(function () {
  "use strict";

  const BASE = (window.WB_BASE_URL || "").replace(/\/+$/, "");
  const CSRF = window.WB_CSRF || "";

  const urlFor = (path) => {
    if (/^https?:\/\//i.test(path)) return path;
    const clean = path.startsWith("/") ? path : "/" + path;
    return BASE + clean;
  };

  // 1. Toast Notification System
  window.wbToast = function (message, type = "success") {
    const stack = document.getElementById("wb-toast-stack");
    if (!stack) return;
    const el = document.createElement("div");
    const palette =
      type === "error"
        ? "border-red-500/40 bg-obsidian/95 text-red-200"
        : type === "info"
        ? "border-silver/30 bg-graphite/95 text-champagne"
        : "border-gold/50 bg-forest-dark/95 text-champagne";
    el.className = `pointer-events-auto flex items-center gap-3 rounded-xl border px-4 py-3 text-sm shadow-luxury backdrop-blur-md transition-all duration-300 translate-y-2 opacity-0 ${palette}`;
    el.innerHTML = `<span class="h-2 w-2 rounded-full ${
      type === "error" ? "bg-red-400" : "bg-gold"
    }"></span><span>${escapeHtml(message)}</span>`;
    stack.appendChild(el);
    requestAnimationFrame(() => {
      el.classList.remove("translate-y-2", "opacity-0");
    });
    setTimeout(() => {
      el.classList.add("translate-y-2", "opacity-0");
      setTimeout(() => el.remove(), 300);
    }, 3600);
  };

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  // 2. Sticky Header Scroll Transition (Dark & Light Theme Aware)
  function initStickyHeader() {
    const header = document.getElementById("wb-header");
    if (!header) return;
    const onScroll = () => {
      if (window.scrollY > 36) {
        header.classList.add("is-scrolled");
        header.classList.remove("bg-transparent");
      } else if (header.dataset.transparent === "1") {
        header.classList.remove("is-scrolled");
        header.classList.add("bg-transparent");
      }
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }

  // 3. Scroll-Triggered Reveals (Sections, Split Headings & Images)
  function initSplitHeadings(entrancesEnabled, reduced) {
    const headings = document.querySelectorAll("[data-split-reveal]");
    if (!headings.length) return;

    headings.forEach((h) => {
      if (h.dataset.splitDone === "1") return;
      h.dataset.splitDone = "1";
      const fullText = (h.textContent || "").replace(/\s+/g, " ").trim();
      if (fullText) h.setAttribute("aria-label", fullText);

      if (!entrancesEnabled || reduced) {
        h.classList.add("is-visible");
        return;
      }

      let wordIdx = 0;
      const walk = (node) => {
        if (node.nodeType === 3) {
          const text = node.nodeValue || "";
          if (!text.trim()) return;
          const frag = document.createDocumentFragment();
          const tokens = text.split(/(\s+)/);
          tokens.forEach((tok) => {
            if (/^\s+$/.test(tok)) {
              frag.appendChild(document.createTextNode(tok));
            } else if (tok.length) {
              const mask = document.createElement("span");
              mask.className = "wb-word-mask";
              const w = document.createElement("span");
              w.className = "wb-word";
              w.textContent = tok;
              w.style.transitionDelay = Math.min(wordIdx * 48, 650) + "ms";
              wordIdx++;
              mask.appendChild(w);
              frag.appendChild(mask);
            }
          });
          node.parentNode.replaceChild(frag, node);
        } else if (node.nodeType === 1) {
          Array.from(node.childNodes).forEach(walk);
        }
      };
      walk(h);
    });
  }

  function initReveals() {
    const cfg = window.WB_ANIM || {};
    const entrancesEnabled = cfg.entrances !== false;
    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    initSplitHeadings(entrancesEnabled, reduced);

    const nodes = document.querySelectorAll(".reveal-up, [data-img-reveal], [data-split-reveal]");
    if (!nodes.length) return;
    if (!entrancesEnabled || reduced || !("IntersectionObserver" in window)) {
      nodes.forEach((n) => n.classList.add("is-visible"));
      return;
    }
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const delay = entry.target.dataset.delay || "0";
            if (entry.target.classList.contains("reveal-up") || entry.target.hasAttribute("data-img-reveal")) {
              entry.target.style.transitionDelay = delay + "ms";
            }
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1, rootMargin: "0px 0px -24px 0px" }
    );
    nodes.forEach((n) => io.observe(n));
  }

  // 4. Announcement Ticker Speed Calibration (pixels per second -> duration)
  function initTickers() {
    document.querySelectorAll("[data-ticker-speed]").forEach((bar) => {
      const pps = Math.max(15, parseFloat(bar.dataset.tickerSpeed || "60"));
      const track = bar.querySelector(".wb-ticker-track");
      if (!track) return;
      const halfWidth = track.scrollWidth / 2;
      if (halfWidth > 0) {
        const dur = Math.max(8, halfWidth / pps);
        track.style.setProperty("--ticker-duration", dur.toFixed(2) + "s");
      }
    });
  }

  // 5. Mobile Drawer & Search Modal
  function initDrawers() {
    const mobileMenu = document.getElementById("wb-mobile-drawer");
    const openMenuBtn = document.getElementById("wb-mobile-menu-btn");
    const closeMenuBtns = document.querySelectorAll("[data-close-mobile-menu]");

    if (mobileMenu && openMenuBtn) {
      const closeDrawer = () => {
        mobileMenu.classList.remove("is-open");
        openMenuBtn.classList.remove("is-active");
        openMenuBtn.setAttribute("aria-expanded", "false");
        setTimeout(() => mobileMenu.classList.add("hidden"), 280);
        document.body.style.overflow = "";
      };
      openMenuBtn.addEventListener("click", () => {
        const isOpen = mobileMenu.classList.contains("is-open");
        if (isOpen) {
          closeDrawer();
          return;
        }
        mobileMenu.classList.remove("hidden");
        void mobileMenu.offsetWidth;
        mobileMenu.classList.add("is-open");
        openMenuBtn.classList.add("is-active");
        openMenuBtn.setAttribute("aria-expanded", "true");
        document.body.style.overflow = "hidden";
      });
      closeMenuBtns.forEach((b) => b.addEventListener("click", closeDrawer));
    }

    const searchModal = document.getElementById("wb-search-modal");
    document.querySelectorAll("[data-open-search]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!searchModal) return;
        searchModal.classList.remove("hidden");
        const inp = searchModal.querySelector("input");
        if (inp) setTimeout(() => inp.focus(), 50);
      });
    });
    document.querySelectorAll("[data-close-search]").forEach((btn) => {
      btn.addEventListener("click", () => searchModal && searchModal.classList.add("hidden"));
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        closeMiniCart();
        closeQuickView();
        closeLightbox();
        if (searchModal) searchModal.classList.add("hidden");
        if (mobileMenu && !mobileMenu.classList.contains("hidden")) {
          mobileMenu.classList.remove("is-open");
          if (openMenuBtn) {
            openMenuBtn.classList.remove("is-active");
            openMenuBtn.setAttribute("aria-expanded", "false");
          }
          setTimeout(() => mobileMenu.classList.add("hidden"), 280);
          document.body.style.overflow = "";
        }
      }
    });
  }

  // 6. Mini-Cart Slide-Out Drawer & Live AJAX Cart
  const miniCart = () => document.getElementById("wb-mini-cart");
  window.openMiniCart = function () {
    const el = miniCart();
    if (!el) return;
    el.classList.remove("hidden");
    requestAnimationFrame(() => el.querySelector("[data-drawer-panel]")?.classList.remove("translate-x-full"));
    document.body.style.overflow = "hidden";
  };
  window.closeMiniCart = function () {
    const el = miniCart();
    if (!el || el.classList.contains("hidden")) return;
    el.querySelector("[data-drawer-panel]")?.classList.add("translate-x-full");
    setTimeout(() => el.classList.add("hidden"), 280);
    document.body.style.overflow = "";
  };

  function syncCartUI(cart) {
    if (!cart) return;
    document.querySelectorAll("[data-cart-badge]").forEach((badge) => {
      badge.textContent = cart.item_count;
      badge.classList.toggle("hidden", cart.item_count <= 0);
      badge.classList.add("scale-125");
      setTimeout(() => badge.classList.remove("scale-125"), 220);
    });

    const body = document.getElementById("wb-mini-cart-items");
    const subtotalEl = document.getElementById("wb-mini-cart-subtotal");
    const shippingEl = document.getElementById("wb-mini-cart-shipping");
    const totalEl = document.getElementById("wb-mini-cart-total");
    if (subtotalEl) subtotalEl.textContent = cart.subtotal_formatted || "$0.00";
    const destination = document.getElementById("wb-shipping-destination");
    if (destination) destination.textContent = cart.shipping_label || "At checkout";
    if (shippingEl) shippingEl.textContent = cart.shipping_formatted || "$0.00";
    if (totalEl) totalEl.textContent = cart.grand_total_formatted || "$0.00";
    if (!body) return;

    if (!cart.items || cart.items.length === 0) {
      body.innerHTML = `<div class="py-12 text-center">
        <p class="font-serif text-xl text-champagne">Your Bag is Empty</p>
        <p class="mt-2 text-xs text-silver">Explore our forged Damascus collection to begin.</p>
        <a href="${urlFor("/shop")}" class="wb-btn-primary mt-5 text-xs">Explore Collection</a>
      </div>`;
      return;
    }

    body.innerHTML = cart.items
      .map(
        (it) => `
      <div class="flex gap-3.5 border-b border-white/10 py-4">
        <a href="${escapeHtml(it.product_url)}" class="h-20 w-20 shrink-0 overflow-hidden rounded-lg border border-gold/20 bg-obsidian">
          <img src="${escapeHtml(it.image_url)}" alt="${escapeHtml(it.name)}" class="h-full w-full object-cover">
        </a>
        <div class="min-w-0 flex-1">
          <a href="${escapeHtml(it.product_url)}" class="block truncate text-sm font-medium text-champagne hover:text-gold">${escapeHtml(it.name)}</a>
          ${it.variant_name ? `<p class="text-xs text-silver">${escapeHtml(it.variant_name)}</p>` : ""}
          ${it.is_personalized ? `
            <div class="mt-1 text-[11px] text-champagne bg-gold/10 border border-gold/30 rounded px-1.5 py-0.5 flex items-center justify-between gap-1">
              <span class="font-semibold text-gold">✨ Engraved (+${escapeHtml(it.personalization_fee_formatted || '$10.00')}):</span>
              <span class="truncate italic text-white/90">
                ${it.personalization_text ? escapeHtml(it.personalization_text) : (it.personalization_logo ? 'Custom Logo' : '')}
              </span>
            </div>
          ` : ""}
          <p class="mt-1 text-xs font-semibold text-gold">${escapeHtml(it.unit_price_formatted)}</p>
          <div class="mt-2 flex items-center justify-between">
            <div class="inline-flex items-center rounded-md border border-white/15 bg-obsidian">
              <button type="button" data-cart-qty-delta="-1" data-item-id="${it.cart_item_id}" data-qty="${it.quantity}" class="px-2 py-1 text-xs text-silver hover:text-champagne">-</button>
              <span class="px-2 text-xs tabular-nums text-champagne">${it.quantity}</span>
              <button type="button" data-cart-qty-delta="1" data-item-id="${it.cart_item_id}" data-qty="${it.quantity}" class="px-2 py-1 text-xs text-silver hover:text-champagne">+</button>
            </div>
            <button type="button" data-cart-remove="${it.cart_item_id}" class="text-xs text-silver/70 hover:text-red-400">Remove</button>
          </div>
        </div>
      </div>`
      )
      .join("");
  }

  async function postJson(endpoint, payload) {
    const res = await fetch(urlFor(endpoint), {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-CSRF-Token": CSRF,
      },
      body: JSON.stringify(Object.assign({ _csrf: CSRF }, payload)),
    });
    const data = await res.json();
    if (!res.ok || data.ok === false) {
      throw new Error(data.error || data.message || "Request failed");
    }
    return data;
  }

  function initCartActions() {
    document.querySelectorAll("[data-open-mini-cart]").forEach((btn) =>
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        openMiniCart();
      })
    );
    document.querySelectorAll("[data-close-mini-cart]").forEach((btn) =>
      btn.addEventListener("click", closeMiniCart)
    );

    document.addEventListener("click", async (e) => {
      const addBtn = e.target.closest("[data-add-to-cart]");
      if (addBtn) {
        e.preventDefault();
        const origHtml = addBtn.innerHTML;
        addBtn.disabled = true;
        addBtn.innerHTML = `<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-obsidian border-t-transparent"></span> Adding...`;
        try {
          const data = await postJson("/cart/add", {
            product_id: parseInt(addBtn.dataset.productId, 10),
            quantity: parseInt(addBtn.dataset.quantity || "1", 10),
            variant_id: addBtn.dataset.variantId ? parseInt(addBtn.dataset.variantId, 10) : null,
          });
          syncCartUI(data.cart);
          document.querySelectorAll("[data-cart-badge]").forEach((b) => {
            b.classList.remove("wb-badge-pop");
            void b.offsetWidth;
            b.classList.add("wb-badge-pop");
          });
          wbToast(data.message || "Added to bag");
          openMiniCart();
        } catch (err) {
          wbToast(err.message, "error");
        } finally {
          addBtn.disabled = false;
          addBtn.innerHTML = origHtml;
        }
        return;
      }

      const qtyBtn = e.target.closest("[data-cart-qty-delta]");
      if (qtyBtn) {
        const delta = parseInt(qtyBtn.dataset.cartQtyDelta, 10);
        const current = parseInt(qtyBtn.dataset.qty, 10);
        const id = parseInt(qtyBtn.dataset.itemId, 10);
        try {
          const data = await postJson("/cart/update", { cart_item_id: id, quantity: Math.max(0, current + delta) });
          syncCartUI(data.cart);
        } catch (err) {
          wbToast(err.message, "error");
        }
        return;
      }

      const remBtn = e.target.closest("[data-cart-remove]");
      if (remBtn) {
        const id = parseInt(remBtn.dataset.cartRemove, 10);
        try {
          const data = await postJson("/cart/remove", { cart_item_id: id });
          syncCartUI(data.cart);
          wbToast("Removed from bag", "info");
        } catch (err) {
          wbToast(err.message, "error");
        }
        return;
      }

      const wishBtn = e.target.closest("[data-toggle-wishlist]");
      if (wishBtn) {
        e.preventDefault();
        const pid = parseInt(wishBtn.dataset.toggleWishlist, 10);
        try {
          const data = await postJson("/wishlist/toggle", { product_id: pid });
          wishBtn.classList.toggle("text-gold", data.added);
          wishBtn.classList.toggle("border-gold", data.added);
          const svg = wishBtn.querySelector("svg");
          if (svg) svg.setAttribute("fill", data.added ? "currentColor" : "none");
          document.querySelectorAll("[data-wishlist-badge]").forEach((b) => {
            b.textContent = data.wishlist_count;
            b.classList.toggle("hidden", data.wishlist_count <= 0);
          });
          wbToast(data.added ? "Saved to Wishlist" : "Removed from Wishlist", "info");
        } catch (err) {
          wbToast(err.message, "error");
        }
      }
    });
  }

  // 7. Quick-View Luxury Modal
  window.closeQuickView = function () {
    const modal = document.getElementById("wb-quick-view");
    if (modal) modal.classList.add("hidden");
    document.body.style.overflow = "";
  };

  function initQuickView() {
    const modal = document.getElementById("wb-quick-view");
    if (!modal) return;
    document.querySelectorAll("[data-close-quick-view]").forEach((b) => b.addEventListener("click", closeQuickView));

    document.addEventListener("click", async (e) => {
      const btn = e.target.closest("[data-quick-view]");
      if (!btn) return;
      e.preventDefault();
      const slug = btn.dataset.quickView;
      const body = document.getElementById("wb-quick-view-body");
      modal.classList.remove("hidden");
      document.body.style.overflow = "hidden";
      body.innerHTML = `<div class="p-12 text-center text-silver text-sm">Loading blade specifications...</div>`;

      try {
        const res = await fetch(urlFor("/api/product/" + encodeURIComponent(slug)));
        const p = await res.json();
        if (!res.ok) throw new Error(p.error || "Unable to load product");

        const variantSelect =
          p.variants && p.variants.length
            ? `<div class="mt-4"><label class="block text-xs uppercase tracking-wider text-silver mb-1.5">Finish / Option</label>
               <select id="qv-variant" class="wb-select text-xs">${p.variants
                 .map((v) => `<option value="${v.id}">${escapeHtml(v.variant_name)} (${v.stock_quantity} left)</option>`)
                 .join("")}</select></div>`
            : "";

        body.innerHTML = `
          <div class="grid md:grid-cols-2 gap-6 items-start">
            <div class="overflow-hidden rounded-xl border border-gold/20 bg-obsidian aspect-[4/3]">
              <img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}" class="h-full w-full object-cover">
            </div>
            <div>
              <p class="wb-label">${escapeHtml(p.category_name)} · ${escapeHtml(p.sku)}</p>
              <h3 class="mt-2 font-serif text-2xl text-champagne">${escapeHtml(p.name)}</h3>
              <div class="mt-3 flex items-baseline gap-3">
                <span class="text-xl font-semibold text-gold">${escapeHtml(p.formatted_price)}</span>
                ${p.formatted_original ? `<span class="text-sm text-silver line-through">${escapeHtml(p.formatted_original)}</span>` : ""}
              </div>
              <p class="mt-3 text-sm text-silver leading-relaxed">${escapeHtml(p.short_description || "")}</p>
              <dl class="mt-4 grid grid-cols-2 gap-2 rounded-lg border border-white/10 bg-obsidian/60 p-3 text-xs">
                <div><dt class="text-silver/70">Steel</dt><dd class="text-champagne font-medium">${escapeHtml(p.blade_material || "Damascus Steel")}</dd></div>
                <div><dt class="text-silver/70">Handle</dt><dd class="text-champagne font-medium">${escapeHtml(p.handle_material || "Stabilized Wood")}</dd></div>
                <div><dt class="text-silver/70">Blade Length</dt><dd class="text-champagne font-medium">${escapeHtml(p.blade_length || "—")}</dd></div>
                <div><dt class="text-silver/70">Availability</dt><dd class="${p.available_stock > 0 ? "text-emerald-400" : "text-red-400"} font-medium">${p.available_stock > 0 ? p.available_stock + " Ready to Ship" : "Out of Stock"}</dd></div>
              </dl>
              ${variantSelect}
              <div class="mt-5 flex flex-wrap gap-3">
                <button type="button" id="qv-add-btn" ${p.available_stock <= 0 ? "disabled" : ""} class="wb-btn-primary wb-sheen flex-1 text-xs">Add to Bag</button>
                <a href="${escapeHtml(p.product_url)}" class="wb-btn-ghost text-xs">Full Specifications</a>
              </div>
            </div>
          </div>`;

        document.getElementById("qv-add-btn")?.addEventListener("click", async () => {
          const vSel = document.getElementById("qv-variant");
          try {
            const r = await postJson("/cart/add", {
              product_id: p.id,
              quantity: 1,
              variant_id: vSel ? parseInt(vSel.value, 10) : null,
            });
            syncCartUI(r.cart);
            closeQuickView();
            wbToast("Added to bag");
            openMiniCart();
          } catch (err) {
            wbToast(err.message, "error");
          }
        });
      } catch (err) {
        body.innerHTML = `<div class="p-8 text-center text-red-400 text-sm">${escapeHtml(err.message)}</div>`;
      }
    });
  }

  // 8. Product Detail Gallery, Zoom & Fullscreen Lightbox + Carousels
  window.closeLightbox = function () {
    document.getElementById("wb-lightbox")?.classList.add("hidden");
  };

  function initProductGalleryAndCarousels() {
    const mainImg = document.getElementById("wb-main-product-img");
    const zoomContainer = document.getElementById("wb-zoom-stage");
    const lightbox = document.getElementById("wb-lightbox");
    const lightboxImg = document.getElementById("wb-lightbox-img");

    if (mainImg) {
      document.querySelectorAll("[data-gallery-thumb]").forEach((thumb) => {
        thumb.addEventListener("click", () => {
          mainImg.src = thumb.dataset.galleryThumb;
          document.querySelectorAll("[data-gallery-thumb]").forEach((t) => t.classList.remove("border-gold"));
          thumb.classList.add("border-gold");
        });
      });

      if (zoomContainer) {
        zoomContainer.addEventListener("mousemove", (e) => {
          const rect = zoomContainer.getBoundingClientRect();
          const x = ((e.clientX - rect.left) / rect.width) * 100;
          const y = ((e.clientY - rect.top) / rect.height) * 100;
          mainImg.style.transformOrigin = `${x}% ${y}%`;
          mainImg.style.transform = "scale(1.65)";
        });
        zoomContainer.addEventListener("mouseleave", () => {
          mainImg.style.transformOrigin = "center center";
          mainImg.style.transform = "scale(1)";
        });
        zoomContainer.addEventListener("click", () => {
          if (lightbox && lightboxImg) {
            lightboxImg.src = mainImg.src;
            lightbox.classList.remove("hidden");
          }
        });
      }
    }

    document.querySelectorAll("[data-close-lightbox]").forEach((b) => b.addEventListener("click", closeLightbox));

    // Product Carousel Prev/Next
    document.querySelectorAll("[data-carousel-wrap]").forEach((wrap) => {
      const track = wrap.querySelector("[data-carousel-track]");
      if (!track) return;
      wrap.querySelector("[data-carousel-prev]")?.addEventListener("click", () => {
        track.scrollBy({ left: -340, behavior: "smooth" });
      });
      wrap.querySelector("[data-carousel-next]")?.addEventListener("click", () => {
        track.scrollBy({ left: 340, behavior: "smooth" });
      });
    });
  }

  // 9. Checkout Dynamic Shipping & Compliance Calculator
  function initCheckoutQuote() {
    const countrySelect = document.getElementById("checkout-country");
    if (!countrySelect) return;

    const submitBtn = document.getElementById("checkout-submit-btn");
    const errorBox = document.getElementById("checkout-shipping-alert");

    let quoteVersion = 0;
    async function refreshQuote() {
      const version = ++quoteVersion;
      const country = countrySelect.value;
      if (submitBtn) submitBtn.disabled = true;
      try {
        const res = await fetch(urlFor("/api/checkout/quote?country=" + encodeURIComponent(country)));
        const q = await res.json();
        if (version !== quoteVersion) return;
        if (!res.ok || typeof q.allowed !== "boolean") throw new Error("Invalid shipping quote");
        const setTxt = (id, v) => {
          const el = document.getElementById(id);
          if (el) el.textContent = v;
        };
        setTxt("co-shipping", q.shipping_formatted);
        setTxt("co-tax", q.tax_formatted);
        setTxt("co-grand-total", q.grand_total_formatted);
        setTxt("co-required-advance", q.required_advance_formatted);
        setTxt("co-carrier", q.carrier ? `${q.carrier} (${q.estimated_days})` : "Unavailable");

        if (!q.allowed) {
          if (errorBox) {
            errorBox.textContent = q.reason || "Shipping restricted for selected destination.";
            errorBox.classList.remove("hidden");
          }
          if (submitBtn) submitBtn.disabled = true;
        } else {
          if (errorBox) errorBox.classList.add("hidden");
          if (submitBtn) {
            submitBtn.disabled = submitBtn.dataset.noBanks === "1";
          }
        }
      } catch (_) {
        if (version !== quoteVersion) return;
        if (errorBox) {
          errorBox.textContent = "We couldn't refresh shipping. Please select your country again or reload this page.";
          errorBox.classList.remove("hidden");
        }
      }
    }

    countrySelect.addEventListener("change", refreshQuote);
    refreshQuote();
  }

  // 10. Password Visibility Toggle & Newsletter AJAX
  function initUtilityControls() {
    document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const target = document.getElementById(btn.dataset.togglePassword);
        if (!target) return;
        target.type = target.type === "password" ? "text" : "password";
      });
    });

    document.querySelectorAll("[data-newsletter-form]").forEach((form) => {
      form.addEventListener("submit", async (e) => {
        e.preventDefault();
        const email = form.querySelector('input[name="email"]')?.value || "";
        try {
          const res = await postJson("/newsletter/subscribe", { email, source: form.dataset.source || "footer" });
          wbToast(res.message || "Subscribed!");
          form.reset();
        } catch (err) {
          wbToast(err.message, "error");
        }
      });
    });
  }

  // 11. Progressive AJAX Catalog Filtering & Variant Price Live Sync
  function initCatalogAndVariants() {
    const filterForm = document.querySelector("[data-catalog-filter-form]");
    const resultsWrap = document.getElementById("wb-catalog-results");
    if (filterForm && resultsWrap) {
      filterForm.querySelectorAll("select").forEach((sel) => {
        sel.addEventListener("change", () => runAjaxFilter(filterForm, resultsWrap));
      });
      filterForm.addEventListener("submit", (e) => {
        e.preventDefault();
        runAjaxFilter(filterForm, resultsWrap);
      });
    }

    const vSelect = document.getElementById("pd-variant");
    if (vSelect) {
      vSelect.addEventListener("change", () => {
        const opt = vSelect.options[vSelect.selectedIndex];
        const priceEl = document.querySelector(".text-3xl.font-semibold.text-gold");
        if (opt && opt.dataset.price && priceEl) {
          priceEl.textContent = opt.dataset.price;
        }
      });
    }
  }

  async function runAjaxFilter(form, wrap) {
    const params = new URLSearchParams(new FormData(form));
    const url = form.getAttribute("action") + "?" + params.toString();
    wrap.style.opacity = "0.55";
    try {
      const res = await fetch(url, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } });
      const data = await res.json();
      if (data.html !== undefined) {
        if (data.html.trim() === "") {
          wrap.innerHTML = `<div class="wb-card p-12 text-center"><h2 class="font-serif text-3xl text-champagne">No Blades Matched Your Criteria</h2><p class="mt-2 text-sm text-silver">Try adjusting your filters or search query.</p></div>`;
        } else {
          wrap.innerHTML = `<div id="wb-catalog-grid" class="grid grid-cols-2 gap-3 sm:gap-6 xl:grid-cols-3">${data.html}</div>`;
        }
        window.history.replaceState({}, "", url);
      }
    } catch (_) {
      form.submit();
    } finally {
      wrap.style.opacity = "1";
    }
  }

  // 12. Customer Light / Dark Theme Switcher
  function initThemeToggle() {
    const root = document.documentElement;
    const applyTheme = (mode) => {
      const isLight = mode === "light";
      root.classList.toggle("theme-light", isLight);
      root.classList.toggle("theme-dark", !isLight);
      root.classList.toggle("dark", !isLight);

      document.querySelectorAll("[data-theme-icon-sun]").forEach((el) => {
        el.classList.toggle("hidden", isLight);
      });
      document.querySelectorAll("[data-theme-icon-moon]").forEach((el) => {
        el.classList.toggle("hidden", !isLight);
      });
      document.querySelectorAll("[data-theme-label]").forEach((el) => {
        el.textContent = isLight ? "Switch to Dark" : "Switch to Light";
      });
      document.querySelectorAll("[data-theme-current]").forEach((el) => {
        el.textContent = isLight ? "Light Mode" : "Dark Mode";
      });
      document.querySelectorAll("[data-theme-select]").forEach((btn) => {
        const active = btn.dataset.themeSelect === mode;
        btn.setAttribute("aria-pressed", active ? "true" : "false");
        btn.classList.toggle("border-gold", active);
        btn.classList.toggle("bg-gold/15", active);
        btn.classList.toggle("text-gold", active);
      });

      try {
        localStorage.setItem("wb_theme", mode);
      } catch (_) {}
      document.cookie = `wb_theme=${mode}; path=/; max-age=31536000; SameSite=Lax`;
    };

    let current = root.classList.contains("theme-light") ? "light" : "dark";
    try {
      const saved = localStorage.getItem("wb_theme");
      if (saved === "light" || saved === "dark") {
        current = saved;
      }
    } catch (_) {}
    applyTheme(current);

    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const next = root.classList.contains("theme-light") ? "dark" : "light";
        applyTheme(next);
        window.wbToast?.(next === "light" ? "Switched to Light Theme" : "Switched to Dark Theme", "info");
      });
    });

    document.querySelectorAll("[data-theme-select]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const target = btn.dataset.themeSelect === "light" ? "light" : "dark";
        applyTheme(target);
        window.wbToast?.(target === "light" ? "Switched to Light Theme" : "Switched to Dark Theme", "info");
      });
    });
  }

  // 13. Whole-Site Luxury Motion Suite (Parallax, 3D Card Tilt, Magnetic CTAs, Cursor Glow, Progress Hairline)
  function initLuxuryMotionSuite() {
    const cfg = window.WB_ANIM || {};
    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const isFinePointer = window.matchMedia("(hover: hover) and (pointer: fine)").matches;
    const mul = cfg.intensity === "dramatic" ? 1.45 : cfg.intensity === "subtle" ? 0.55 : 1.0;

    // A. Scroll Progress Hairline & Controlled Parallax
    const progressEl = document.getElementById("wb-scroll-progress");
    const parallaxNodes = !reduced && cfg.parallax !== false ? Array.from(document.querySelectorAll("[data-parallax]")) : [];

    if (progressEl || parallaxNodes.length) {
      let ticking = false;
      const updateScrollEffects = () => {
        ticking = false;
        const docH = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        if (progressEl) {
          const ratio = Math.min(1, Math.max(0, window.scrollY / docH));
          progressEl.style.transform = `scaleX(${ratio.toFixed(4)})`;
        }
        if (parallaxNodes.length) {
          const vh = window.innerHeight || 800;
          parallaxNodes.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.bottom < -120 || rect.top > vh + 120) return;
            const spd = parseFloat(el.dataset.parallaxSpeed || "0.12") * mul;
            const centerOffset = rect.top + rect.height * 0.5 - vh * 0.5;
            const shiftY = -centerOffset * spd;
            el.style.transform = `translate3d(0, ${shiftY.toFixed(2)}px, 0)`;
          });
        }
      };
      window.addEventListener(
        "scroll",
        () => {
          if (!ticking) {
            ticking = true;
            requestAnimationFrame(updateScrollEffects);
          }
        },
        { passive: true }
      );
      updateScrollEffects();
    }

    if (reduced || !isFinePointer) return;

    // B. Interactive Ambient Cursor Glow
    const glow = document.getElementById("wb-cursor-glow");
    if (glow && cfg.cursorGlow !== false) {
      let gx = -500;
      let gy = -500;
      let tx = -500;
      let ty = -500;
      let active = false;

      window.addEventListener(
        "mousemove",
        (e) => {
          tx = e.clientX - 220;
          ty = e.clientY - 220;
          if (!active) {
            active = true;
            glow.classList.add("is-active");
            gx = tx;
            gy = ty;
          }
        },
        { passive: true }
      );
      document.addEventListener("mouseleave", () => {
        active = false;
        glow.classList.remove("is-active");
      });

      const tickGlow = () => {
        if (active) {
          gx += (tx - gx) * 0.14;
          gy += (ty - gy) * 0.14;
          glow.style.transform = `translate3d(${gx.toFixed(1)}px, ${gy.toFixed(1)}px, 0)`;
        }
        requestAnimationFrame(tickGlow);
      };
      requestAnimationFrame(tickGlow);
    }

    // C. Smart Delegated 3D Card Micro-Tilt + Specular Highlight
    if (cfg.cardTilt !== false) {
      const maxTilt = 5.2 * mul;
      let lastTilted = null;

      document.addEventListener(
        "mousemove",
        (e) => {
          const card = e.target.closest(".wb-card-tilt");
          if (lastTilted && lastTilted !== card) {
            lastTilted.classList.remove("is-tilting");
            lastTilted.style.transform = "";
            lastTilted = null;
          }
          if (!card) return;
          lastTilted = card;
          card.classList.add("is-tilting");
          const rect = card.getBoundingClientRect();
          const px = (e.clientX - rect.left) / Math.max(1, rect.width);
          const py = (e.clientY - rect.top) / Math.max(1, rect.height);
          const rx = (0.5 - py) * (maxTilt * 2);
          const ry = (px - 0.5) * (maxTilt * 2);
          card.style.transform = `perspective(950px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translate3d(0, -4px, 0)`;
          card.style.setProperty("--gx", `${(px * 100).toFixed(1)}%`);
          card.style.setProperty("--gy", `${(py * 100).toFixed(1)}%`);
        },
        { passive: true }
      );

      document.addEventListener("mouseleave", () => {
        if (lastTilted) {
          lastTilted.classList.remove("is-tilting");
          lastTilted.style.transform = "";
          lastTilted = null;
        }
      });
    }

    // D. Subtle Magnetic Luxury CTAs
    if (cfg.magnetic !== false) {
      const pullMax = 6 * mul;
      let lastMag = null;

      document.addEventListener(
        "mousemove",
        (e) => {
          const btn = e.target.closest(".wb-btn-primary, .wb-btn-secondary, .wb-magnetic");
          if (lastMag && lastMag !== btn) {
            lastMag.style.transform = "";
            lastMag = null;
          }
          if (!btn || btn.disabled) return;
          lastMag = btn;
          const rect = btn.getBoundingClientRect();
          const dx = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 2 * pullMax;
          const dy = ((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 2 * pullMax;
          btn.style.transform = `translate3d(${dx.toFixed(2)}px, ${dy.toFixed(2)}px, 0)`;
        },
        { passive: true }
      );

      document.addEventListener("mouseleave", () => {
        if (lastMag) {
          lastMag.style.transform = "";
          lastMag = null;
        }
      });
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    initStickyHeader();
    initThemeToggle();
    initReveals();
    initTickers();
    initDrawers();
    initCartActions();
    initQuickView();
    initProductGalleryAndCarousels();
    initCheckoutQuote();
    initUtilityControls();
    initCatalogAndVariants();
    initLuxuryMotionSuite();
    window.addEventListener("resize", initTickers);
  });
})();

