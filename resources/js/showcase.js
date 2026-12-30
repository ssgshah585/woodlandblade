/**
 * WOODLAND BLADE — 60 FPS 3D Mirror Showcase Physics Engine
 * Shared by Storefront Hero Showroom & Admin Studio Live Preview.
 * GPU-composited transforms, damped spring interpolation, mouse-drag & mobile touch inertia,
 * optical obsidian mirror reflections, hover-to-focus speed damping, and reduced-motion support.
 */
(function (global) {
  "use strict";

  const clamp = (v, min, max) => Math.max(min, Math.min(max, v));
  const lerp = (a, b, t) => a + (b - a) * t;

  class WbMirrorShowcase {
    constructor(root) {
      this.root = root;
      this.stage = root.querySelector("[data-mirror-stage]");
      this.items = Array.from(root.querySelectorAll("[data-mirror-item]"));
      this.dotsWrap = root.querySelector("[data-mirror-dots]");
      this.playBtn = root.querySelector("[data-mirror-toggle-play]");
      this.prevBtn = root.querySelector("[data-mirror-prev]");
      this.nextBtn = root.querySelector("[data-mirror-next]");

      // HUD nodes
      this.hudCat = root.querySelector("[data-mirror-hud-cat]");
      this.hudIndex = root.querySelector("[data-mirror-hud-index]");
      this.hudTitle = root.querySelector("[data-mirror-hud-title]");
      this.hudMeta = root.querySelector("[data-mirror-hud-meta]");
      this.hudPrice = root.querySelector("[data-mirror-hud-price]");
      this.hudOrig = root.querySelector("[data-mirror-hud-orig]");
      this.hudLink = root.querySelector("[data-mirror-hud-link]");
      this.hudCart = root.querySelector("[data-mirror-hud-cart]");

      if (!this.stage || this.items.length === 0) return;

      this.config = this.parseConfig(root.dataset.config);
      this.products = this.items.map((el) => {
        try {
          return JSON.parse(el.dataset.product || "{}");
        } catch (_) {
          return {};
        }
      });

      this.count = this.items.length;
      this.stepRad = (Math.PI * 2) / Math.max(1, this.count);

      // Continuous phase angle in radians (card idx 0 faces front at phase = 0)
      this.phase = 0;
      this.targetPhase = null; // non-null while snapping or clicking a blade
      this.velocity = 0;
      this.hoverSlowdown = 1;
      this.isHovered = false;
      this.isDragging = false;
      this.dragAxisLocked = null;
      this.startX = 0;
      this.startY = 0;
      this.lastDragX = 0;
      this.dragMoved = 0;
      this.activeIndex = 0;
      this.manualPaused = false;
      this.rafId = null;
      this.lastTs = performance.now();
      this.reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

      this.buildDots();
      this.applyVisualFlags();
      this.bindEvents();
      this.syncHud(0, true);
      this.startLoop();
    }

    parseConfig(raw) {
      const defaults = {
        style: "orbital_mirror",
        speedFactor: 48,
        autoRotate: true,
        reflection: true,
        floatMotion: true,
        rotation3d: true,
        intensity: "luxury",
      };
      try {
        return Object.assign(defaults, JSON.parse(raw || "{}"));
      } catch (_) {
        return defaults;
      }
    }

    updateConfig(next) {
      this.config = Object.assign({}, this.config, next);
      this.applyVisualFlags();
    }

    applyVisualFlags() {
      const reflectOn = !!this.config.reflection;
      this.root.classList.toggle("is-reflection-off", !reflectOn);
      this.root.dataset.showcaseStyle = this.config.style || "orbital_mirror";
      if (this.playBtn) {
        this.playBtn.classList.toggle("opacity-50", !this.config.autoRotate || this.manualPaused);
        this.playBtn.setAttribute("aria-pressed", this.manualPaused ? "true" : "false");
        const iconPlay = this.playBtn.querySelector("[data-icon-play]");
        const iconPause = this.playBtn.querySelector("[data-icon-pause]");
        const paused = !this.config.autoRotate || this.manualPaused;
        if (iconPlay && iconPause) {
          iconPlay.classList.toggle("hidden", !paused);
          iconPause.classList.toggle("hidden", paused);
        }
      }
    }

    buildDots() {
      if (!this.dotsWrap) return;
      this.dotsWrap.innerHTML = "";
      this.dots = [];
      for (let i = 0; i < this.count; i++) {
        const b = document.createElement("button");
        b.type = "button";
        b.className = "wb-mirror-dot";
        b.setAttribute("aria-label", `Showcase item ${i + 1}`);
        b.addEventListener("click", () => this.focusIndex(i));
        this.dotsWrap.appendChild(b);
        this.dots.push(b);
      }
    }

    focusIndex(idx) {
      const wrappedTarget = -idx * this.stepRad;
      // Find nearest periodic equivalent relative to current phase
      const twoPi = Math.PI * 2;
      let diff = ((wrappedTarget - this.phase) % twoPi + twoPi) % twoPi;
      if (diff > Math.PI) diff -= twoPi;
      this.targetPhase = this.phase + diff;
      this.velocity = 0;
    }

    step(deltaIdx) {
      const next = (this.activeIndex + deltaIdx + this.count) % this.count;
      this.focusIndex(next);
    }

    bindEvents() {
      // Stage hover: smart damping slows showcase down gently on focus
      this.stage.addEventListener("mouseenter", () => {
        this.isHovered = true;
      });
      this.stage.addEventListener("mouseleave", () => {
        this.isHovered = false;
      });

      // Mouse drag
      this.stage.addEventListener("mousedown", (e) => {
        if (e.button !== 0 || e.target.closest("button, a")) return;
        this.isDragging = true;
        this.targetPhase = null;
        this.startX = e.clientX;
        this.lastDragX = e.clientX;
        this.dragMoved = 0;
        this.stage.classList.add("is-grabbing");
      });

      window.addEventListener("mousemove", (e) => {
        if (!this.isDragging) return;
        const dx = e.clientX - this.lastDragX;
        this.lastDragX = e.clientX;
        this.dragMoved += Math.abs(dx);
        const w = Math.max(280, this.stage.clientWidth);
        const deltaRad = (dx / w) * 3.1;
        this.phase += deltaRad;
        this.velocity = deltaRad * 26;
      });

      window.addEventListener("mouseup", () => {
        if (!this.isDragging) return;
        this.isDragging = false;
        this.stage.classList.remove("is-grabbing");
        if (Math.abs(this.velocity) < 0.35 && this.dragMoved > 4) {
          this.snapNearest();
        }
      });

      // Mobile touch swipe (locks axis cleanly so vertical page scroll isn't blocked)
      this.stage.addEventListener(
        "touchstart",
        (e) => {
          if (e.touches.length !== 1) return;
          this.startX = e.touches[0].clientX;
          this.startY = e.touches[0].clientY;
          this.lastDragX = this.startX;
          this.dragMoved = 0;
          this.dragAxisLocked = null;
          this.targetPhase = null;
        },
        { passive: true }
      );

      this.stage.addEventListener(
        "touchmove",
        (e) => {
          if (e.touches.length !== 1) return;
          const cx = e.touches[0].clientX;
          const cy = e.touches[0].clientY;
          if (!this.dragAxisLocked) {
            const adx = Math.abs(cx - this.startX);
            const ady = Math.abs(cy - this.startY);
            if (adx < 6 && ady < 6) return;
            this.dragAxisLocked = adx >= ady ? "x" : "y";
          }
          if (this.dragAxisLocked === "x") {
            if (e.cancelable) e.preventDefault();
            this.isDragging = true;
            const dx = cx - this.lastDragX;
            this.lastDragX = cx;
            this.dragMoved += Math.abs(dx);
            const w = Math.max(260, this.stage.clientWidth);
            const deltaRad = (dx / w) * 3.4;
            this.phase += deltaRad;
            this.velocity = deltaRad * 28;
          }
        },
        { passive: false }
      );

      this.stage.addEventListener("touchend", () => {
        if (this.isDragging) {
          this.isDragging = false;
          if (Math.abs(this.velocity) < 0.35) this.snapNearest();
        }
        this.dragAxisLocked = null;
      });

      // Card clicks: focus surrounding blade smoothly or navigate if already centered
      this.items.forEach((item, idx) => {
        item.addEventListener("click", (e) => {
          if (this.dragMoved > 8) {
            e.preventDefault();
            return;
          }
          if (idx !== this.activeIndex) {
            e.preventDefault();
            this.focusIndex(idx);
          }
        });
      });

      this.prevBtn?.addEventListener("click", () => this.step(-1));
      this.nextBtn?.addEventListener("click", () => this.step(1));

      this.playBtn?.addEventListener("click", () => {
        this.manualPaused = !this.manualPaused;
        this.applyVisualFlags();
      });

      this.root.addEventListener("keydown", (e) => {
        if (e.key === "ArrowLeft") this.step(-1);
        if (e.key === "ArrowRight") this.step(1);
      });
    }

    snapNearest() {
      const idx = Math.round(-this.phase / this.stepRad);
      this.targetPhase = -idx * this.stepRad;
    }

    syncHud(idx, force = false) {
      if (!force && idx === this.activeIndex) return;
      this.activeIndex = idx;
      const p = this.products[idx] || {};

      if (this.hudCat) this.hudCat.textContent = p.category || "Damascus Steel";
      if (this.hudIndex) {
        const num = String(idx + 1).padStart(2, "0");
        const tot = String(this.count).padStart(2, "0");
        this.hudIndex.textContent = `${num} / ${tot}`;
      }
      if (this.hudTitle) {
        this.hudTitle.classList.add("is-swapping");
        setTimeout(() => {
          this.hudTitle.textContent = p.name || "";
          this.hudTitle.classList.remove("is-swapping");
        }, force ? 0 : 90);
      }
      if (this.hudMeta) this.hudMeta.textContent = p.meta || "";
      if (this.hudPrice) this.hudPrice.textContent = p.price || "";
      if (this.hudOrig) {
        if (p.discount > 0 && p.originalPrice) {
          this.hudOrig.textContent = p.originalPrice;
          this.hudOrig.classList.remove("hidden");
        } else {
          this.hudOrig.classList.add("hidden");
        }
      }
      if (this.hudLink && p.url) this.hudLink.setAttribute("href", p.url);
      if (this.hudCart) {
        this.hudCart.dataset.productId = String(p.id || "");
        this.hudCart.disabled = !p.available;
        const lbl = this.hudCart.querySelector("[data-hud-cart-text]");
        if (lbl) lbl.textContent = p.available ? "Add to Bag" : "Sold Out";
      }

      if (this.dots) {
        this.dots.forEach((d, di) => d.classList.toggle("is-active", di === idx));
      }
    }

    startLoop() {
      const render = (now) => {
        const dt = Math.min(0.05, Math.max(0.001, (now - this.lastTs) / 1000));
        this.lastTs = now;

        const style = this.config.style || "orbital_mirror";
        const speedNorm = clamp((Number(this.config.speedFactor) || 48) / 100, 0.08, 1.0);
        // Base angular speed in rad/s (around 0.08 to 0.58 rad/s)
        const baseRadPerSec = 0.06 + speedNorm * 0.44;
        const canAuto = !!this.config.autoRotate && !this.manualPaused && !this.reducedMotion;

        // Smooth hover-to-focus deceleration (slows smoothly toward 0.14x or pause on center)
        const targetSlow = this.isHovered ? 0.06 : 1.0;
        this.hoverSlowdown = lerp(this.hoverSlowdown, targetSlow, 1 - Math.exp(-8 * dt));

        if (!this.isDragging) {
          if (this.targetPhase !== null) {
            this.phase = lerp(this.phase, this.targetPhase, 1 - Math.exp(-9 * dt));
            if (Math.abs(this.targetPhase - this.phase) < 0.0025) {
              this.phase = this.targetPhase;
              this.targetPhase = null;
            }
          } else {
            if (Math.abs(this.velocity) > 0.01) {
              this.phase += this.velocity * dt;
              this.velocity *= Math.exp(-4.2 * dt);
              if (Math.abs(this.velocity) < 0.08 && !canAuto) {
                this.velocity = 0;
                this.snapNearest();
              }
            } else if (canAuto) {
              this.phase -= baseRadPerSec * this.hoverSlowdown * dt;
            }
          }
        }

        this.layoutItems(now / 1000, style);
        this.rafId = requestAnimationFrame(render);
      };
      this.rafId = requestAnimationFrame(render);
    }

    layoutItems(tSec, style) {
      const stageW = Math.max(260, this.stage.clientWidth);
      const isCompact = stageW < 460;
      const rx = isCompact ? stageW * 0.25 : stageW * 0.27;
      const rz = style === "royal_pedestal" ? (isCompact ? 115 : 160) : style === "floating_arc" ? (isCompact ? 105 : 145) : isCompact ? 115 : 170;

      const floatOn = !!this.config.floatMotion && !this.reducedMotion;
      const rotOn = !!this.config.rotation3d && !this.reducedMotion;
      const intensityMul =
        this.config.intensity === "dramatic" ? 1.32 : this.config.intensity === "subtle" ? 0.62 : 1.0;

      let bestIdx = 0;
      let bestDepth = -Infinity;

      for (let i = 0; i < this.count; i++) {
        const theta = this.phase + i * this.stepRad;
        const sinT = Math.sin(theta);
        const cosT = Math.cos(theta); // +1 = front center, -1 = far back

        if (cosT > bestDepth) {
          bestDepth = cosT;
          bestIdx = i;
        }

        // Depth normalized 0 (back) .. 1 (front)
        const depthNorm = (cosT + 1) * 0.5;
        const x = sinT * rx;
        const z = cosT * rz;

        // Vertical positioning: arc lifts flank blades gracefully or keeps level
        let y = (1 - depthNorm) * (style === "floating_arc" ? -26 : -10);
        if (floatOn) {
          const floatAmp = (style === "floating_arc" ? 9 : 6) * intensityMul;
          y += Math.sin(tSec * 1.45 + i * 1.25) * floatAmp * (0.45 + depthNorm * 0.55);
        }

        // Scale & opacity gradients between focal blade and depth blades
        const minScale = isCompact ? 0.52 : 0.56;
        const maxScale = style === "royal_pedestal" ? 1.12 : 1.06;
        const scale = minScale + Math.pow(depthNorm, 1.35) * (maxScale - minScale);
        const opacity = clamp(0.14 + Math.pow(depthNorm, 1.7) * 0.86, 0.14, 1);

        // Subtle 3D perspective turn & autonomous micro-rotation
        let rotY = -sinT * (style === "royal_pedestal" ? 34 : 26);
        let rotX = (1 - depthNorm) * -5;
        if (rotOn) {
          rotY += Math.sin(tSec * 0.9 + i) * 5.5 * intensityMul * depthNorm;
          rotX += Math.cos(tSec * 0.75 + i) * 2.2 * intensityMul * depthNorm;
        }

        const el = this.items[i];
        el.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, ${z.toFixed(2)}px) rotateY(${rotY.toFixed(2)}deg) rotateX(${rotX.toFixed(2)}deg) scale(${scale.toFixed(4)})`;
        el.style.opacity = opacity.toFixed(3);
        el.style.zIndex = String(Math.round(depthNorm * 100));

        // Soft optical blur on recessed rear items for genuine depth-of-field
        const blurPx = depthNorm < 0.55 ? ((0.55 - depthNorm) * 4.2).toFixed(2) : "0";
        el.style.filter = blurPx !== "0" ? `blur(${blurPx}px) brightness(${(0.55 + depthNorm * 0.45).toFixed(2)})` : "none";
        el.classList.toggle("is-centerpiece", cosT > 0.82);
      }

      if (bestIdx !== this.activeIndex) {
        this.syncHud(bestIdx, false);
      }
    }
  }

  global.WbShowcaseRegistry = global.WbShowcaseRegistry || [];
  global.initWbMirrorShowcases = function () {
    document.querySelectorAll("[data-mirror-showcase]").forEach((el) => {
      if (el.dataset.wbInitialized === "1") return;
      el.dataset.wbInitialized = "1";
      const instance = new WbMirrorShowcase(el);
      global.WbShowcaseRegistry.push(instance);
    });
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", global.initWbMirrorShowcases);
  } else {
    global.initWbMirrorShowcases();
  }
})(window);

