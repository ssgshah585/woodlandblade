/**
 * WOODLAND BLADE — Admin Dashboard Charts, UX & Controls
 * Pure Canvas interactive visualization + confirmation & clipboard utilities.
 */
(function () {
  "use strict";

  // 1. Mobile Admin Sidebar Drawer
  function initSidebar() {
    const sidebar = document.getElementById("admin-sidebar");
    const openBtn = document.getElementById("admin-menu-open");
    const backdrop = document.getElementById("admin-sidebar-backdrop");
    if (!sidebar || !openBtn) return;

    const close = () => {
      sidebar.classList.add("-translate-x-full");
      backdrop?.classList.add("hidden");
    };
    openBtn.addEventListener("click", () => {
      sidebar.classList.remove("-translate-x-full");
      backdrop?.classList.remove("hidden");
    });
    backdrop?.addEventListener("click", close);
  }

  // 2. Copy Buttons & Confirm Dialogs
  function initActions() {
    document.addEventListener("click", async (e) => {
      const copyBtn = e.target.closest("[data-copy-text]");
      if (copyBtn) {
        const text = copyBtn.dataset.copyText;
        try {
          await navigator.clipboard.writeText(text);
          const prev = copyBtn.textContent;
          copyBtn.textContent = "Copied!";
          setTimeout(() => (copyBtn.textContent = prev), 1800);
        } catch (_) {
          prompt("Copy link:", text);
        }
      }
    });

    document.querySelectorAll("form[data-confirm]").forEach((form) => {
      form.addEventListener("submit", (e) => {
        if (!window.confirm(form.dataset.confirm || "Are you sure?")) {
          e.preventDefault();
        }
      });
    });

    // Unsaved changes warning
    document.querySelectorAll("form[data-warn-unsaved]").forEach((form) => {
      let dirty = false;
      form.addEventListener("input", () => (dirty = true));
      form.addEventListener("submit", () => (dirty = false));
      window.addEventListener("beforeunload", (e) => {
        if (dirty) {
          e.preventDefault();
          e.returnValue = "";
        }
      });
    });

    // Password reveal toggle
    document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const inp = document.getElementById(btn.dataset.togglePassword);
        if (inp) inp.type = inp.type === "password" ? "text" : "password";
      });
    });
  }

  // 3. Pure-Canvas Multi-Series Revenue & Profit Line/Bar Chart
  function renderLineChart(canvas) {
    const raw = canvas.dataset.chartSeries;
    if (!raw) return;
    let series = [];
    try {
      series = JSON.parse(raw);
    } catch (_) {
      return;
    }
    const ctx = canvas.getContext("2d");
    const dpr = window.devicePixelRatio || 1;
    const width = canvas.parentElement.clientWidth || 640;
    const height = parseInt(canvas.dataset.height || "260", 10);
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = width + "px";
    canvas.style.height = height + "px";
    ctx.scale(dpr, dpr);

    ctx.clearRect(0, 0, width, height);
    if (!series.length) {
      ctx.fillStyle = "#AAB2B4";
      ctx.font = "13px system-ui, sans-serif";
      ctx.textAlign = "center";
      ctx.fillText("No verified financial activity in selected date range.", width / 2, height / 2);
      return;
    }

    const pad = { top: 24, right: 20, bottom: 34, left: 58 };
    const cw = width - pad.left - pad.right;
    const ch = height - pad.top - pad.bottom;

    const prefix = canvas.dataset.chartPrefix ?? "$";
    const vals = [];
    series.forEach((p) => {
      vals.push(p.revenue || 0, p.net_profit || 0, p.expenses || 0);
    });
    const minFloor = prefix === "" ? 4 : 100;
    const maxVal = Math.max(minFloor, ...vals) * 1.12;
    const minVal = Math.min(0, ...vals);
    const span = maxVal - minVal || 1;

    const yFor = (v) => pad.top + ch - ((v - minVal) / span) * ch;
    const xFor = (i) => (series.length === 1 ? pad.left + cw / 2 : pad.left + (i / (series.length - 1)) * cw);

    // Grid lines
    ctx.strokeStyle = "rgba(255,255,255,0.07)";
    ctx.lineWidth = 1;
    ctx.fillStyle = "#AAB2B4";
    ctx.font = "11px system-ui, sans-serif";
    ctx.textAlign = "right";
    for (let i = 0; i <= 4; i++) {
      const val = minVal + (span * i) / 4;
      const y = yFor(val);
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(width - pad.right, y);
      ctx.stroke();
      ctx.fillText(prefix + Math.round(val).toLocaleString(), pad.left - 8, y + 4);
    }

    // X labels (up to 7 evenly spaced)
    ctx.textAlign = "center";
    const step = Math.max(1, Math.ceil(series.length / 7));
    series.forEach((p, idx) => {
      if (idx % step === 0 || idx === series.length - 1) {
        ctx.fillText(String(p.bucket || p.label || "").slice(-6), xFor(idx), height - 10);
      }
    });

    const drawLine = (key, color, fillAlpha) => {
      ctx.beginPath();
      series.forEach((p, idx) => {
        const x = xFor(idx);
        const y = yFor(p[key] || 0);
        if (idx === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
      });
      ctx.strokeStyle = color;
      ctx.lineWidth = 2.2;
      ctx.stroke();

      if (fillAlpha > 0 && series.length > 1) {
        ctx.lineTo(xFor(series.length - 1), yFor(0));
        ctx.lineTo(xFor(0), yFor(0));
        ctx.closePath();
        ctx.fillStyle = color.replace("1)", fillAlpha + ")");
        ctx.fill();
      }

      series.forEach((p, idx) => {
        ctx.beginPath();
        ctx.arc(xFor(idx), yFor(p[key] || 0), 3, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();
      });
    };

    drawLine("revenue", "rgba(196, 164, 106, 1)", 0.14);
    drawLine("net_profit", "rgba(52, 211, 153, 1)", 0.0);
    drawLine("expenses", "rgba(248, 113, 113, 1)", 0.0);
  }

  // 4. Horizontal Bar Chart for Categories / Campaigns / Status
  function renderBarChart(canvas) {
    const raw = canvas.dataset.barItems;
    if (!raw) return;
    let items = [];
    try {
      items = JSON.parse(raw);
    } catch (_) {
      return;
    }
    const ctx = canvas.getContext("2d");
    const dpr = window.devicePixelRatio || 1;
    const width = canvas.parentElement.clientWidth || 420;
    const height = Math.max(180, items.length * 36 + 20);
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = width + "px";
    canvas.style.height = height + "px";
    ctx.scale(dpr, dpr);

    if (!items.length) {
      ctx.fillStyle = "#AAB2B4";
      ctx.font = "13px system-ui, sans-serif";
      ctx.fillText("No records in period.", 16, 40);
      return;
    }

    const maxVal = Math.max(1, ...items.map((i) => Number(i.value || 0)));
    const labelW = 140;
    const valW = 75;
    const barW = Math.max(40, width - labelW - valW - 20);

    items.slice(0, 8).forEach((item, idx) => {
      const y = 14 + idx * 34;
      ctx.fillStyle = "#F2EDE4";
      ctx.font = "12px system-ui, sans-serif";
      ctx.textAlign = "left";
      ctx.fillText(String(item.label).slice(0, 20), 6, y + 14);

      ctx.fillStyle = "rgba(255,255,255,0.06)";
      ctx.fillRect(labelW, y + 3, barW, 14);

      const fillW = Math.max(3, (Number(item.value || 0) / maxVal) * barW);
      ctx.fillStyle = item.color || "#C4A46A";
      ctx.fillRect(labelW, y + 3, fillW, 14);

      ctx.fillStyle = "#C4A46A";
      ctx.textAlign = "right";
      ctx.fillText(item.display || String(item.value), width - 6, y + 14);
    });
  }

  function initCharts() {
    document.querySelectorAll("canvas[data-chart-series]").forEach(renderLineChart);
    document.querySelectorAll("canvas[data-bar-items]").forEach(renderBarChart);
  }

  // 5. Live Banner Previewer
  function initBannerPreview() {
    const form = document.getElementById("banner-creator-form");
    const preview = document.getElementById("banner-live-preview");
    if (!form || !preview) return;
    const update = () => {
      const msgs = (form.querySelector('[name="messages_text"]')?.value || "SALE BANNER")
        .split(/\r?\n/)
        .map((s) => s.trim())
        .filter(Boolean);
      const sep = form.querySelector('[name="separator_symbol"]')?.value || "•";
      const bg = form.querySelector('[name="bg_color"]')?.value || "#183A2C";
      const fg = form.querySelector('[name="text_color"]')?.value || "#F2EDE4";
      const sz = form.querySelector('[name="font_size_px"]')?.value || "12";
      preview.style.backgroundColor = bg;
      preview.style.color = fg;
      preview.style.fontSize = sz + "px";
      preview.textContent = msgs.join(`  ${sep}  `);
    };
    form.addEventListener("input", update);
    update();
  }

  // 6. Live 3D Mirror Showcase & Animation Studio Preview Sync
  function initAnimationStudio() {
    const form = document.getElementById("anim-studio-form");
    const speedReadout = document.getElementById("showcase-speed-readout");
    const draftLink = document.getElementById("anim-draft-preview-link");
    const previewBox = document.getElementById("admin-showcase-preview-box");
    if (!form) return;

    const readDraftParams = () => {
      const val = (name) => form.querySelector(`[name="${name}"]`);
      const checked = (name) => (val(name)?.checked ? "1" : "0");
      return {
        showcase_enabled: checked("showcase_enabled"),
        showcase_style: val("showcase_style")?.value || "orbital_mirror",
        showcase_speed_factor: val("showcase_speed_factor")?.value || "48",
        showcase_auto_rotate: checked("showcase_auto_rotate"),
        showcase_reflection: checked("showcase_reflection"),
        showcase_float_motion: checked("showcase_float_motion"),
        showcase_rotation_3d: checked("showcase_rotation_3d"),
        anim_entrances_enabled: checked("anim_entrances_enabled"),
        anim_intensity: val("anim_intensity")?.value || "luxury",
        anim_parallax: checked("anim_parallax"),
        anim_card_tilt: checked("anim_card_tilt"),
        anim_magnetic_buttons: checked("anim_magnetic_buttons"),
        anim_cursor_glow: checked("anim_cursor_glow"),
      };
    };

    const syncPreview = () => {
      const p = readDraftParams();
      if (speedReadout) speedReadout.textContent = p.showcase_speed_factor + "%";
      if (previewBox) {
        previewBox.classList.toggle("opacity-40", p.showcase_enabled !== "1");
      }

      if (window.WbShowcaseRegistry && window.WbShowcaseRegistry.length) {
        window.WbShowcaseRegistry.forEach((inst) => {
          inst.updateConfig({
            style: p.showcase_style,
            speedFactor: parseInt(p.showcase_speed_factor, 10) || 48,
            autoRotate: p.showcase_auto_rotate === "1",
            reflection: p.showcase_reflection === "1",
            floatMotion: p.showcase_float_motion === "1",
            rotation3d: p.showcase_rotation_3d === "1",
            intensity: p.anim_intensity,
          });
        });
      }

      if (draftLink) {
        const baseHref = draftLink.getAttribute("href").split("?")[0];
        const qs = new URLSearchParams(Object.assign({ anim_draft: "1" }, p));
        draftLink.setAttribute("href", baseHref + "?" + qs.toString());
      }
    };

    form.addEventListener("input", syncPreview);
    form.addEventListener("change", syncPreview);
    // Sync once after deferred showcase.min.js initializes
    window.addEventListener("load", syncPreview);
    syncPreview();
  }

  function syncAdminCsrf(token) {
    if (!token) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.content = token;
    document.querySelectorAll('input[name="_csrf"]').forEach((inp) => {
      inp.value = token;
    });
    const testBtn = document.getElementById("wb-ai-test-btn");
    if (testBtn) testBtn.dataset.csrf = token;
  }

  // 7. Live Admin Customer Support Inbox, Real-Time Delta Polling & Notification Badge
  function initSupportConsole() {
    const alertPill = document.getElementById("admin-support-alert-pill");
    const alertBadge = document.getElementById("admin-support-badge");
    if (alertPill && alertPill.dataset.pollUrl) {
      const pollBadge = async () => {
        if (document.hidden) return;
        try {
          const r = await fetch(alertPill.dataset.pollUrl, { headers: { "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" });
          if (!r.ok) return;
          const d = await r.json();
          if (d?.csrf) syncAdminCsrf(d.csrf);
          const tot = parseInt(d?.notifications?.attention_total || "0", 10);
          if (alertBadge) {
            alertBadge.textContent = String(tot);
            alertBadge.classList.toggle("hidden", tot <= 0);
          }
          alertPill.classList.toggle("border-gold/60", tot > 0);
          alertPill.classList.toggle("bg-gold/15", tot > 0);
          alertPill.classList.toggle("text-gold", tot > 0);
        } catch (_) {}
      };
      setInterval(pollBadge, 8000);
      window.addEventListener("focus", pollBadge);
      setTimeout(pollBadge, 400);
    }

    const ws = document.getElementById("admin-support-workspace");
    if (!ws) return;

    const thread = document.getElementById("admin-chat-thread");
    const through = document.querySelector("#chat-moderation [name=through]");
    const removeTemplate = document.getElementById("delete-chat-message");
    function attachControls(row) {
      if (!removeTemplate || !through) return;
      const fragment = removeTemplate.content.cloneNode(true);
      fragment.querySelector("button").value = row.dataset.msgId;
      row.firstElementChild.append(fragment);
      through.value = String(Math.max(Number(through.value), Number(row.dataset.msgId)));
    }
    thread?.querySelectorAll("[data-msg-id]").forEach(attachControls);
    const typingEl = document.getElementById("admin-cust-typing");
    const replyForm = document.getElementById("admin-reply-form");
    const replyInput = document.getElementById("admin-reply-input");
    const qrSelect = document.getElementById("admin-quick-reply-select");
    const prodSelect = document.getElementById("admin-product-share-select");
    const sendProdBtn = document.getElementById("admin-send-product-btn");
    const pollUrl = ws.dataset.pollUrl;
    const activeId = parseInt(ws.dataset.activeId || "0", 10);
    const csrf = ws.dataset.csrf || "";
    let lastMsgId = parseInt(ws.dataset.lastMsgId || "0", 10);

    const esc = (s) => String(s || "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

    const scrollBottom = () => {
      if (thread) thread.scrollTop = thread.scrollHeight;
    };
    scrollBottom();

    const appendMessages = (msgs) => {
      if (!thread || !Array.isArray(msgs) || !msgs.length) return;
      msgs.forEach((m) => {
        if (m.id > lastMsgId) lastMsgId = m.id;
        if (thread.querySelector(`[data-msg-id="${m.id}"]`)) return;
        const st = m.sender_type;
        const meta = m.metadata || {};
        const align = st === "customer" ? "justify-start" : st === "system" ? "justify-center" : "justify-end";
        const cls =
          st === "customer"
            ? "border-white/15 bg-obsidian text-champagne"
            : st === "ai"
            ? "border-gold/25 bg-forest-dark/45 text-champagne"
            : st === "admin"
            ? "border-gold/55 bg-gold/15 text-champagne"
            : "border-white/10 bg-white/5 text-silver text-[11px] italic text-center";
        const wrap = document.createElement("div");
        wrap.className = `flex ${align}`;
        wrap.dataset.msgId = String(m.id);
        let extra = "";
        if (m.message_type === "image" && meta.image_url) {
          extra += `<a href="${esc(meta.image_url)}" target="_blank" class="block mt-2"><img src="${esc(meta.thumb_url || meta.image_url)}" class="max-h-44 rounded-lg border border-gold/25 object-cover"></a>`;
        }
        if (m.message_type === "product_card" && meta.product) {
          const pc = meta.product;
          extra += `<a href="${esc(pc.url)}" target="_blank" class="mt-2 flex items-center gap-3 rounded-xl border border-gold/30 bg-obsidian/80 p-2 hover:border-gold transition"><img src="${esc(pc.image)}" class="h-12 w-12 rounded-lg object-cover shrink-0"><div class="min-w-0"><p class="font-semibold text-champagne truncate">${esc(pc.name)}</p><p class="text-[11px] text-gold">${esc(pc.price_formatted)} · ${esc(pc.sku)}</p></div></a>`;
        }
        const tick = st === "admin" ? `<p class="admin-read-tick mt-1 text-right text-[9px] text-silver/70" data-admin-msg="${m.id}">${m.is_read_by_customer ? "✓✓ Seen by customer" : "✓ Delivered"}</p>` : "";
        const hdr = st !== "system" ? `<div class="flex items-center justify-between gap-3 mb-1 text-[10px] text-silver/75"><span class="font-semibold text-gold">${esc(m.sender_name || st)}</span><span>${esc((m.created_at || "").slice(11, 16))} UTC</span></div>` : "";
        wrap.innerHTML = `<div class="max-w-[85%] rounded-2xl border px-3.5 py-2.5 text-xs ${cls}">${hdr}<div class="whitespace-pre-line leading-relaxed" dir="${meta.language === "ur" ? "rtl" : "ltr"}">${esc(m.body)}</div>${extra}${tick}</div>`;
        attachControls(wrap);
        thread.appendChild(wrap);
      });
      scrollBottom();
    };

    if (qrSelect && replyInput) {
      qrSelect.addEventListener("change", () => {
        if (qrSelect.value) {
          replyInput.value = replyInput.value ? replyInput.value + "\n" + qrSelect.value : qrSelect.value;
          replyInput.focus();
          qrSelect.value = "";
        }
      });
    }

    let lastTypeSent = 0;
    if (replyInput && activeId > 0) {
      replyInput.addEventListener("input", () => {
        const now = Date.now();
        if (now - lastTypeSent > 2500) {
          lastTypeSent = now;
          fetch(replyForm.action.replace(/\/reply$/, "/typing"), {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest", "X-CSRF-Token": csrf },
            body: "_csrf=" + encodeURIComponent(csrf),
          }).catch(() => {});
        }
      });
      replyInput.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === "Enter") {
          e.preventDefault();
          replyForm.dispatchEvent(new Event("submit", { cancelable: true, bubbles: true }));
        }
      });
    }

    const postReplyAjax = async (payload) => {
      if (!replyForm) return;
      const body = new URLSearchParams(Object.assign({ _csrf: csrf }, payload));
      const res = await fetch(replyForm.action, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest", "X-CSRF-Token": csrf },
        body: body.toString(),
      });
      const d = await res.json();
      if (d?.ok && d.messages) {
        appendMessages(d.messages);
      }
    };

    if (replyForm) {
      replyForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        const msg = (replyInput?.value || "").trim();
        const pid = prodSelect?.value || "";
        if (!msg && !pid) return;
        replyInput.value = "";
        if (prodSelect) prodSelect.value = "";
        await postReplyAjax({ message: msg, product_id: pid });
      });
    }

    if (sendProdBtn && prodSelect) {
      sendProdBtn.addEventListener("click", async () => {
        if (!prodSelect.value) return;
        const pid = prodSelect.value;
        const msg = (replyInput?.value || "").trim();
        replyInput.value = "";
        prodSelect.value = "";
        await postReplyAjax({ message: msg, product_id: pid });
      });
    }

    if (pollUrl && activeId > 0) {
      setInterval(async () => {
        if (document.hidden) return;
        try {
          const url = `${pollUrl}?conversation_id=${activeId}&after_id=${lastMsgId}&tab=${encodeURIComponent(ws.dataset.tab || "all")}`;
          const r = await fetch(url, { headers: { "X-Requested-With": "XMLHttpRequest" } });
          if (!r.ok) return;
          const d = await r.json();
          if (d?.messages?.length) appendMessages(d.messages);
          if (typingEl) typingEl.classList.toggle("hidden", !d?.customer_typing);
          if (Array.isArray(d?.read_admin_msg_ids)) {
            d.read_admin_msg_ids.forEach((mid) => {
              const t = thread?.querySelector(`.admin-read-tick[data-admin-msg="${mid}"]`);
              if (t) t.textContent = "✓✓ Seen by customer";
            });
          }
        } catch (_) {}
      }, 2500);
    }
  }

  function initSupportAiSettings() {
    const prov = document.getElementById("wb-ai-provider");
    const modelInput = document.getElementById("wb-ai-model");
    const keyInput = document.getElementById("wb-ai-key");
    const presetsEl = document.getElementById("wb-ai-model-presets");
    const testBtn = document.getElementById("wb-ai-test-btn");
    const statusEl = document.getElementById("wb-ai-test-status");
    if (!prov || !modelInput) return;

    const presetsByProvider = {
      gemini: ["gemini-3.1-flash-lite", "gemini-3.5-flash-lite", "gemini-3.5-flash", "gemini-flash-lite-latest"],
      openai: ["gpt-4o-mini", "gpt-4o"],
      anthropic: ["claude-3-5-haiku-latest", "claude-3-5-sonnet-latest"],
      builtin_rag: ["builtin-rag"],
    };

    const renderPresets = () => {
      if (!presetsEl) return;
      presetsEl.textContent = "";
      const list = presetsByProvider[prov.value] || [];
      const lbl = document.createElement("span");
      lbl.className = "text-silver/70 mr-1";
      lbl.textContent = "Recommended:";
      presetsEl.appendChild(lbl);
      list.forEach((m) => {
        const chip = document.createElement("button");
        chip.type = "button";
        chip.textContent = m;
        chip.className = "rounded-full border border-white/15 bg-white/5 px-2 py-0.5 text-[10px] text-champagne hover:border-gold hover:text-gold transition";
        chip.addEventListener("click", () => {
          modelInput.value = m;
        });
        presetsEl.appendChild(chip);
      });
    };

    const syncProviderModel = () => {
      const p = prov.value;
      const val = (modelInput.value || "").trim().toLowerCase();
      const mismatch =
        val === "" ||
        (p === "gemini" && !val.startsWith("gemini-") && !val.startsWith("gemma-")) ||
        (p === "openai" && (val.startsWith("gemini-") || val.startsWith("gemma-") || val.startsWith("claude-") || val === "builtin-rag")) ||
        (p === "anthropic" && (val.startsWith("gpt-") || val.startsWith("gemini-") || val.startsWith("gemma-") || val === "builtin-rag")) ||
        p === "builtin_rag";
      if (mismatch && presetsByProvider[p]?.[0]) {
        modelInput.value = presetsByProvider[p][0];
      }
      renderPresets();
    };

    const detectAndApplyProviderFromKey = () => {
      const raw = (keyInput?.value || "").trim();
      if (!raw || prov.value !== "builtin_rag") return;
      let guessed = null;
      if (raw.startsWith("AQ.") || raw.startsWith("AIza")) guessed = "gemini";
      else if (raw.startsWith("sk-ant-")) guessed = "anthropic";
      else if (raw.startsWith("sk-")) guessed = "openai";
      if (guessed) {
        prov.value = guessed;
        syncProviderModel();
      }
    };

    prov.addEventListener("change", syncProviderModel);
    if (keyInput) {
      keyInput.addEventListener("input", detectAndApplyProviderFromKey);
      keyInput.addEventListener("paste", () => setTimeout(detectAndApplyProviderFromKey, 10));
      keyInput.closest("form")?.addEventListener("submit", detectAndApplyProviderFromKey);
    }
    renderPresets();

    const readCsrf = () =>
      document.querySelector('meta[name="csrf-token"]')?.content ||
      testBtn?.closest("form")?.querySelector('input[name="_csrf"]')?.value ||
      document.querySelector('input[name="_csrf"]')?.value ||
      testBtn?.dataset?.csrf ||
      "";

    const refreshFreshCsrf = async () => {
      const csrfUrl = testBtn?.dataset?.csrfUrl || "";
      if (!csrfUrl) return null;
      const r = await fetch(csrfUrl, { headers: { "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" });
      if (!r.ok) return { authExpired: r.status === 401, csrf: null };
      const j = await r.json();
      if (j?.csrf) {
        syncAdminCsrf(j.csrf);
        return { authExpired: false, csrf: j.csrf };
      }
      return null;
    };

    if (testBtn && statusEl) {
      testBtn.addEventListener("click", async () => {
        detectAndApplyProviderFromKey();
        const testUrl = testBtn.dataset.testUrl || "";
        if (!testUrl) return;

        testBtn.disabled = true;
        const origLabel = testBtn.textContent;
        testBtn.textContent = "Testing...";
        statusEl.className = "mt-2 rounded-lg border border-white/15 bg-white/5 px-3 py-2 text-[11px] text-silver";
        statusEl.textContent = "Connecting to " + prov.value + " (" + (modelInput.value || "default") + ")...";

        const sendTest = async (csrfVal) => {
          const body = new URLSearchParams({
            _csrf: csrfVal,
            provider: prov.value,
            model: modelInput.value || "",
            api_key: keyInput?.value || "",
          });
          return fetch(testUrl, {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest", "X-CSRF-Token": csrfVal },
            body: body.toString(),
          });
        };

        try {
          let csrf = readCsrf();
          let res = await sendTest(csrf);
          let data = await res.clone().json().catch(() => ({}));
          if (res.status === 419 || res.status === 403 || data?.csrf_expired) {
            const refreshed = await refreshFreshCsrf();
            if (refreshed?.authExpired) {
              statusEl.className = "mt-2 rounded-lg border border-red-400/30 bg-red-950/35 px-3 py-2 text-[11px] text-red-200";
              statusEl.textContent = "Your admin session expired. Please refresh the page and sign in again.";
              return;
            }
            if (refreshed?.csrf) {
              csrf = refreshed.csrf;
              res = await sendTest(csrf);
              data = await res.clone().json().catch(() => ({}));
            }
          }
          if (res.status === 401) {
            statusEl.className = "mt-2 rounded-lg border border-red-400/30 bg-red-950/35 px-3 py-2 text-[11px] text-red-200";
            statusEl.textContent = "Admin session expired. Please refresh the page and sign in again.";
            return;
          }
          if (res.ok && data?.ok) {
            if (data.provider && prov.value !== data.provider) {
              prov.value = data.provider;
              renderPresets();
            }
            if (data.model) modelInput.value = data.model;
            statusEl.className = "mt-2 rounded-lg border border-emerald-400/30 bg-emerald-950/35 px-3 py-2 text-[11px] text-emerald-200";
            statusEl.textContent = `Connected (${data.model}, ${data.latency_ms}ms): "${data.reply}"`;
          } else {
            statusEl.className = "mt-2 rounded-lg border border-red-400/30 bg-red-950/35 px-3 py-2 text-[11px] text-red-200";
            statusEl.textContent = data?.error || "Connection check failed.";
          }
        } catch (_) {
          statusEl.className = "mt-2 rounded-lg border border-red-400/30 bg-red-950/35 px-3 py-2 text-[11px] text-red-200";
          statusEl.textContent = "Network error while testing AI connection.";
        } finally {
          testBtn.disabled = false;
          testBtn.textContent = origLabel;
        }
      });
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    initSidebar();
    initActions();
    initCharts();
    initBannerPreview();
    initAnimationStudio();
    initSupportConsole();
    initSupportAiSettings();
    window.addEventListener("resize", () => initCharts());
  });
})();

