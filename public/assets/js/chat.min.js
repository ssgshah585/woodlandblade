/**
 * WOODLAND BLADE — Luxury AI Customer Support & Live Admin Chat Client
 * Handles persistent customer session, real-time delta polling,
 * typing indicators, image uploads, product card sharing, smart human handoff & CSAT feedback.
 */
(function () {
  "use strict";

  const root = document.getElementById("wb-support-root");
  if (!root) return;

  const launcher = document.getElementById("wb-chat-launcher");
  const win = document.getElementById("wb-chat-window");
  const msgList = document.getElementById("wb-chat-messages");
  const typingEl = document.getElementById("wb-chat-typing");
  const typingLabel = document.getElementById("wb-chat-typing-label");
  const handoffPanel = document.getElementById("wb-chat-handoff-panel");
  const humanStrip = document.getElementById("wb-chat-human-strip");
  const talkHumanBtn = document.getElementById("wb-talk-human-btn");
  const handoffCancelBtn = document.getElementById("wb-handoff-cancel");
  const composer = document.getElementById("wb-chat-composer");
  const input = document.getElementById("wb-chat-input");
  const fileInput = document.getElementById("wb-chat-file-input");
  const attachBtn = document.getElementById("wb-chat-attach-btn");
  const shareProdBtn = document.getElementById("wb-chat-share-prod-btn");
  const picker = document.getElementById("wb-chat-product-picker");
  const pickerSearch = document.getElementById("wb-picker-search");
  const pickerList = document.getElementById("wb-picker-list");
  const pickerClose = document.getElementById("wb-picker-close");
  const ratingCard = document.getElementById("wb-chat-rating-card");
  const statusDot = document.getElementById("wb-chat-status-dot");
  const statusText = document.getElementById("wb-chat-status-text");
  const presenceDot = document.getElementById("wb-chat-presence-dot");
  const unreadBadge = document.getElementById("wb-chat-unread-badge");
  const historyBtn = document.getElementById("wb-chat-history-btn");
  const historyPanel = document.getElementById("wb-chat-history-panel");
  const historyList = document.getElementById("wb-history-list");
  const historyBackBtn = document.getElementById("wb-history-back");
  const historyNewBtn = document.getElementById("wb-history-new-btn");
  const newBtn = document.getElementById("wb-chat-new-btn");
  const expandBtn = document.getElementById("wb-chat-expand-btn");
  const minBtn = document.getElementById("wb-chat-minimize-btn");
  const closeBtn = document.getElementById("wb-chat-close-btn");

  const urls = {
    bootstrap: root.dataset.bootstrapUrl,
    history: root.dataset.historyUrl,
    msg: root.dataset.msgUrl,
    upload: root.dataset.uploadUrl,
    handoff: root.dataset.handoffUrl,
    poll: root.dataset.pollUrl,
    typing: root.dataset.typingUrl,
    products: root.dataset.productsUrl,
    share: root.dataset.shareUrl,
    rating: root.dataset.ratingUrl,
    newChat: root.dataset.newUrl,
  };

  let csrf = window.WB_CSRF || "";
  let convUuid = localStorage.getItem("wb_support_uuid") || "";
  localStorage.removeItem("wb_support_lang");
  let lastMsgId = 0;
  let unreadCount = 0;
  let isOpen = false;
  let isExpanded = false;
  let isBootstrapped = false;
  let bootstrapPromise = null;
  let pollTimer = null;
  let convState = { mode: "ai", status: "open", ai_paused: false, rating_score: null };
  let quickActions = [];
  let selectedRating = 0;

  const esc = (s) =>
    String(s || "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  function formatBodyText(text) {
    let html = esc(text);
    html = html.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-gold">$1</strong>');
    html = html.replace(/`([^`]+)`/g, '<code class="rounded bg-white/10 px-1 py-0.5 text-[10px] text-champagne">$1</code>');
    html = html.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" class="underline text-gold hover:text-gold-light">$1</a>');
    return html;
  }

  function applyAvailability(avail, conv) {
    convState = Object.assign(convState, conv || {});
    const st = avail?.status || "online";
    const colorCls = st === "online" ? "bg-emerald-400" : st === "busy" ? "bg-amber-400" : "bg-silver";
    if (statusDot) statusDot.className = `h-1.5 w-1.5 rounded-full shrink-0 ${colorCls}`;
    if (presenceDot) presenceDot.className = `absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full ring-2 ring-obsidian ${colorCls}`;

    if (statusText) {
      if (convState.mode === "human_active") {
        statusText.textContent = "Live Specialist Joined · AI Paused";
      } else if (convState.mode === "human_pending" || convState.mode === "offline_message") {
        statusText.textContent = "Awaiting Human Agent · AI Paused";
      } else {
        statusText.textContent = avail?.label || "24/7 AI + Live Support";
      }
    }

    if (humanStrip) {
      humanStrip.classList.toggle("hidden", convState.mode === "human_active" || convState.mode === "human_pending");
    }
    if (ratingCard) {
      const resolved = convState.status === "resolved" || convState.status === "closed";
      ratingCard.classList.toggle("hidden", !resolved || convState.rating_score !== null);
    }
  }

  function scrollMessages() {
    if (msgList) msgList.scrollTop = msgList.scrollHeight;
  }

  function renderQuickActionsHtml(actions) {
    if (!Array.isArray(actions) || !actions.length) return "";
    return `<div class="mt-2.5 flex flex-wrap gap-1.5">` +
      actions
        .map((a) => {
          const isHuman = a.action === "request_human";
          return `<button type="button" data-quick-action="${esc(a.action || "prompt")}" data-quick-prompt="${esc(a.prompt || "")}" class="rounded-full border ${
            isHuman ? "border-gold/60 bg-gold/15 text-gold font-semibold" : "border-white/15 bg-obsidian/70 text-champagne hover:border-gold/50 hover:text-gold"
          } px-2.5 py-1 text-[11px] transition">${esc(a.label)}</button>`;
        })
        .join("") +
      `</div>`;
  }

  function appendMessages(msgs, replace = false) {
    if (!msgList) return;
    if (replace) {
      msgList.innerHTML = "";
      lastMsgId = 0;
    } else if (Array.isArray(msgs) && msgs.some((m) => m.sender_type === "customer")) {
      msgList.querySelectorAll('[data-chat-optimistic="msg"]').forEach((el) => el.remove());
    }
    if (!Array.isArray(msgs) || !msgs.length) return;

    msgs.forEach((m) => {
      if (m.id > lastMsgId) lastMsgId = m.id;
      if (msgList.querySelector(`[data-chat-msg-id="${m.id}"]`)) return;

      const st = m.sender_type;
      const meta = m.metadata || {};
      const dir = meta.language === "ur" ? "rtl" : "ltr";

      const row = document.createElement("div");
      row.dataset.chatMsgId = String(m.id);

      if (st === "system") {
        row.className = "flex justify-center";
        row.innerHTML = `<div class="max-w-[92%] rounded-full border border-gold/20 bg-obsidian/80 px-3 py-1 text-[10px] text-silver text-center">${esc(m.body)}</div>`;
        msgList.appendChild(row);
        return;
      }

      const isCust = st === "customer";
      row.className = `flex ${isCust ? "justify-end" : "justify-start"}`;
      const bubbleCls = isCust
        ? "wb-chat-bubble--customer"
        : st === "admin"
        ? "wb-chat-bubble--admin"
        : "wb-chat-bubble--ai";

      let bodyHtml = `<div class="whitespace-pre-line leading-relaxed" dir="${dir}">${formatBodyText(m.body)}</div>`;

      if (m.message_type === "quick_actions") {
        const qa = Array.isArray(meta.actions) && meta.actions.length ? meta.actions : quickActions;
        bodyHtml += renderQuickActionsHtml(qa);
      }

      if (m.message_type === "image" && meta.image_url) {
        bodyHtml += `<a href="${esc(meta.image_url)}" target="_blank" rel="noopener noreferrer" class="block mt-2"><img src="${esc(meta.thumb_url || meta.image_url)}" alt="Uploaded Image" class="max-h-40 rounded-lg border border-gold/30 object-cover"></a>`;
      }

      if (m.message_type === "product_card" && meta.product) {
        const pc = meta.product;
        bodyHtml += `<div class="mt-2 overflow-hidden rounded-xl border border-gold/30 bg-obsidian/90 p-2.5 flex items-center gap-2.5">
          <img src="${esc(pc.image)}" alt="${esc(pc.name)}" class="h-12 w-12 rounded-lg object-cover shrink-0 border border-white/10">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-champagne text-xs truncate">${esc(pc.name)}</p>
            <p class="text-[11px] text-gold font-semibold">${esc(pc.price_formatted)} <span class="text-[9px] text-silver/70 font-normal">(${pc.in_stock ? "In Stock" : "Custom Order"})</span></p>
            <a href="${esc(pc.url)}" class="inline-block mt-1 text-[10px] font-semibold uppercase tracking-wider text-gold hover:underline">View Product &rarr;</a>
          </div>
        </div>`;
      }

      if (m.message_type === "handoff" || meta.show_handoff_form) {
        bodyHtml += `<div class="mt-2.5"><button type="button" data-quick-action="request_human" class="wb-btn-primary py-1.5 px-3 text-[10px]">Connect to Live Specialist</button></div>`;
      }

      const tickHtml = isCust
        ? `<span class="wb-cust-tick ml-1 text-[9px] ${m.is_read_by_admin ? "text-gold" : "text-silver/60"}" data-cust-tick="${m.id}">${m.is_read_by_admin ? "✓✓ Seen" : "✓ Sent"}</span>`
        : "";

      const metaBar = `<div class="flex items-center justify-between gap-2 mb-1 text-[9px] opacity-75">
        <span class="font-semibold text-gold">${esc(isCust ? (meta.sender_label || "You") : m.sender_name || (st === "admin" ? "Specialist" : "Woodland AI"))}</span>
        <span>${esc((m.created_at || "").slice(11, 16))}${tickHtml}</span>
      </div>`;

      row.innerHTML = `<div class="wb-chat-bubble max-w-[86%] rounded-2xl border px-3.5 py-2.5 text-xs ${bubbleCls}">${metaBar}${bodyHtml}</div>`;
      msgList.appendChild(row);
    });

    scrollMessages();
  }

  const contact = document.getElementById("wb-contact");
  const contactError = contact.querySelector("[role=alert]");
  const startButton = contact.querySelector("button");
  function requestContact() {
    isBootstrapped = false;
    win.classList.add("needs-contact");
    handoffPanel?.classList.add("hidden");
    contactError.textContent = "";
  }
  contact.addEventListener("submit", async event => {
    event.preventDefault();
    if (bootstrapPromise) await bootstrapPromise;
    if (isBootstrapped) return;
    contactError.textContent = "";
    await bootstrapChat(false, null, new FormData(contact));
  });

  function bootstrapChat(forceNew = false, targetUuid = null, details = null) {
    if (forceNew) {
      convUuid = "";
      localStorage.removeItem("wb_support_uuid");
      requestContact();
      return;
    }
    startButton.disabled = true;
    if (!forceNew && !targetUuid && bootstrapPromise) return bootstrapPromise;
    if (targetUuid) { requestContact(); convUuid = targetUuid; }
    const p = (async () => {
      try {
        const qs = new URLSearchParams({
          conversation_uuid: forceNew ? "" : (targetUuid || convUuid),
          lang: "en",
          page: window.location.pathname,
          new: forceNew ? "1" : "0",
        });
        if (details) details.set("_csrf", csrf);
        const r = await fetch(`${urls.bootstrap}?${qs.toString()}`, {
          method: details ? "POST" : "GET", body: details,
          headers: { "X-Requested-With": "XMLHttpRequest" },
          credentials: "same-origin",
        });
        const d = await r.json();
        csrf = d.csrf || csrf;
        if (!d?.ok) {
          requestContact();
          contactError.textContent = d.error || (d.contact_required ? "" : "Please refresh and try again.");
          return;
        }
        win.classList.remove("needs-contact");
        contact.elements.name.value = d.conversation.customer_name;
        contact.elements.email.value = d.conversation.customer_email;
        contact.elements.phone.value = d.conversation.customer_phone;
        convUuid = d.conversation.uuid;
        localStorage.setItem("wb_support_uuid", convUuid);
        quickActions = d.config?.quick_actions || [];
        if (d.config?.accent) root.style.setProperty("--wb-chat-accent", d.config.accent);
        if (d.config?.header_bg) root.style.setProperty("--wb-chat-hdr", d.config.header_bg);
        isBootstrapped = true;
        applyAvailability(d.availability, d.conversation);
        appendMessages(d.messages, true);
      } catch (_) {
        requestContact();
        contactError.textContent = "Unable to connect. Please try again.";
      } finally {
        startButton.disabled = false;
        if (bootstrapPromise === p) bootstrapPromise = null;
      }
    })();
    bootstrapPromise = p;
    return p;
  }

  function setHistoryOpen(show) {
    if (!historyPanel || !msgList) return;
    historyPanel.classList.toggle("hidden", !show);
    historyPanel.classList.toggle("flex", show);
    msgList.classList.toggle("hidden", show);
    if (composer?.parentElement) {
      composer.parentElement.classList.toggle("hidden", show);
    }
    if (handoffPanel && show) handoffPanel.classList.add("hidden");
    if (picker && show) picker.classList.add("hidden");
    if (ratingCard && show) ratingCard.classList.add("hidden");
    if (historyBtn) historyBtn.setAttribute("aria-expanded", show ? "true" : "false");
    if (show) loadHistoryList();
  }

  async function loadHistoryList() {
    if (!historyList || !urls.history) return;
    historyList.innerHTML = `<div class="py-8 text-center text-silver/70 text-[11px]">Loading previous conversations…</div>`;
    try {
      const r = await fetch(`${urls.history}?conversation_uuid=${encodeURIComponent(convUuid || "")}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin",
      });
      const d = await r.json();
      if (d?.csrf) csrf = d.csrf;
      const items = d?.conversations || [];
      if (!items.length) {
        historyList.innerHTML = `<div class="py-8 text-center text-silver/70 text-[11px]">No earlier chats yet. Start a conversation below!</div>`;
        return;
      }
      historyList.innerHTML = items
        .map((c) => {
          const badge = c.is_current
            ? `<span class="rounded-full bg-gold/20 border border-gold/40 px-2 py-0.5 text-[9px] font-semibold text-gold">Current</span>`
            : c.mode === "human_active" || c.mode === "human_pending"
            ? `<span class="rounded-full bg-emerald-500/15 border border-emerald-400/30 px-2 py-0.5 text-[9px] text-emerald-300">Live Agent</span>`
            : `<span class="rounded-full bg-white/5 border border-white/10 px-2 py-0.5 text-[9px] text-silver">${esc(c.status === "closed" || c.status === "resolved" ? "Previous" : "AI Chat")}</span>`;
          return `<button type="button" data-history-uuid="${esc(c.uuid)}" class="w-full text-left rounded-xl border ${
            c.is_current ? "border-gold/55 bg-gold/10" : "border-white/10 bg-obsidian/70 hover:border-gold/45"
          } p-2.5 space-y-1 transition">
            <div class="flex items-center justify-between gap-2">
              <span class="font-semibold text-champagne text-[11px] truncate">${esc(c.title)}</span>
              ${badge}
            </div>
            <p class="text-[10px] text-silver/75 truncate">${esc(c.preview)}</p>
            <p class="text-[9px] text-silver/50">${esc(c.time_label)}</p>
          </button>`;
        })
        .join("");
    } catch (_) {
      historyList.innerHTML = `<div class="py-6 text-center text-red-300 text-[11px]">Unable to load chat history right now.</div>`;
    }
  }

  async function ensureBootstrapped() {
    if (!isBootstrapped || !convUuid) {
      await bootstrapChat(false);
    } else if (bootstrapPromise) {
      await bootstrapPromise;
    }
  }

  async function postChatForm(url, fields) {
    await ensureBootstrapped();
    const run = async () => {
      const payload = Object.assign({}, fields, { _csrf: csrf, conversation_uuid: convUuid });
      const r = await fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-Requested-With": "XMLHttpRequest",
          "X-CSRF-Token": csrf,
        },
        body: new URLSearchParams(payload).toString(),
      });
      const d = await r.json().catch(() => ({}));
      return { r, d };
    };

    let { r, d } = await run();
    // Auto-recover if browser localStorage had an expired session UUID or rotated CSRF token
    if (r.status === 404 || r.status === 403 || d?.csrf_expired) {
      await bootstrapChat(r.status === 404);
      if (!isBootstrapped) throw new Error("Contact required");
      ({ r, d } = await run());
    }
    return { r, d };
  }

  async function sendCustomerText(text) {
    text = (text || "").trim();
    if (!text) return;
    await ensureBootstrapped();
    const sentConvUuid = convUuid;
    input.value = "";

    let optRow = null;
    let typingRow = null;
    if (msgList) {
      optRow = document.createElement("div");
      optRow.dataset.chatOptimistic = "msg";
      optRow.className = "flex justify-end";
      optRow.innerHTML = `<div class="wb-chat-bubble max-w-[86%] rounded-2xl border px-3.5 py-2.5 text-xs wb-chat-bubble--customer"><div class="flex items-center justify-between gap-2 mb-1 text-[9px] opacity-75"><span class="font-semibold text-gold">You</span><span>Sending…</span></div><div class="whitespace-pre-line leading-relaxed">${formatBodyText(text)}</div></div>`;
      msgList.appendChild(optRow);

      if (!convState.ai_paused) {
        typingRow = document.createElement("div");
        typingRow.dataset.chatOptimistic = "typing";
        typingRow.className = "flex justify-start";
        typingRow.innerHTML = `<div class="wb-chat-bubble max-w-[86%] rounded-2xl border px-3.5 py-2 text-[11px] text-silver/80 wb-chat-bubble--ai">Woodland AI is typing…</div>`;
        msgList.appendChild(typingRow);
      }
      scrollMessages();
    }

    try {
      const { d } = await postChatForm(urls.msg, { message: text });
      if (sentConvUuid !== convUuid) return;
      optRow?.remove();
      typingRow?.remove();
      if (d?.ok) {
        if (d.conversation) applyAvailability(d.availability, d.conversation);
        appendMessages(d.messages);
      } else if (d?.error) {
        window.wbToast && window.wbToast(d.error, "error");
      }
    } catch (_) {
      optRow?.remove();
    } finally {
      typingRow?.remove();
    }
  }

  function openHandoffForm() {
    if (!handoffPanel) return;
    ensureBootstrapped();
    handoffPanel.classList.remove("hidden");
    // Avoid auto-focus on narrow/touch screens so mobile browsers never auto-zoom the viewport
    if (window.innerWidth >= 768) {
      handoffPanel.querySelector("textarea")?.focus({ preventScroll: true });
    }
    scrollMessages();
  }

  function setChatOpen(next) {
    isOpen = next;
    if (next) {
      win.classList.remove("hidden");
      requestAnimationFrame(() => win.classList.add("is-open"));
      win.setAttribute("aria-hidden", "false");
      launcher.setAttribute("aria-expanded", "true");
      unreadCount = 0;
      unreadBadge?.classList.add("hidden");
      if (!isBootstrapped) {
        bootstrapChat(false);
      } else {
        pollDelta();
      }
      startPolling();
    } else {
      win.classList.remove("is-open");
      win.setAttribute("aria-hidden", "true");
      launcher.setAttribute("aria-expanded", "false");
      setTimeout(() => {
        if (!isOpen) win.classList.add("hidden");
      }, 240);
      startPolling();
    }
  }

  async function pollDelta() {
    if (!convUuid || !isBootstrapped) return;
    try {
      const r = await fetch(`${urls.poll}?conversation_uuid=${encodeURIComponent(convUuid)}&after_id=${lastMsgId}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin",
      });
      if (!r.ok) return;
      const d = await r.json();
      if (!d?.ok) return;
      applyAvailability(d.availability, d.conversation);
      if (typingEl) {
        typingEl.classList.toggle("hidden", !d.admin_typing);
        if (typingLabel) typingLabel.textContent = "Woodland specialist is typing…";
      }
      if (Array.isArray(d.messages) && d.messages.length) {
        const incoming = d.messages.filter((m) => m.sender_type !== "customer");
        appendMessages(d.messages);
        if (!isOpen && incoming.length) {
          unreadCount += incoming.length;
          if (unreadBadge) {
            unreadBadge.textContent = String(unreadCount);
            unreadBadge.classList.remove("hidden");
          }
        }
      }
      if (Array.isArray(d.read_customer_msg_ids)) {
        d.read_customer_msg_ids.forEach((id) => {
          const el = msgList?.querySelector(`.wb-cust-tick[data-cust-tick="${id}"]`);
          if (el) {
            el.textContent = "✓✓ Seen";
            el.classList.add("text-gold");
          }
        });
      }
    } catch (_) {}
  }

  function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    const intervalMs = isOpen && !document.hidden ? 2200 : 9000;
    pollTimer = setInterval(() => {
      if (!document.hidden && (isOpen || convState.mode === "human_active" || convState.mode === "human_pending")) {
        pollDelta();
      }
    }, intervalMs);
  }

  // Event bindings
  launcher?.addEventListener("click", () => setChatOpen(!isOpen));
  minBtn?.addEventListener("click", () => setChatOpen(false));
  closeBtn?.addEventListener("click", () => setChatOpen(false));

  expandBtn?.addEventListener("click", () => {
    isExpanded = !isExpanded;
    win.classList.toggle("is-expanded", isExpanded);
  });

  newBtn?.addEventListener("click", () => {
    setHistoryOpen(false);
    if (ratingCard) ratingCard.classList.add("hidden");
    bootstrapChat(true);
  });

  historyBtn?.addEventListener("click", () => {
    const isHistOpen = historyPanel && !historyPanel.classList.contains("hidden");
    setHistoryOpen(!isHistOpen);
  });
  historyBackBtn?.addEventListener("click", () => setHistoryOpen(false));
  historyNewBtn?.addEventListener("click", () => {
    setHistoryOpen(false);
    if (ratingCard) ratingCard.classList.add("hidden");
    bootstrapChat(true);
  });
  historyList?.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-history-uuid]");
    if (!btn) return;
    const targetUuid = btn.dataset.historyUuid;
    if (!targetUuid) return;
    setHistoryOpen(false);
    if (ratingCard) ratingCard.classList.add("hidden");
    await bootstrapChat(false, targetUuid);
    startPolling();
  });

  composer?.addEventListener("submit", (e) => {
    e.preventDefault();
    sendCustomerText(input.value);
  });

  let lastCustTypeSent = 0;
  input?.addEventListener("input", () => {
    const now = Date.now();
    if (convUuid && now - lastCustTypeSent > 2500) {
      lastCustTypeSent = now;
      fetch(urls.typing, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded", "X-Requested-With": "XMLHttpRequest", "X-CSRF-Token": csrf },
        body: new URLSearchParams({ _csrf: csrf, conversation_uuid: convUuid }).toString(),
      }).catch(() => {});
    }
  });

  msgList?.addEventListener("click", (e) => {
    const qaBtn = e.target.closest("[data-quick-action]");
    if (!qaBtn) return;
    if (qaBtn.dataset.quickAction === "request_human") {
      openHandoffForm();
    } else if (qaBtn.dataset.quickPrompt) {
      sendCustomerText(qaBtn.dataset.quickPrompt);
    }
  });

  talkHumanBtn?.addEventListener("click", openHandoffForm);
  handoffCancelBtn?.addEventListener("click", () => handoffPanel?.classList.add("hidden"));

  handoffPanel?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const submitBtn = handoffPanel.querySelector('button[type="submit"]');
    const origBtnText = submitBtn?.textContent || "Start Live Support Chat";
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Connecting...";
    }
    try {
      const fd = new FormData(handoffPanel);
      const { d } = await postChatForm(urls.handoff, {
        issue: String(fd.get("issue") || ""),
      });
      if (d?.ok) {
        handoffPanel.classList.add("hidden");
        applyAvailability(d.availability, d.conversation);
        appendMessages(d.messages, true);
      } else {
        window.wbToast && window.wbToast(d?.error || "Unable to submit request.", "error");
      }
    } catch (_) {
      window.wbToast && window.wbToast("Connection issue while starting live support. Please try again.", "error");
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = origBtnText;
      }
    }
  });

  attachBtn?.addEventListener("click", () => fileInput?.click());
  fileInput?.addEventListener("change", async () => {
    const file = fileInput.files?.[0];
    if (!file) return;
    await ensureBootstrapped();
    const uploadOnce = async () => {
      const fd = new FormData();
      fd.append("_csrf", csrf);
      fd.append("conversation_uuid", convUuid);
      fd.append("image", file);
      const r = await fetch(urls.upload, {
        method: "POST",
        credentials: "same-origin",
        headers: { "X-Requested-With": "XMLHttpRequest", "X-CSRF-Token": csrf },
        body: fd,
      });
      const d = await r.json().catch(() => ({}));
      return { r, d };
    };
    try {
      let { r, d } = await uploadOnce();
      if (r.status === 404 || r.status === 403 || d?.csrf_expired) {
        await bootstrapChat(r.status === 404);
      if (!isBootstrapped) throw new Error("Contact required");
        ({ r, d } = await uploadOnce());
      }
      fileInput.value = "";
      if (d?.ok) {
        appendMessages(d.messages);
      } else {
        window.wbToast && window.wbToast(d?.error || "Image upload failed.", "error");
      }
    } catch (_) {
      fileInput.value = "";
    }
  });

  async function loadPickerProducts(q = "") {
    if (!pickerList) return;
    try {
      const r = await fetch(`${urls.products}?q=${encodeURIComponent(q)}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" },
        credentials: "same-origin",
      });
      const d = await r.json();
      const items = d?.products || [];
      if (!items.length) {
        pickerList.innerHTML = `<p class="text-[11px] text-silver/70 py-2 text-center">No matching products found.</p>`;
        return;
      }
      pickerList.innerHTML = items
        .map(
          (p) => `<button type="button" data-pick-pid="${p.id}" class="w-full flex items-center gap-2.5 rounded-lg border border-white/10 bg-graphite/80 p-1.5 text-left hover:border-gold/50 transition">
            <img src="${esc(p.image)}" class="h-9 w-9 rounded object-cover shrink-0">
            <div class="min-w-0 flex-1">
              <p class="font-semibold text-champagne text-[11px] truncate">${esc(p.name)}</p>
              <p class="text-[10px] text-gold">${esc(p.price_formatted)}</p>
            </div>
            <span class="text-[10px] text-gold font-semibold pr-1">Share</span>
          </button>`
        )
        .join("");
    } catch (_) {}
  }

  shareProdBtn?.addEventListener("click", () => {
    const opening = picker?.classList.contains("hidden");
    picker?.classList.toggle("hidden");
    if (opening) loadPickerProducts("");
  });
  pickerClose?.addEventListener("click", () => picker?.classList.add("hidden"));
  pickerSearch?.addEventListener("input", () => loadPickerProducts(pickerSearch.value));
  pickerList?.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-pick-pid]");
    if (!btn) return;
    picker?.classList.add("hidden");
    try {
      const { d } = await postChatForm(urls.share, { product_id: btn.dataset.pickPid });
      if (d?.ok) appendMessages(d.messages);
    } catch (_) {}
  });

  // CSAT Feedback
  document.getElementById("wb-chat-stars")?.addEventListener("click", (e) => {
    const starBtn = e.target.closest("[data-star]");
    if (!starBtn) return;
    selectedRating = parseInt(starBtn.dataset.star || "0", 10);
    document.querySelectorAll("#wb-chat-stars [data-star]").forEach((el) => {
      const v = parseInt(el.dataset.star || "0", 10);
      el.classList.toggle("text-gold", v <= selectedRating);
      el.classList.toggle("text-silver/40", v > selectedRating);
    });
    document.getElementById("wb-rating-comment-row")?.classList.remove("hidden");
  });

  document.getElementById("wb-rating-submit")?.addEventListener("click", async () => {
    if (!selectedRating || !convUuid) return;
    const comment = document.getElementById("wb-rating-comment")?.value || "";
    try {
      const { d } = await postChatForm(urls.rating, { score: String(selectedRating), comment });
      if (d?.ok) {
        convState.rating_score = selectedRating;
        ratingCard?.classList.add("hidden");
        window.wbToast && window.wbToast("Thank you for rating Woodland Blade Support!", "success");
      }
    } catch (_) {}
  });

  document.addEventListener("visibilitychange", startPolling);

  // Subtle greeting notification badge on initial arrival if returning unread messages exist
  if (convUuid) {
    setTimeout(() => {
      if (!isOpen) pollDelta();
    }, 1800);
  }
})();

