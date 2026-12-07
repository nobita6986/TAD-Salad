(() => {
  "use strict";

  const DATA = window.TAD_SALAD_DATA || {};
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const currencyFormatter = new Intl.NumberFormat("vi-VN");
  const formatPrice = (n) => currencyFormatter.format(Number(n) || 0);
  const formatDishPrice = (d) => {
    const raw = String(d?.priceDisplay ?? "").trim();
    if (!raw || /liên\s*hệ/i.test(raw)) return "Liên hệ";
    const num = Number(d?.price);
    if (Number.isFinite(num) && num > 0 && /^\d+$/.test(raw)) {
      return `${formatPrice(num)} đ`;
    }
    return raw;
  };

  document.addEventListener(
    "pointerdown",
    () => {
      document.documentElement.dataset.input = "pointer";
    },
    true
  );

  document.addEventListener(
    "keydown",
    (e) => {
      if (["Tab", "Enter", " ", "ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight"].includes(e.key)) {
        document.documentElement.dataset.input = "keyboard";
      }
    },
    true
  );

  /* ========================================================================
     0. 5-Palette UI Skin Switcher (matching tananhduong-web)
     ======================================================================== */
  const SKIN_META_COLORS = {
    tad: "#f5f1e8",
    ocean: "#eff6fb",
    charcoal: "#f3f1ed",
    royal: "#f1f2fb",
    teal: "#edf7f3",
  };
  let closeSkinMenuFn = null;

  function initSkinSwitcher() {
    const SKIN_KEY = "tad_salad_skin";
    const skinPicker = document.getElementById("tad-skin-picker");
    const skinTrigger = document.getElementById("tad-skin-trigger");
    const skinMenu = document.getElementById("tad-skin-menu");
    const skinActiveDots = document.getElementById("tad-skin-active-dots");
    if (!skinPicker || !skinTrigger || !skinMenu) return;

    const skinOpts = [...skinMenu.querySelectorAll("[data-skin-opt]")];
    const themeMeta = document.querySelector('meta[name="theme-color"]');

    const applySkin = (skin, save = true) => {
      const valid = skinOpts.some((b) => b.dataset.skinOpt === skin) ? skin : "tad";
      document.documentElement.setAttribute("data-skin", valid);
      if (themeMeta && SKIN_META_COLORS[valid]) {
        themeMeta.setAttribute("content", SKIN_META_COLORS[valid]);
      }
      if (save) {
        try {
          localStorage.setItem(SKIN_KEY, valid);
          localStorage.setItem("tad_theme_skin", valid);
        } catch (e) {}
      }
      skinOpts.forEach((btn) => {
        const active = btn.dataset.skinOpt === valid;
        btn.setAttribute("aria-checked", String(active));
        btn.classList.toggle("is-selected", active);
        if (active && skinActiveDots) {
          const dots = btn.querySelector(".tad-skin-dots");
          if (dots) skinActiveDots.innerHTML = dots.innerHTML;
        }
      });
    };

    const savedSkin = (() => {
      try {
        return localStorage.getItem(SKIN_KEY) || localStorage.getItem("tad_theme_skin") || "tad";
      } catch (e) {
        return "tad";
      }
    })();
    applySkin(savedSkin, false);

    const setSkinMenu = (open) => {
      skinMenu.hidden = !open;
      skinTrigger.setAttribute("aria-expanded", String(open));
      skinPicker.classList.toggle("is-open", open);
    };
    closeSkinMenuFn = () => setSkinMenu(false);

    skinTrigger.addEventListener("click", (e) => {
      e.stopPropagation();
      setSkinMenu(skinMenu.hidden);
    });

    skinOpts.forEach((btn) => {
      btn.addEventListener("click", () => {
        applySkin(btn.dataset.skinOpt, true);
        setSkinMenu(false);
      });
    });

    document.addEventListener("click", (e) => {
      if (!skinMenu.hidden && !skinPicker.contains(e.target)) {
        setSkinMenu(false);
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !skinMenu.hidden) {
        setSkinMenu(false);
        skinTrigger.focus();
      }
    });
  }

  /* ========================================================================
     1. Slide-out Navigation Drawer (#site-drawer)
     ======================================================================== */
  function initDrawer() {
    const drawer = document.querySelector("#site-drawer");
    const toggleBtn = document.querySelector("#menu-toggle") || document.querySelector(".menu-link");
    if (!drawer || !toggleBtn) return;

    const closeTriggers = drawer.querySelectorAll("[data-drawer-close]");
    const navLinks = drawer.querySelectorAll(".drawer-nav a");
    let prevOverflow = "";
    let closeTimer = null;

    function openDrawer(e) {
      if (e) e.preventDefault();
      if (typeof closeSkinMenuFn === "function") closeSkinMenuFn();
      if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
      }
      prevOverflow = document.body.style.overflow;
      drawer.hidden = false;
      drawer.setAttribute("aria-hidden", "false");
      toggleBtn.setAttribute("aria-expanded", "true");
      document.body.style.overflow = "hidden";

      requestAnimationFrame(() => {
        drawer.classList.add("is-open");
      });

      const firstFocus = drawer.querySelector(".drawer-close") || drawer.querySelector("a, button");
      if (firstFocus) {
        setTimeout(() => firstFocus.focus({ preventScroll: true }), 40);
      }
    }

    function closeDrawer() {
      if (drawer.hidden) return;
      drawer.classList.remove("is-open");
      drawer.setAttribute("aria-hidden", "true");
      toggleBtn.setAttribute("aria-expanded", "false");

      if (!document.body.classList.contains("dish-open")) {
        document.body.style.overflow = prevOverflow;
      }

      const finishHide = () => {
        drawer.hidden = true;
        closeTimer = null;
      };

      if (reducedMotion.matches) {
        finishHide();
      } else {
        closeTimer = setTimeout(finishHide, 300);
      }

      if (toggleBtn.isConnected) {
        toggleBtn.focus({ preventScroll: true });
      }
    }

    toggleBtn.addEventListener("click", (e) => {
      if (drawer.hidden) {
        openDrawer(e);
      } else {
        e.preventDefault();
        closeDrawer();
      }
    });

    closeTriggers.forEach((btn) => btn.addEventListener("click", closeDrawer));
    navLinks.forEach((link) => {
      link.addEventListener("click", () => {
        closeDrawer();
      });
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !drawer.hidden) {
        closeDrawer();
      }
    });
  }

  /* ========================================================================
     2. Shared AJAX Order / Inquiry Submission (action=tad_submit_order)
     ======================================================================== */
  async function submitTadOrderForm(form, explicitFeedbackEl) {
    if (!form) return;
    if (typeof form.reportValidity === "function" && !form.reportValidity()) return;

    const feedback = explicitFeedbackEl || form.querySelector(".order-feedback");
    const submitBtn = form.querySelector('button[type="submit"]');
    const ajaxUrl = DATA.ajaxUrl;

    if (!ajaxUrl) {
      if (feedback) {
        feedback.hidden = false;
        feedback.innerHTML = "";
        const err = document.createElement("div");
        err.className = "order-error";
        err.textContent = "Không tìm thấy đường dẫn xử lý đơn hàng. Vui lòng gọi hotline để được hỗ trợ.";
        feedback.append(err);
      }
      return;
    }

    const originalText = submitBtn ? submitBtn.textContent : "";
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.setAttribute("aria-busy", "true");
    }

    if (feedback) {
      feedback.hidden = true;
      feedback.innerHTML = "";
    }

    try {
      const formData = new FormData(form);
      if (!formData.get("action")) {
        formData.set("action", "tad_submit_order");
      }
      if (!formData.get("nonce") && DATA.nonce) {
        formData.set("nonce", DATA.nonce);
      }

      const res = await fetch(ajaxUrl, {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      });

      const payload = await res.json();
      if (!res.ok || !payload || !payload.success) {
        const msg =
          payload?.data?.message ||
          "Không thể gửi yêu cầu lúc này. Quý khách vui lòng kiểm tra lại thông tin.";
        throw new Error(msg);
      }

      const orderCode = payload.data?.order_code || "";
      const message =
        payload.data?.message || "Đơn hàng của quý khách đã được tiếp nhận thành công.";

      if (feedback) {
        const box = document.createElement("div");
        box.className = "order-success";
        if (orderCode) {
          const codeEl = document.createElement("strong");
          codeEl.textContent = orderCode;
          box.append(codeEl);
        }
        const msgEl = document.createElement("span");
        msgEl.textContent = message;
        box.append(msgEl);
        feedback.replaceChildren(box);
        feedback.hidden = false;
      }

      const preserved = {
        dish_id: form.querySelector('input[name="dish_id"]')?.value || "",
        dish_name: form.querySelector('input[name="dish_name"]')?.value || "",
        order_type: form.querySelector('[name="order_type"]')?.value || "",
      };

      form.reset();

      const dishIdInput = form.querySelector('input[name="dish_id"]');
      const dishNameInput = form.querySelector('input[name="dish_name"]');
      const orderTypeInput = form.querySelector('[name="order_type"]');
      const qtyInput = form.querySelector('input[name="quantity"]');
      if (dishIdInput) dishIdInput.value = preserved.dish_id;
      if (dishNameInput) dishNameInput.value = preserved.dish_name;
      if (orderTypeInput && preserved.order_type) orderTypeInput.value = preserved.order_type;
      if (qtyInput && !qtyInput.value) qtyInput.value = "1";
    } catch (err) {
      if (feedback) {
        const box = document.createElement("div");
        box.className = "order-error";
        box.textContent = err?.message || "Có lỗi xảy ra, vui lòng thử lại sau.";
        feedback.replaceChildren(box);
        feedback.hidden = false;
      }
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.removeAttribute("aria-busy");
        if (originalText && submitBtn.textContent !== originalText) {
          submitBtn.textContent = originalText;
        }
      }
    }
  }

  /* ========================================================================
     3. Homepage Rotating Walnut Table, Carousel & Flying-Plate Modal
     ======================================================================== */
  function initRotatingTable() {
    const wheel = document.querySelector("#wheel");
    const track = document.querySelector("#menu-track");
    const details = document.querySelector("#details");
    const pager = document.querySelector("#pager");
    const stage = document.querySelector("#stage");
    const dialog = document.querySelector("#dish-dialog");
    const panel = document.querySelector("#detail-panel");
    const flyer = document.querySelector("#flying-plate");
    const dishes = DATA.dishes;
    const ingredientCatalog = DATA.ingredientCatalog || {};

    if (!wheel || !track || !details || !pager || !Array.isArray(dishes) || !dishes.length) {
      return;
    }

    const PAGE_SIZE = 12;
    const PAGE_COUNT = Math.ceil(dishes.length / PAGE_SIZE);
    let selectedDishIndex = 0;
    let menuPage = 0;
    let tableTurn = 0;
    let detailState = "idle";

    const plates = Array.from({ length: 4 }, (_, i) => {
      const plate = document.createElement("div");
      plate.className = "plate-position";
      plate.style.setProperty("--angle", `${i * 90}deg`);
      plate.setAttribute("aria-hidden", "true");
      const img = new Image();
      const dish = dishes[i % dishes.length];
      img.src = dish.image;
      img.alt = "";
      img.draggable = false;
      plate.append(img);
      wheel.append(plate);
      return img;
    });

    function renderMenuPage() {
      track.replaceChildren();
      dishes.slice(menuPage * PAGE_SIZE, (menuPage + 1) * PAGE_SIZE).forEach((d, localIndex) => {
        const index = menuPage * PAGE_SIZE + localIndex;
        const b = document.createElement("button");
        b.className = "dish-card";
        b.type = "button";
        b.dataset.index = String(index);
        const priceText = formatDishPrice(d);
        b.setAttribute("aria-pressed", String(index === selectedDishIndex));
        b.setAttribute("aria-label", `${d.name}, ${priceText}`);

        const img = document.createElement("img");
        img.src = d.image;
        img.alt = "";
        img.draggable = false;

        const textWrap = document.createElement("span");
        const titleEl = document.createElement("strong");
        titleEl.textContent = d.name;
        const priceEl = document.createElement("span");
        priceEl.className = "card-price";
        priceEl.textContent = priceText;
        textWrap.append(titleEl, priceEl);

        b.append(img, textWrap);
        b.addEventListener("click", () => selectDish(index));
        track.append(b);
      });

      const counter = document.querySelector("#counter");
      if (counter) {
        counter.textContent = `TRANG ${String(menuPage + 1).padStart(2, "0")} / ${String(PAGE_COUNT).padStart(2, "0")}`;
      }

      [...pager.children].forEach((b, i) => {
        b.classList.toggle("active", i === menuPage);
        b.setAttribute("aria-current", i === menuPage ? "page" : "false");
      });
    }

    let menuAnimating = false;
    async function changeMenuPage(index, direction) {
      if (detailState !== "idle" || menuAnimating || PAGE_COUNT <= 1) return;
      const nextPage = (index + PAGE_COUNT) % PAGE_COUNT;
      if (nextPage === menuPage) return;

      if (reducedMotion.matches) {
        menuPage = nextPage;
        renderMenuPage();
        return;
      }

      const sign = direction ?? (nextPage > menuPage ? 1 : -1);
      const controls = [
        document.querySelector("#previous"),
        document.querySelector("#next"),
        ...pager.children,
      ].filter(Boolean);
      const animations = [];
      menuAnimating = true;
      track.inert = true;
      track.setAttribute("aria-busy", "true");
      controls.forEach((b) => b.setAttribute("aria-disabled", "true"));

      try {
        await Promise.all(
          dishes.slice(nextPage * PAGE_SIZE, (nextPage + 1) * PAGE_SIZE).map((d) => {
            const img = new Image();
            img.src = d.image;
            return img.decode().catch(() => {});
          })
        );

        const oldCards = [...track.children];
        const layout = getComputedStyle(track);
        const oldHeight = track.getBoundingClientRect().height;
        const outgoing = document.createElement("div");
        outgoing.className = "menu-outgoing";
        outgoing.setAttribute("aria-hidden", "true");
        outgoing.inert = true;
        outgoing.style.gridTemplateColumns = layout.gridTemplateColumns;
        outgoing.style.gap = layout.gap;
        outgoing.style.padding = layout.padding;

        track.style.minHeight = `${oldHeight}px`;
        track.classList.add("is-paging");
        menuPage = nextPage;
        renderMenuPage();
        const newCards = [...track.children];
        outgoing.append(...oldCards);
        track.append(outgoing);

        const distance = track.getBoundingClientRect().width + 16;
        const speed = 1.25;
        const stagger = 48 / speed;
        const exitDuration = 480 / speed;
        const entryDuration = 540 / speed;
        const cols = Math.min(4, Math.max(1, Math.round(track.getBoundingClientRect().width / Math.max(1, oldCards[0]?.getBoundingClientRect().width || 240))));
        const entryStart = exitDuration + (cols - 1) * stagger;

        const slide = (elements, entering) =>
          elements.map((el, i) => {
            const col = i % cols;
            const order = sign > 0 ? col : cols - 1 - col;
            const animation = el.animate(
              [
                { transform: `translateX(${entering ? sign * distance : 0}px)` },
                { transform: `translateX(${entering ? 0 : -sign * distance}px)` },
              ],
              {
                duration: entering ? entryDuration : exitDuration,
                delay: order * stagger + (entering ? entryStart : 0),
                easing: entering ? "cubic-bezier(.22,.61,.36,1)" : "cubic-bezier(.4,0,.6,1)",
                fill: "both",
              }
            );
            animations.push(animation);
            return animation.finished;
          });

        await Promise.all([...slide(oldCards, false), ...slide(newCards, true)]);
      } finally {
        track.querySelector(".menu-outgoing")?.remove();
        animations.forEach((a) => a.cancel());
        track.classList.remove("is-paging");
        track.style.minHeight = "";
        track.inert = false;
        track.removeAttribute("aria-busy");
        controls.forEach((b) => b.removeAttribute("aria-disabled"));
        menuAnimating = false;
      }
    }

    for (let i = 0; i < PAGE_COUNT; i++) {
      const dot = document.createElement("button");
      dot.type = "button";
      dot.setAttribute("aria-label", `Trang menu ${i + 1}`);
      dot.addEventListener("click", () => changeMenuPage(i));
      pager.append(dot);
    }

    function selectDish(index, initial = false) {
      if (detailState !== "idle") return;
      if (index === selectedDishIndex && !initial) return;
      const d = dishes[index];
      if (!d) return;

      if (!initial) {
        tableTurn++;
        plates[tableTurn % 4].src = d.image;
        wheel.style.setProperty("--rotation", `${-tableTurn * 90}deg`);
      }

      selectedDishIndex = index;
      const nameEl = document.querySelector("#dish-name");
      const catEl = document.querySelector("#category");
      const descEl = document.querySelector("#description");
      const priceEl = document.querySelector("#price");
      const timeEl = document.querySelector("#time");
      const calEl = document.querySelector("#calories");
      const tagsEl = document.querySelector("#tags");

      if (nameEl) nameEl.textContent = d.name || "";
      if (catEl) catEl.textContent = d.category || "";
      if (descEl) descEl.textContent = d.description || "";
      if (priceEl) priceEl.textContent = formatDishPrice(d);
      if (timeEl) timeEl.textContent = d.time || "";
      if (calEl) {
        const metaParts = [d.calories, d.serving].filter(Boolean);
        calEl.textContent = metaParts.length ? metaParts.join(" · ") : "1 phần";
      }

      if (tagsEl) {
        const tagList = Array.isArray(d.tags) ? d.tags : [];
        tagsEl.replaceChildren(
          ...tagList.map((t) => {
            const el = document.createElement("span");
            el.textContent = t;
            return el;
          })
        );
      }

      [...track.children].forEach((b) =>
        b.setAttribute("aria-pressed", String(Number(b.dataset.index) === selectedDishIndex))
      );

      if (!initial) {
        details.classList.remove("changing");
        void details.offsetWidth;
        details.classList.add("changing");
      }
    }

    document
      .querySelector("#previous")
      ?.addEventListener("click", () => changeMenuPage(menuPage - 1, -1));
    document
      .querySelector("#next")
      ?.addEventListener("click", () => changeMenuPage(menuPage + 1, 1));

    track.addEventListener("keydown", (e) => {
      const cards = [...track.children];
      const i = cards.indexOf(document.activeElement);
      if (i < 0 || !cards.length) return;

      let target;
      const cols = window.innerWidth <= 600 ? 2 : 4;
      if (e.key === "ArrowRight") target = (i + 1) % cards.length;
      if (e.key === "ArrowLeft") target = (i + cards.length - 1) % cards.length;
      if (e.key === "ArrowDown") target = Math.min(cards.length - 1, i + cols);
      if (e.key === "ArrowUp") target = Math.max(0, i - cols);
      if (e.key === "Home") target = 0;
      if (e.key === "End") target = cards.length - 1;

      if (target !== undefined) {
        e.preventDefault();
        cards[target]?.focus({ preventScroll: true });
      }
    });

    if (!stage || !dialog || !panel || !flyer) {
      renderMenuPage();
      selectDish(0, true);
      return;
    }

    let transitionId = 0;
    let activeAnimations = [];
    let returnFocus = null;
    let previousOverflow = "";
    let detailMotion = null;

    const quickOrderBox = document.querySelector("#quick-order-box");
    const quickOrderForm = document.querySelector("#quick-order-form");
    const quickOrderFeedback = document.querySelector("#quick-order-feedback");

    function syncQuickOrderDish(d) {
      if (!quickOrderForm || !d) return;
      const idInput = quickOrderForm.querySelector('input[name="dish_id"]');
      const nameInput = quickOrderForm.querySelector('input[name="dish_name"]');
      if (idInput) idInput.value = d.id != null ? String(d.id) : "";
      if (nameInput) nameInput.value = d.name || "";
    }

    function renderDishDetails(d) {
      const mName = document.querySelector("#modal-name");
      const mCat = document.querySelector("#modal-category");
      const mDesc = document.querySelector("#modal-description");
      const mTime = document.querySelector("#modal-time");
      const mCal = document.querySelector("#modal-calories");
      const mServing = document.querySelector("#modal-serving");
      const mPrice = document.querySelector("#modal-price");
      const mIng = document.querySelector("#modal-ingredients");

      if (mName) mName.textContent = d.name || "";
      if (mCat) mCat.textContent = d.category || "";
      if (mDesc) mDesc.textContent = d.description || "";
      if (mTime) mTime.textContent = d.time || "10–15 phút";
      if (mCal) {
        const calText = [d.calories, d.serving].filter(Boolean).join(" · ");
        mCal.textContent = calText || "1 phần tươi mới";
      }
      if (mServing) mServing.textContent = d.serving || "1 người thưởng thức";
      if (mPrice) mPrice.textContent = formatDishPrice(d);

      if (mIng) {
        const ingList = Array.isArray(d.ingredients) ? d.ingredients : [];
        mIng.replaceChildren(
          ...ingList
            .map((entryItem) => {
              let name = "";
              let cell = null;

              if (entryItem && typeof entryItem === "object") {
                name = String(entryItem.label || "").trim();
                cell = entryItem.cell ?? null;
              } else {
                const catalogEntry = ingredientCatalog[entryItem];
                name = Array.isArray(catalogEntry) ? catalogEntry[0] : String(entryItem || "").trim();
                cell = Array.isArray(catalogEntry) ? catalogEntry[1] : null;
              }

              if (!name) return null;

              const item = document.createElement("li");
              item.className = "ingredient-item";

              const photo = document.createElement("span");
              photo.className = "ingredient-photo";
              photo.setAttribute("aria-hidden", "true");

              if (cell !== null && cell !== undefined && Number.isFinite(Number(cell))) {
                const idx = Number(cell);
                photo.style.setProperty("--ingredient-x", `${(idx % 5) * 25}%`);
                photo.style.setProperty("--ingredient-y", `${(Math.floor(idx / 5) * 100) / 3}%`);
              } else {
                photo.classList.add("is-fallback");
                photo.textContent = name.charAt(0).toUpperCase();
              }

              const label = document.createElement("span");
              label.className = "ingredient-name";
              label.textContent = name;

              item.append(photo, label);
              return item;
            })
            .filter(Boolean)
        );
      }

      if (quickOrderBox) quickOrderBox.hidden = true;
      if (quickOrderFeedback) {
        quickOrderFeedback.hidden = true;
        quickOrderFeedback.innerHTML = "";
      }
      syncQuickOrderDish(d);
    }

    async function runDetailAnimation(el, keyframes, options) {
      const animation = el.animate(keyframes, {
        fill: "forwards",
        ...options,
      });
      activeAnimations.push(animation);
      await animation.finished;
    }

    function resetDishDetails() {
      if (detailState === "idle") return;
      transitionId++;
      detailState = "idle";
      const wheelTransition = wheel.style.transition;
      wheel.style.transition = "none";
      document.body.classList.remove("dish-open");
      dialog.classList.remove("returning");
      void wheel.offsetWidth;
      activeAnimations.forEach((a) => a.cancel());
      activeAnimations = [];
      detailMotion = null;
      void wheel.offsetWidth;
      wheel.style.transition = wheelTransition;
      document.body.style.overflow = previousOverflow;
      plates.forEach((img) => img.classList.remove("lifted"));
      panel.hidden = true;
      panel.inert = false;
      panel.style.visibility = "";
      panel.classList.remove("forming");
      if (quickOrderBox) quickOrderBox.hidden = true;
      flyer.hidden = true;
      dialog.removeAttribute("aria-busy");
      const statusEl = document.querySelector("#detail-status");
      if (statusEl) statusEl.textContent = "";
      if (dialog.open) dialog.close();
      if (returnFocus?.isConnected) {
        returnFocus.focus({ preventScroll: true });
      }
    }

    async function closeDishDetails() {
      if (detailState === "idle" || detailState.startsWith("closing") || detailState === "returning") {
        return;
      }
      if (
        detailState !== "open" ||
        reducedMotion.matches ||
        !detailMotion ||
        detailMotion.width !== innerWidth ||
        detailMotion.height !== innerHeight
      ) {
        resetDishDetails();
        return;
      }
      const run = ++transitionId;
      if (quickOrderBox) quickOrderBox.hidden = true;
      panel.inert = true;
      dialog.focus({ preventScroll: true });
      dialog.setAttribute("aria-busy", "true");

      const reverse = (animations) =>
        Promise.all(
          animations.map((animation) => {
            animation.reverse();
            return animation.finished;
          })
        );

      try {
        detailState = "closing-content";
        await reverse(detailMotion.content);
        if (run !== transitionId) return;

        detailState = "closing-surface";
        panel.hidden = true;
        flyer.hidden = false;
        await reverse([detailMotion.surface]);
        if (run !== transitionId) return;

        detailState = "returning";
        dialog.classList.add("returning");
        const returnAnimations = detailMotion.flight.filter((animation) =>
          animation.effect.getKeyframes().some((frame) => frame.opacity !== undefined)
        );
        returnAnimations.forEach((animation) => {
          animation.currentTime = 1000;
        });

        const returnPlate = runDetailAnimation(
          flyer,
          [
            { transform: getComputedStyle(flyer).transform },
            { transform: `translate(0,0) scale(${detailMotion.homeScaleX},${detailMotion.homeScaleY})` },
          ],
          {
            delay: 420,
            duration: 580,
            easing: "cubic-bezier(.4,0,.2,1)",
          }
        );

        const lowerTable = runDetailAnimation(
          wheel,
          [{ translate: getComputedStyle(wheel).translate }, { translate: "0 0" }],
          {
            delay: 420,
            duration: 580,
            easing: "cubic-bezier(.4,0,.2,1)",
          }
        );

        await Promise.all([reverse(returnAnimations), returnPlate, lowerTable]);
        if (run === transitionId) resetDishDetails();
      } catch (error) {
        if (run === transitionId) {
          resetDishDetails();
          console.error("Dish close transition failed", error);
        }
      }
    }

    async function openDishDetails() {
      if (detailState !== "idle" || menuAnimating) return;
      detailState = "flying";
      const run = ++transitionId;
      returnFocus = document.activeElement;
      detailMotion = { width: innerWidth, height: innerHeight };

      wheel.getAnimations().forEach((a) => a.finish());
      const img = plates[tableTurn % 4];
      const rect = img.getBoundingClientRect();
      const d = dishes[selectedDishIndex];
      const restingSize = getComputedStyle(img);

      detailMotion.homeScaleX = parseFloat(restingSize.width) / rect.width;
      detailMotion.homeScaleY = parseFloat(restingSize.height) / rect.height;

      renderDishDetails(d);
      flyer.querySelector("img").src = img.src;
      flyer.hidden = false;
      flyer.style.cssText = `left:${rect.left}px;top:${rect.top}px;width:${rect.width}px;height:${rect.height}px`;
      panel.hidden = true;
      panel.inert = true;
      panel.style.visibility = "";
      panel.scrollTop = 0;
      panel.classList.remove("forming");
      dialog.setAttribute("aria-busy", "true");

      const statusEl = document.querySelector("#detail-status");
      if (statusEl) statusEl.textContent = "Đang mở chi tiết " + d.name;

      previousOverflow = document.body.style.overflow;
      document.body.style.overflow = "hidden";
      dialog.showModal();
      dialog.focus({ preventScroll: true });
      img.classList.add("lifted");
      document.body.classList.add("dish-open");

      try {
        if (!reducedMotion.matches) {
          const size = Math.min(340, innerWidth - 64, innerHeight * 0.46);
          const dx = innerWidth / 2 - (rect.left + rect.width / 2);
          const dy = innerHeight / 2 - (rect.top + rect.height / 2);
          const scale = size / rect.width;
          const pose = `translate(${dx}px,${dy}px) scale(${scale})`;

          detailState = "spinning";
          const surface = flyer.querySelector(".plate-solid");
          const photo = flyer.querySelector("img");

          await Promise.all([
            runDetailAnimation(
              flyer,
              [{ transform: "translate(0,0) scale(1)" }, { transform: pose }],
              { duration: 580, easing: "cubic-bezier(.22,.7,.2,1)" }
            ),
            runDetailAnimation(
              photo,
              [{ transform: "rotate(0deg)" }, { transform: "rotate(360deg)" }],
              { duration: 1000, easing: "linear" }
            ),
            runDetailAnimation(surface, [{ opacity: 0 }, { opacity: 1 }], {
              delay: 800,
              duration: 160,
              easing: "ease-out",
            }),
            runDetailAnimation(photo, [{ opacity: 1 }, { opacity: 0 }], {
              delay: 800,
              duration: 200,
              easing: "ease-in-out",
            }),
          ]);
          if (run !== transitionId) return;

          detailMotion.flight = activeAnimations.slice();
          detailState = "expanding";
          panel.classList.add("forming");
          panel.hidden = false;
          panel.style.visibility = "hidden";

          const bounds = panel.getBoundingClientRect();
          const panelStyle = getComputedStyle(panel);
          const corner = parseFloat(panelStyle.borderTopLeftRadius);
          const targetWidth = bounds.width / scale;
          const targetHeight = bounds.height / scale;
          const offsetX = (bounds.left + bounds.width / 2 - innerWidth / 2) / scale;
          const offsetY = (bounds.top + bounds.height / 2 - innerHeight / 2) / scale;

          await runDetailAnimation(
            surface,
            [
              {
                width: `${rect.width * 0.92}px`,
                height: `${rect.height * 0.92}px`,
                borderRadius: "50%",
                transform: "translate(-50%,-50%)",
                boxShadow: "0 0 0 #13211400",
              },
              {
                width: `${targetWidth}px`,
                height: `${targetHeight}px`,
                borderRadius: `${corner / scale}px`,
                transform: `translate(calc(-50% + ${offsetX}px),calc(-50% + ${offsetY}px))`,
                boxShadow: `0 ${30 / scale}px ${100 / scale}px #1321142a`,
              },
            ],
            { duration: 820, easing: "cubic-bezier(.4,0,.2,1)" }
          );
          if (run !== transitionId) return;

          detailMotion.surface = activeAnimations[activeAnimations.length - 1];
          panel.style.visibility = "";
          flyer.hidden = true;
          panel.classList.remove("forming");
          detailState = "revealing";

          const contentStart = activeAnimations.length;
          await Promise.all(
            [...panel.children].map((el) =>
              runDetailAnimation(
                el,
                [
                  { opacity: 0, transform: "translateY(7px)" },
                  { opacity: 1, transform: "translateY(0)" },
                ],
                { duration: 220, easing: "ease-out" }
              )
            )
          );
          detailMotion.content = activeAnimations.slice(contentStart);
        }

        if (run !== transitionId) return;
        flyer.hidden = true;
        panel.hidden = false;
        panel.inert = false;
        detailState = "open";
        dialog.removeAttribute("aria-busy");
        if (statusEl) statusEl.textContent = "";
        panel.querySelector(".dialog-close")?.focus({ preventScroll: true });
      } catch (error) {
        if (run === transitionId) {
          closeDishDetails();
          console.error("Dish detail transition failed", error);
        }
      }
    }

    stage.addEventListener("click", (e) => {
      if (e.target.closest(".table-wheel, .orbit-hint")) openDishDetails();
    });

    stage.addEventListener("keydown", (e) => {
      if (e.target === stage && (e.key === "Enter" || e.key === " ")) {
        e.preventDefault();
        openDishDetails();
      }
    });

    const orderDishBtn = document.querySelector("#order-dish");
    if (orderDishBtn) {
      orderDishBtn.addEventListener("click", () => {
        const d = dishes[selectedDishIndex];
        syncQuickOrderDish(d);
        if (quickOrderBox) {
          const willOpen = quickOrderBox.hidden;
          quickOrderBox.hidden = !willOpen;
          orderDishBtn.setAttribute("aria-expanded", String(willOpen));
          if (willOpen) {
            quickOrderBox.scrollIntoView({ behavior: reducedMotion.matches ? "auto" : "smooth", block: "nearest" });
            quickOrderBox.querySelector('input[name="customer_name"]')?.focus({ preventScroll: true });
          }
        }
        dialog.dispatchEvent(
          new CustomEvent("dish:order", {
            bubbles: true,
            detail: {
              index: selectedDishIndex,
              id: d.id,
              name: d.name,
              price: d.price,
              quantity: 1,
            },
          })
        );
      });
    }

    dialog.querySelector(".dialog-close")?.addEventListener("click", closeDishDetails);
    dialog.addEventListener("cancel", (e) => {
      e.preventDefault();
      closeDishDetails();
    });

    dialog.addEventListener("keydown", (e) => {
      if (e.key !== "Tab") return;
      const focusables = [
        ...dialog.querySelectorAll(
          'button, a[href], input:not([type="hidden"]), select, textarea'
        ),
      ].filter((el) => el.getClientRects().length && !el.disabled && !el.closest("[inert]"));

      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      if (!first) {
        e.preventDefault();
        dialog.focus({ preventScroll: true });
        return;
      }
      if (e.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
        e.preventDefault();
        first.focus();
      }
    });

    dialog.addEventListener("click", (e) => {
      if (e.target === dialog && detailState === "open") closeDishDetails();
    });

    dialog.addEventListener("close", () => {
      if (!dialog.open && detailState !== "idle") resetDishDetails();
    });

    renderMenuPage();
    selectDish(0, true);
  }

  /* ========================================================================
     4. Menu Catalog Page (/thuc-don/) Filters & Quick Order Dialog
     ======================================================================== */
  function initCatalogPage() {
    const filterButtons = document.querySelectorAll(".menu-filters .filter-pill[data-filter]");
    const cards = document.querySelectorAll(".menu-catalog-grid .catalog-card");

    if (filterButtons.length && cards.length) {
      filterButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
          const target = btn.dataset.filter || "all";
          filterButtons.forEach((other) => {
            const active = other === btn;
            other.classList.toggle("is-active", active);
            other.setAttribute("aria-pressed", String(active));
          });

          cards.forEach((card) => {
            const cats = (card.dataset.category || "").split(/\s+/).filter(Boolean);
            const visible = target === "all" || cats.includes(target);
            card.hidden = !visible;
          });
        });
      });
    }

    const catalogDialog = document.querySelector("#catalog-order-dialog");
    const catalogForm = document.querySelector("#catalog-order-form");
    const orderBtns = document.querySelectorAll(".catalog-order-btn");

    if (catalogDialog && catalogForm && orderBtns.length) {
      const dialogTitle = catalogDialog.querySelector("#catalog-modal-title, #catalog-dialog-dish-name, h2");
      const dialogPrice = catalogDialog.querySelector("#catalog-modal-price, #catalog-dialog-dish-price");
      const feedbackEl = catalogForm.querySelector(".order-feedback");
      let lastTrigger = null;

      function closeCatalogDialog() {
        if (catalogDialog.open) catalogDialog.close();
        if (lastTrigger?.isConnected) {
          lastTrigger.focus({ preventScroll: true });
        }
      }

      orderBtns.forEach((btn) => {
        btn.addEventListener("click", () => {
          lastTrigger = btn;
          const dishId = btn.dataset.dishId || "";
          const dishName = btn.dataset.dishName || "";
          const dishPrice = btn.dataset.dishPrice || "";

          const idInput = catalogForm.querySelector('input[name="dish_id"]');
          const nameInput = catalogForm.querySelector('input[name="dish_name"]');
          if (idInput) idInput.value = dishId;
          if (nameInput) nameInput.value = dishName;

          if (dialogTitle && dishName) {
            dialogTitle.textContent = dishName;
          }
          if (dialogPrice) {
            const label = !dishPrice || /liên\s*hệ/i.test(dishPrice) ? "Liên hệ" : dishPrice;
            dialogPrice.textContent = `Giá tham khảo: ${label}`;
          }
          if (feedbackEl) {
            feedbackEl.hidden = true;
            feedbackEl.innerHTML = "";
          }

          catalogDialog.showModal();
          catalogForm.querySelector('input[name="customer_name"]')?.focus({ preventScroll: true });
        });
      });

      catalogDialog.querySelector(".dialog-close")?.addEventListener("click", closeCatalogDialog);
      catalogDialog.addEventListener("click", (e) => {
        if (e.target === catalogDialog) closeCatalogDialog();
      });
      catalogDialog.addEventListener("cancel", (e) => {
        e.preventDefault();
        closeCatalogDialog();
      });
    }
  }

  /* ========================================================================
     5. Single Product Gallery Thumbnail Switcher
     ======================================================================== */
  function initSingleProductMedia() {
    const mainImg = document.querySelector("#tad-single-main-img");
    const thumbs = document.querySelectorAll(".tad-product-thumbs .tad-product-thumb[data-src]");
    if (!mainImg || !thumbs.length) return;

    thumbs.forEach((btn) => {
      btn.addEventListener("click", () => {
        const src = btn.dataset.src;
        if (!src) return;
        mainImg.src = src;
        if (btn.dataset.label) {
          mainImg.alt = btn.dataset.label;
        }
        thumbs.forEach((other) => {
          const active = other === btn;
          other.classList.toggle("is-active", active);
          other.setAttribute("aria-selected", String(active));
        });
      });
    });
  }

  /* ========================================================================
     6. Order, Quick-Order & Contact / Catering AJAX Forms
     ======================================================================== */
  function initOrderForms() {
    const forms = document.querySelectorAll("form.tad-form");
    forms.forEach((form) => {
      if (form.dataset.tadBound === "1") return;
      form.dataset.tadBound = "1";
      form.addEventListener("submit", (e) => {
        e.preventDefault();
        submitTadOrderForm(form);
      });
    });
  }

  /* ========================================================================
     7. Single Article Share / Copy Link Button
     ======================================================================== */
  function initCopyLinkButtons() {
    const copyBtn = document.getElementById("tad-copy-link");
    if (!copyBtn) return;
    const defaultText = copyBtn.textContent;
    copyBtn.addEventListener("click", () => {
      const url = copyBtn.dataset.url || window.location.href;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(() => {
          copyBtn.textContent = "✓ Đã sao chép liên kết!";
          setTimeout(() => {
            copyBtn.textContent = defaultText;
          }, 2200);
        });
      }
    });
  }

  initSkinSwitcher();
  initDrawer();
  initRotatingTable();
  initCatalogPage();
  initSingleProductMedia();
  initOrderForms();
  initCopyLinkButtons();
})();
