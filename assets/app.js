(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion:reduce)').matches;

  const headerAccounts = $$('.header-account');
  headerAccounts.forEach(account => {
    account.addEventListener('toggle', () => {
      if (!account.open) return;
      headerAccounts.forEach(other => {
        if (other !== account) other.open = false;
      });
    });
  });
  document.addEventListener('click', event => {
    headerAccounts.forEach(account => {
      if (account.open && !account.contains(event.target)) account.open = false;
    });
  });

  const adminPanels = $$('.admin-page [data-admin-panel]');
  const adminTabs = $$('.admin-page [data-admin-tab]');
  if (adminPanels.length) {
    const showAdminPanel = () => {
      let tab = (location.hash || '#overview').replace(/^#/, '');
      if (!adminPanels.some(panel => panel.dataset.adminPanel === tab)) tab = 'overview';
      adminPanels.forEach(panel => { panel.hidden = panel.dataset.adminPanel !== tab; });
      adminTabs.forEach(link => link.classList.toggle('active', link.dataset.adminTab === tab));
    };
    showAdminPanel();
    addEventListener('hashchange', showAdminPanel);
  }

  $$('.permission-search').forEach(search => {
    search.addEventListener('input', () => {
      const picker = search.closest('.permission-picker');
      const keyword = search.value.trim().toLowerCase();
      $$('.permission-option', picker).forEach(option => {
        option.hidden = keyword !== '' && !String(option.dataset.permissionName || '').includes(keyword);
      });
    });
  });

  const couponType = $('#coupon-type');
  const couponValue = $('#coupon-value');
  const couponValueLabel = $('#coupon-value-label');
  const couponValueHelp = $('#coupon-value-help');
  const couponCap = $('#coupon-cap');
  const couponCapField = $('#coupon-cap-field');
  if (couponType && couponValue && couponValueLabel && couponValueHelp && couponCap && couponCapField) {
    let previousType = couponType.value;
    const updateCouponFields = clearValue => {
      const isPercent = couponType.value === 'percent';
      couponValueLabel.textContent = isPercent ? 'Mức giảm (%)' : 'Số tiền giảm (₫)';
      couponValueHelp.textContent = isPercent
        ? 'Nhập tỷ lệ giảm từ 1 đến 100%.'
        : 'Nhập số tiền muốn giảm bằng đồng, ví dụ: 50000.';
      couponValue.placeholder = isPercent ? 'Ví dụ: 10' : 'Ví dụ: 50000';
      if (isPercent) couponValue.max = '100';
      else couponValue.removeAttribute('max');
      couponCap.disabled = !isPercent;
      couponCapField.hidden = !isPercent;
      if (clearValue) couponValue.value = '';
    };
    couponType.addEventListener('change', () => {
      const typeChanged = couponType.value !== previousType;
      previousType = couponType.value;
      updateCouponFields(typeChanged);
    });
    updateCouponFields(false);
  }

  const searchForm = $('#search-form'), searchInput = $('#search-input'), suggestions = $('#search-suggestions');
  if (searchForm && searchInput && suggestions) {
    let timer, controller, activeIndex = -1;
    const categorySelect = $('select[name="cat"]', searchForm);
    const categoryPicker = $('.category-picker', searchForm);
    if (categorySelect && categoryPicker) {
      const categoryToggle = $('.category-toggle', categoryPicker);
      const categoryMenu = $('.category-menu', categoryPicker);
      const categoryLabel = $('.category-toggle__label', categoryPicker);
      const categoryOptions = $$('.category-option', categoryPicker);
      const closeCategoryMenu = (restoreFocus = false) => {
        categoryMenu.hidden = true;
        categoryToggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus) categoryToggle.focus();
      };
      const openCategoryMenu = (focusSelected = false) => {
        categoryMenu.hidden = false;
        categoryToggle.setAttribute('aria-expanded', 'true');
        if (focusSelected) {
          const selected = categoryOptions.find(option => option.getAttribute('aria-selected') === 'true');
          (selected || categoryOptions[0])?.focus();
        }
      };
      categoryToggle.addEventListener('click', () => {
        if (categoryMenu.hidden) openCategoryMenu();
        else closeCategoryMenu();
      });
      categoryToggle.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
          event.preventDefault();
          openCategoryMenu(true);
        }
      });
      categoryOptions.forEach(option => {
        option.addEventListener('click', () => {
          categorySelect.value = option.dataset.category;
          categoryLabel.textContent = option.textContent.trim();
          categoryOptions.forEach(item => item.setAttribute('aria-selected', String(item === option)));
          closeCategoryMenu(true);
          categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
        });
        option.addEventListener('keydown', event => {
          const index = categoryOptions.indexOf(option);
          if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const offset = event.key === 'ArrowDown' ? 1 : -1;
            categoryOptions[(index + offset + categoryOptions.length) % categoryOptions.length].focus();
          } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            categoryOptions[event.key === 'Home' ? 0 : categoryOptions.length - 1].focus();
          } else if (event.key === 'Escape') {
            event.preventDefault();
            closeCategoryMenu(true);
          }
        });
      });
      document.addEventListener('click', event => {
        if (!categoryPicker.contains(event.target)) closeCategoryMenu();
      });
    }
    const closeSuggestions = () => {
      suggestions.hidden = true;
      searchInput.setAttribute('aria-expanded', 'false');
      searchInput.removeAttribute('aria-activedescendant');
      activeIndex = -1;
    };
    const updateActive = index => {
      const options = $$('.suggestion', suggestions);
      activeIndex = options.length ? (index + options.length) % options.length : -1;
      options.forEach((option, i) => {
        option.setAttribute('aria-selected', String(i === activeIndex));
        if (i === activeIndex) searchInput.setAttribute('aria-activedescendant', option.id);
      });
      if (activeIndex >= 0) options[activeIndex].scrollIntoView({ block: 'nearest' });
      else searchInput.removeAttribute('aria-activedescendant');
    };
    const renderSuggestions = (items, fallback) => {
      suggestions.replaceChildren();
      activeIndex = -1;
      if (!items.length) {
        const empty = document.createElement('div');
        empty.className = 'suggestion-empty';
        empty.textContent = 'Không tìm thấy sản phẩm phù hợp.';
        suggestions.append(empty);
      } else {
        if (fallback) {
          const note = document.createElement('div');
          note.className = 'suggestion-note';
          note.setAttribute('role', 'status');
          note.textContent = 'Không có trong danh mục đã chọn — gợi ý toàn cửa hàng:';
          suggestions.append(note);
        }
        items.forEach(item => {
          const link = document.createElement('a');
          link.className = 'suggestion';
          link.id = `suggestion-${item.id}`;
          link.href = `san-pham/${encodeURIComponent(item.id)}`;
          link.setAttribute('role', 'option');
          link.setAttribute('aria-selected', 'false');

          const details = document.createElement('span');
          const name = document.createElement('span');
          name.className = 'suggestion-name';
          name.textContent = item.name;
          const category = document.createElement('span');
          category.className = 'suggestion-category';
          category.textContent = item.category;
          details.append(name, category);

          const price = document.createElement('span');
          price.className = 'suggestion-price';
          price.textContent = `${Number(item.price).toLocaleString('vi-VN')} ₫`;
          link.append(details, price);
          suggestions.append(link);
        });
      }
      suggestions.hidden = false;
      searchInput.setAttribute('aria-expanded', 'true');
    };
    const loadSuggestions = () => {
      clearTimeout(timer);
      if (controller) controller.abort();
      closeSuggestions();
      const query = searchInput.value.trim();
      if ([...query].length < 2) {
        return;
      }
      timer = setTimeout(async () => {
        controller = new AbortController();
        const params = new URLSearchParams({ q: query, cat: categorySelect.value });
        try {
          const response = await fetch(`api/search-suggestions?${params}`, { signal: controller.signal });
          if (!response.ok) throw new Error(`Search suggestions failed: ${response.status}`);
          const data = await response.json();
          renderSuggestions(Array.isArray(data.items) ? data.items : [], data.fallback === true);
        } catch (error) {
          if (error.name !== 'AbortError') closeSuggestions();
        }
      }, 180);
    };

    searchInput.addEventListener('input', loadSuggestions);
    categorySelect.addEventListener('change', () => searchForm.requestSubmit());
    searchInput.addEventListener('focus', () => {
      if (suggestions.childElementCount && [...searchInput.value.trim()].length >= 2) {
        suggestions.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
      }
    });
    searchInput.addEventListener('keydown', event => {
      if (suggestions.hidden) return;
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        updateActive(activeIndex + 1);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        updateActive(activeIndex < 0 ? $$('.suggestion', suggestions).length - 1 : activeIndex - 1);
      } else if (event.key === 'Enter' && activeIndex >= 0) {
        event.preventDefault();
        $$('.suggestion', suggestions)[activeIndex].click();
      } else if (event.key === 'Escape') {
        closeSuggestions();
      }
    });
    document.addEventListener('click', event => {
      if (!searchForm.contains(event.target)) closeSuggestions();
    });
  }

  const toast = msg => {
    const t = document.createElement('div');
    t.className = 'toast'; t.textContent = msg; $('#toasts').append(t);
    setTimeout(() => t.classList.add('out'), 2200); setTimeout(() => t.remove(), 2600);
  };

  const subnav = $('.subnav');
  if (subnav) {
    let drag = null, suppressClickUntil = 0;
    subnav.addEventListener('pointerdown', event => {
      if (event.pointerType === 'touch' || event.button !== 0) return;
      drag = { pointerId: event.pointerId, startX: event.clientX, scrollLeft: subnav.scrollLeft, moved: false };
      subnav.classList.add('is-dragging');
    });
    window.addEventListener('pointermove', event => {
      if (!drag || event.pointerId !== drag.pointerId) return;
      const distance = event.clientX - drag.startX;
      if (Math.abs(distance) > 4) drag.moved = true;
      if (drag.moved) {
        subnav.scrollLeft = drag.scrollLeft - distance;
        event.preventDefault();
      }
    });
    const endDrag = event => {
      if (!drag || event.pointerId !== drag.pointerId) return;
      if (drag.moved) suppressClickUntil = performance.now() + 250;
      drag = null;
      subnav.classList.remove('is-dragging');
    };
    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);
    subnav.addEventListener('click', event => {
      if (event.detail === 0 || performance.now() > suppressClickUntil) return;
      event.preventDefault();
      event.stopPropagation();
      suppressClickUntil = 0;
    }, true);
    subnav.addEventListener('dragstart', event => event.preventDefault());
  }

  const fly = f => {
    const src = f.closest('.card,.detail')?.querySelector('.pic'), dst = $('.cart');
    if (!src || !dst || calm) return;
    const a = src.getBoundingClientRect(), b = dst.getBoundingClientRect(), n = document.createElement('div');
    n.className = 'fly'; const im = src.querySelector('img');
    if (im) { const c = im.cloneNode(); c.style.cssText = 'width:72px;height:72px;object-fit:cover;border-radius:8px'; n.append(c); } else n.textContent = src.textContent.trim();
    n.style.cssText = `left:${a.left + a.width / 2}px;top:${a.top + a.height / 2}px`;
    document.body.append(n);
    const dx = b.left + b.width / 2 - a.left - a.width / 2, dy = b.top + b.height / 2 - a.top - a.height / 2;
    n.animate([
      { transform: 'translate(-50%,-50%) scale(1)', opacity: 1 },
      { transform: `translate(${dx}px,${dy}px) translate(-50%,-50%) scale(.2)`, opacity: .3 }
    ], { duration: 700, easing: 'cubic-bezier(.5,-.3,.8,.5)' }).onfinish = () => n.remove();
  };

  // Thêm vào giỏ không tải lại trang
  document.addEventListener('submit', async e => {
    const f = e.target; if (!f.matches('[data-ajax]')) return;
    e.preventDefault();
    const btn = f.querySelector('button'); btn.disabled = true;
    try {
      const r = await fetch('gio-hang', { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } });
      const data = await r.json();
      if (!r.ok) { toast(data.error || 'Không thể cập nhật giỏ hàng.'); return; }
      const c = $('.cart__count'); c.textContent = data.count;
      c.classList.remove('bump'); void c.offsetWidth; c.classList.add('bump');
      toast('Đã thêm vào giỏ hàng ✓'); fly(f);
    } catch (_) { f.submit(); }
    finally { btn.disabled = false; }
  });

  const cartSelection = $('[data-cart-selection]');
  if (cartSelection) {
    const selectAll = $('[data-cart-select-all]', cartSelection);
    const checkboxes = $$('[data-cart-select]', cartSelection);
    const selectedCount = $('[data-selected-count]', cartSelection);
    const selectedTotal = $('[data-selected-total]', cartSelection);
    const deleteSelected = $('[data-cart-delete-selected]', cartSelection);
    const checkoutLink = $('[data-cart-checkout]', cartSelection);
    let selectionQueue = Promise.resolve();

    const updateSelectionSummary = () => {
      const selected = checkboxes.filter(input => input.checked);
      const total = selected.reduce((sum, input) => {
        return sum + Number(input.closest('[data-cart-item]').dataset.lineTotal);
      }, 0);
      selectedCount.textContent = String(selected.length);
      selectedTotal.textContent = `${new Intl.NumberFormat('vi-VN').format(total)} ₫`;
      selectAll.checked = checkboxes.length > 0 && selected.length === checkboxes.length;
      selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length;
      deleteSelected.disabled = selected.length === 0;
      checkoutLink.classList.toggle('is-disabled', selected.length === 0);
      checkoutLink.setAttribute('aria-disabled', String(selected.length === 0));
      if (selected.length === 0) checkoutLink.setAttribute('tabindex', '-1');
      else checkoutLink.removeAttribute('tabindex');
    };

    const saveSelection = (fields, restore) => {
      selectionQueue = selectionQueue.then(async () => {
        const body = new URLSearchParams(fields);
        const response = await fetch('gio-hang', {
          method: 'POST',
          body,
          headers: { 'X-Requested-With': 'fetch' }
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Không thể cập nhật lựa chọn.');
      }).catch(error => {
        restore();
        updateSelectionSummary();
        toast(error.message || 'Không thể cập nhật lựa chọn sản phẩm.');
      });
    };

    checkboxes.forEach(input => input.addEventListener('change', () => {
      const previous = !input.checked;
      updateSelectionSummary();
      saveSelection({
        a: 'select',
        id: input.dataset.productId,
        selected: input.checked ? '1' : '0'
      }, () => { input.checked = previous; });
    }));

    selectAll.addEventListener('change', () => {
      const previous = checkboxes.map(input => input.checked);
      const selected = selectAll.checked;
      checkboxes.forEach(input => { input.checked = selected; });
      updateSelectionSummary();
      saveSelection({
        a: 'select_all',
        selected: selected ? '1' : '0'
      }, () => checkboxes.forEach((input, index) => { input.checked = previous[index]; }));
    });

    const shopAll = $('[data-cart-shop-all]', cartSelection);
    if (shopAll) {
      shopAll.addEventListener('change', () => {
        checkboxes.forEach(input => { input.checked = shopAll.checked; });
        updateSelectionSummary();
      });
    }

    $$('[data-cart-qty-minus],[data-cart-qty-plus]', cartSelection).forEach(button => {
      button.addEventListener('click', () => {
        const form = button.closest('form');
        const input = $('input[name="qty"]', form);
        const delta = button.hasAttribute('data-cart-qty-plus') ? 1 : -1;
        input.value = String(Math.max(0, Math.min(99, (Number(input.value) || 0) + delta)));
        form.submit();
      });
    });

    const voucherButton = $('[data-cart-voucher]', cartSelection);
    voucherButton?.addEventListener('click', () => {
      const voucherInput = $('#cart-voucher', cartSelection);
      const message = $('[data-cart-voucher-message]', cartSelection);
      message.textContent = voucherInput.value.trim() ? 'Mã voucher sẽ được kiểm tra khi thanh toán.' : 'Vui lòng nhập mã voucher.';
      message.className = voucherInput.value.trim() ? 'coupon-message coupon-message--success' : 'coupon-message coupon-message--error';
    });

    updateSelectionSummary();
  }

  // Hiện dần sản phẩm khi cuộn tới
  const io = new IntersectionObserver(es => es.forEach(x => {
    if (!x.isIntersecting) return;
    x.target.classList.add('in'); io.unobserve(x.target);
    setTimeout(() => x.target.classList.remove('rv', 'in'), 900);
  }), { threshold: .1 });
  $$('.rv').forEach(el => io.observe(el));

  // Thanh đầu trang + nút lên đầu trang (chỉ cập nhật mỗi khung hình)
  const top = $('.top'), up = $('#up'); let tick = false;
  addEventListener('scroll', () => {
    if (tick) return; tick = true;
    requestAnimationFrame(() => {
      top.classList.toggle('scrolled', scrollY > 20); up.classList.toggle('show', scrollY > 600); tick = false;
    });
  }, { passive: true });
  up.onclick = () => scrollTo({ top: 0 });

  const homeCarousel = $('[data-home-carousel]');
  if (homeCarousel) {
    const slides = $$('[data-home-slide]', homeCarousel);
    const dots = $$('[data-home-dot]', homeCarousel);
    let activeSlide = 0, autoplay, hovered = false, focused = false;
    const stopAutoplay = () => {
      clearInterval(autoplay);
      autoplay = null;
    };
    const showSlide = index => {
      activeSlide = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => { slide.hidden = i !== activeSlide; });
      dots.forEach((dot, i) => {
        if (i === activeSlide) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
    };
    const startAutoplay = () => {
      stopAutoplay();
      if (calm || document.hidden || hovered || focused || slides.length < 2) return;
      autoplay = setInterval(() => showSlide(activeSlide + 1), 5000);
    };

    $('[data-home-prev]', homeCarousel)?.addEventListener('click', () => showSlide(activeSlide - 1));
    $('[data-home-next]', homeCarousel)?.addEventListener('click', () => showSlide(activeSlide + 1));
    dots.forEach((dot, index) => dot.addEventListener('click', () => showSlide(index)));
    homeCarousel.addEventListener('mouseenter', () => { hovered = true; stopAutoplay(); });
    homeCarousel.addEventListener('mouseleave', () => { hovered = false; startAutoplay(); });
    homeCarousel.addEventListener('focusin', () => { focused = true; stopAutoplay(); });
    homeCarousel.addEventListener('focusout', event => {
      if (!homeCarousel.contains(event.relatedTarget)) {
        focused = false;
        startAutoplay();
      }
    });
    document.addEventListener('visibilitychange', startAutoplay);
    startAutoplay();
  }

  // Sale timers use server timestamps and a monotonic client clock.
  const cds = $$('.cd[data-sale-end][data-server-now]');
  if (cds.length) {
    const clocks = cds.map(element => {
      const end = Number(element.dataset.saleEnd);
      const serverNow = Number(element.dataset.serverNow);
      if (!Number.isFinite(end) || !Number.isFinite(serverNow)) {
        throw new Error('Invalid sale countdown timestamp.');
      }
      return { element, end, serverNow };
    });
    const startedAt = performance.now();
    let reloadTimer;
    const run = () => {
      const elapsed = performance.now() - startedAt;
      let expired = false;
      clocks.forEach(({ element, end, serverNow }) => {
        const remaining = Math.ceil((end - serverNow - elapsed) / 1000);
        if (remaining <= 0) {
          element.textContent = 'Đã kết thúc';
          expired = true;
          return;
        }

        const days = Math.floor(remaining / 86400);
        const hours = Math.floor(remaining / 3600) % 24;
        const minutes = Math.floor(remaining / 60) % 60;
        const seconds = remaining % 60;
        const time = [hours, minutes, seconds].map(value => String(value).padStart(2, '0')).join(':');
        element.textContent = `Còn ${days ? `${days} ngày ` : ''}${time} · đến ${element.dataset.expiryLabel}`;
      });
      if (expired && !reloadTimer) reloadTimer = setTimeout(() => location.reload(), 1500);
    };
    run(); setInterval(run, 1000);
  }

  // Nút cuộn ngang cho từng hàng sản phẩm
  $$('.nx').forEach(b => b.onclick = () => {
    const r = b.parentElement.firstElementChild, end = r.scrollLeft + r.clientWidth >= r.scrollWidth - 4;
    r.scrollTo({ left: end ? 0 : r.scrollLeft + r.clientWidth * .8, behavior: calm ? 'auto' : 'smooth' });
  });

  const paymentNote = $('#payment-note');
  if (paymentNote) {
    const notes = {
      COD: ['COD', 'Bạn thanh toán trực tiếp khi nhận hàng.'],
      BANK: ['Chuyển khoản ngân hàng', 'Vui lòng ghi mã đơn hàng trong nội dung chuyển khoản.'],
      EWALLET: ['Ví điện tử', 'Cửa hàng sẽ gửi mã thanh toán hoặc hướng dẫn ví khi xác nhận đơn.']
    };
    const updatePaymentNote = input => {
      const note = notes[input.value];
      if (!note) return;
      paymentNote.replaceChildren();
      const strong = document.createElement('strong');
      strong.textContent = note[0];
      const small = document.createElement('small');
      small.textContent = note[1];
      paymentNote.append(strong, small);
    };
    $$('input[name="payment_method"]').forEach(input => {
      input.addEventListener('change', () => { if (input.checked) updatePaymentNote(input); });
    });
    const checkedPayment = $('input[name="payment_method"]:checked');
    if (checkedPayment) updatePaymentNote(checkedPayment);
  }

  const checkoutTotals = $('[data-checkout-totals]');
  if (checkoutTotals) {
    const subtotal = Number(checkoutTotals.dataset.subtotal);
    const discount = Number(checkoutTotals.dataset.discount);
    const shippingFee = $('[data-shipping-fee]', checkoutTotals);
    const shippingLabel = $('[data-shipping-label]', checkoutTotals);
    const orderTotal = $('[data-order-total]', checkoutTotals);
    const formatMoney = amount => `${new Intl.NumberFormat('vi-VN').format(amount)} ₫`;
    const updateCheckoutTotals = () => {
      const selectedShipping = $('input[data-shipping-method]:checked');
      if (!selectedShipping) return;
      const baseFee = Number(selectedShipping.dataset.fee);
      const freeThreshold = Number(selectedShipping.dataset.freeThreshold);
      const fee = freeThreshold > 0 && subtotal >= freeThreshold ? 0 : baseFee;
      shippingFee.textContent = formatMoney(fee);
      shippingLabel.textContent = selectedShipping.dataset.label;
      orderTotal.textContent = formatMoney(subtotal + fee - discount);
      $$('input[data-shipping-method]').forEach(input => {
        const price = $('[data-shipping-choice-price]', input.closest('.shipping-option'));
        const optionFee = Number(input.dataset.freeThreshold) > 0 && subtotal >= Number(input.dataset.freeThreshold)
          ? 0
          : Number(input.dataset.fee);
        price.textContent = optionFee === 0 ? 'Miễn phí' : formatMoney(optionFee);
      });
    };
    $$('input[data-shipping-method]').forEach(input => input.addEventListener('change', updateCheckoutTotals));
    updateCheckoutTotals();
  }

  const invoiceToggle = $('[data-invoice-toggle]'), invoiceFields = $('[data-invoice-fields]');
  if (invoiceToggle && invoiceFields) {
    const invoiceInputs = $$('input, textarea', invoiceFields);
    const updateInvoiceFields = () => {
      invoiceFields.hidden = !invoiceToggle.checked;
      invoiceInputs.forEach(input => { input.required = invoiceToggle.checked; });
    };
    invoiceToggle.addEventListener('change', updateInvoiceFields);
    updateInvoiceFields();
  }

  const addressDialog = $('#address-dialog');
  if (addressDialog) {
    const addressTitle = $('#address-dialog-title');
    const addressId = $('input[name="address_id"]', addressDialog);
    const recipientName = $('#new-recipient-name');
    const recipientPhone = $('#new-phone');
    const addressLine = $('#new-address-line');
    const province = $('#new-province');
    const ward = $('#new-ward');
    const addressLabel = $('#new-address-label');
    const makeDefault = $('input[name="new_default"]', addressDialog);
    const addressUnits = JSON.parse($('#vietnam-admin-units').textContent);
    const requiredAddressInputs = [recipientName, recipientPhone, addressLine, province, ward];
    const addressFields = [...requiredAddressInputs, addressLabel];
    const touchedAddressFields = new WeakSet();
    const normalizeAddressText = value => String(value).normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/đ/g, 'd')
      .replace(/[^a-z0-9]+/g, ' ').trim();
    const expandAddressAbbreviations = value => ` ${normalizeAddressText(value)} `
      .replace(/\btp\s+/g, 'thanh pho ')
      .replace(/\bhcm\b|\bsg\b/g, 'ho chi minh')
      .replace(/\bhn\b/g, 'ha noi')
      .replace(/\bq\s+/g, 'quan ')
      .replace(/\bp\s+/g, 'phuong ')
      .replace(/\s+/g, ' ').trim();
    const cleanAddressLine = value => String(value).trim().replace(/\s+/g, ' ')
      .replace(/,{2,}/g, ',').replace(/\s*,\s*/g, ', ').replace(/(?:,\s*){2,}/g, ', ')
      .replace(/^(?:,\s*)+|(?:,\s*)+$/g, '').trim();
    const provinceNames = Array.from(province.options, option => option.value).filter(Boolean);
    const provinceKey = value => normalizeAddressText(value).replace(/^(?:thanh pho|tinh)\s+/, '');
    const addressDetailWordCount = value => {
      let normalized = expandAddressAbbreviations(value);
      provinceNames.forEach(name => {
        normalized = ` ${normalized} `.split(` ${provinceKey(name)} `).join(' ').trim();
      });
      const locationWords = new Set(['tp', 'tinh', 'thanh', 'pho', 'quan', 'huyen', 'phuong', 'xa', 'duong', 'hem', 'ngo', 'ap', 'thon', 'to', 'khu', 'so', 'sai', 'gon']);
      return normalized.split(/\s+/).filter(word => word && !/^\d+$/.test(word) && !locationWords.has(word)).length;
    };
    const conflictingAddressProvince = value => {
      const normalized = ` ${expandAddressAbbreviations(value)} `;
      return provinceNames.find(name => {
        if (name === province.value) return false;
        const key = ` ${provinceKey(name)} `;
        return normalized.includes(key)
          || (name === 'Thành phố Hồ Chí Minh' && normalized.includes(' sai gon '));
      }) || '';
    };
    const phoneErrorFor = () => {
      if (!recipientPhone.value.trim()) return 'Vui lòng nhập số điện thoại người nhận.';
      let value = recipientPhone.value.trim().replace(/[\s().-]+/g, '');
      if (/^\+84\d{9}$/.test(value)) value = `0${value.slice(3)}`;
      else if (/^84\d{9}$/.test(value)) value = `0${value.slice(2)}`;
      if (!/^\d+$/.test(value)) return 'Số điện thoại chỉ được chứa chữ số hoặc dấu phân cách thông dụng.';
      if (!/^0[35789]\d{8}$/.test(value)) {
        return 'Số điện thoại di động Việt Nam cần có 10 số và đầu số 03, 05, 07, 08 hoặc 09.';
      }
      if (/(\d)\1{5,}/.test(value)) {
        return 'Số điện thoại không được có cùng một chữ số lặp từ 6 lần liên tiếp.';
      }
      const lastEight = value.slice(-8);
      for (let start = 0; start <= 2; start += 1) {
        let ascending = true;
        let descending = true;
        for (let offset = 1; offset < 6; offset += 1) {
          const previous = Number(lastEight[start + offset - 1]);
          const current = Number(lastEight[start + offset]);
          if (current !== previous + 1) ascending = false;
          if (current !== previous - 1) descending = false;
        }
        if (ascending || descending) {
          return 'Số điện thoại không được chứa 6 chữ số tăng hoặc giảm liên tiếp.';
        }
      }
      return '';
    };
    const updateWards = selectedWard => {
      const wards = addressUnits[province.value] || [];
      ward.replaceChildren();
      const placeholder = document.createElement('option');
      placeholder.value = '';
      placeholder.disabled = true;
      placeholder.textContent = 'Chọn phường / xã';
      ward.append(placeholder);
      wards.forEach(name => {
        const option = document.createElement('option');
        option.value = name;
        option.textContent = name;
        ward.append(option);
      });
      ward.disabled = !province.value || wards.length === 0;
      ward.value = wards.includes(selectedWard) ? selectedWard : '';
    };
    const addressErrorFor = new Map([
      [recipientName, () => {
        const value = recipientName.value.trim().replace(/\s+/g, ' ');
        if (!value) return 'Vui lòng nhập họ và tên người nhận.';
        const validName = /^[\p{L}]+(?:[ '\u2019-][\p{L}]+)*$/u.test(value);
        if ([...value].length < 3 || [...value].length > 80 || !value.includes(' ') || !validName) {
          return 'Họ tên cần có ít nhất 2 từ và chỉ gồm chữ cái.';
        }
        return '';
      }],
      [recipientPhone, phoneErrorFor],
      [addressLine, () => {
        const value = cleanAddressLine(addressLine.value);
        if (!value) return 'Vui lòng nhập địa chỉ chi tiết.';
        if ([...value].length < 5) return 'Địa chỉ cần có ít nhất 5 ký tự.';
        if ([...value].length > 250) return 'Địa chỉ chi tiết không được dài quá 250 ký tự.';
        if (/(\p{L})\1{5,}/iu.test(value)) return 'Địa chỉ không được lặp cùng một chữ cái từ 6 lần liên tiếp.';
        if (!/\p{L}/u.test(value) || !/\p{N}/u.test(value)) {
          return 'Địa chỉ cần có cả chữ và số, ví dụ số nhà và tên đường.';
        }
        const detailWords = (value.match(/[\p{L}\p{N}]+/gu) || []).length;
        const conflictingProvince = conflictingAddressProvince(value);
        if (conflictingProvince) return 'Địa chỉ chi tiết có tỉnh / thành phố không khớp lựa chọn ở trên.';
        if (detailWords < 2 || addressDetailWordCount(value) < 2) {
          return 'Nhập số nhà, tên đường và khu vực để giao hàng chính xác hơn.';
        }
        const fullAddress = `${value}, ${ward.value}, ${province.value}`;
        const wordCount = (fullAddress.match(/[\p{L}\p{N}]+/gu) || []).length;
        if ([...fullAddress].length < 15 || [...fullAddress].length > 300 || wordCount < 3) {
          return 'Vui lòng nhập địa chỉ rõ ràng hơn.';
        }
        return '';
      }],
      [province, () => province.value ? '' : 'Vui lòng chọn tỉnh / thành phố.'],
      [ward, () => {
        if (!province.value) return 'Vui lòng chọn tỉnh / thành phố trước.';
        if (!ward.value) return 'Vui lòng chọn phường / xã.';
        return (addressUnits[province.value] || []).includes(ward.value)
          ? ''
          : 'Vui lòng chọn phường / xã thuộc tỉnh / thành phố đã chọn.';
      }],
      [addressLabel, () => ['Nhà riêng', 'Công ty', 'Khác'].includes(addressLabel.value) ? '' : 'Vui lòng chọn loại địa chỉ hợp lệ.']
    ]);
    updateWards(ward.value);
    const showAddressFieldError = input => {
      const message = addressErrorFor.get(input)();
      const error = input.closest('.checkout-field').querySelector('[data-address-error]');
      input.setAttribute('aria-invalid', message ? 'true' : 'false');
      error.textContent = message;
      error.hidden = !message;
      return message === '';
    };
    const clearAddressErrors = () => {
      addressFields.forEach(input => {
        input.removeAttribute('aria-invalid');
        const error = input.closest('.checkout-field').querySelector('[data-address-error]');
        error.textContent = '';
        error.hidden = true;
        touchedAddressFields.delete(input);
      });
    };
    addressFields.forEach(input => {
      if (input.getAttribute('aria-invalid') === 'true') touchedAddressFields.add(input);
      input.addEventListener('blur', () => {
        touchedAddressFields.add(input);
        if (input === addressLine) addressLine.value = cleanAddressLine(addressLine.value);
        showAddressFieldError(input);
      });
      input.addEventListener('input', () => {
        if (touchedAddressFields.has(input)) showAddressFieldError(input);
      });
      input.addEventListener('change', () => {
        if (input === province) {
          updateWards('');
          if (touchedAddressFields.has(ward)) showAddressFieldError(ward);
        }
        if (touchedAddressFields.has(input)) showAddressFieldError(input);
        if (input === province && touchedAddressFields.has(addressLine)) showAddressFieldError(addressLine);
      });
    });
    const openAddressDialog = () => {
      requiredAddressInputs.forEach(input => { input.required = true; });
      if (!addressDialog.open) addressDialog.showModal();
    };
    const closeAddressDialog = () => {
      if (addressDialog.open) addressDialog.close();
      requiredAddressInputs.forEach(input => { input.required = false; });
    };
    const addAddressButton = $('[data-add-address]');
    if (addAddressButton) {
      addAddressButton.addEventListener('click', () => {
        clearAddressErrors();
        addressId.value = '0';
        addressTitle.textContent = 'Thêm địa chỉ nhận hàng mới';
        recipientName.value = '';
        recipientPhone.value = '';
        addressLine.value = '';
        province.value = '';
        updateWards('');
        addressLabel.value = 'Nhà riêng';
        makeDefault.checked = Number(addressDialog.dataset.addressCount) === 0;
        openAddressDialog();
      });
    }
    $$('[data-edit-address]').forEach(button => button.addEventListener('click', () => {
      clearAddressErrors();
      addressId.value = button.dataset.addressId;
      addressTitle.textContent = 'Chỉnh sửa địa chỉ';
      recipientName.value = button.dataset.recipientName;
      recipientPhone.value = button.dataset.phone;
      addressLine.value = button.dataset.addressLine;
      province.value = button.dataset.province;
      updateWards(button.dataset.ward || '');
      addressLabel.value = button.dataset.label;
      makeDefault.checked = button.dataset.default === '1';
      openAddressDialog();
    }));
    const saveAddressButton = $('[data-address-save]');
    saveAddressButton.addEventListener('click', event => {
      addressLine.value = cleanAddressLine(addressLine.value);
      let firstInvalidField = null;
      addressFields.forEach(input => {
        touchedAddressFields.add(input);
        if (!showAddressFieldError(input) && !firstInvalidField) firstInvalidField = input;
      });
      if (firstInvalidField) {
        event.preventDefault();
        firstInvalidField.focus();
      }
    });
    $$('[data-close-address-dialog]').forEach(button => button.addEventListener('click', closeAddressDialog));
    addressDialog.addEventListener('close', () => {
      requiredAddressInputs.forEach(input => { input.required = false; });
    });
    addressDialog.addEventListener('click', event => {
      if (event.target === addressDialog) closeAddressDialog();
    });
    $$('input[name="shipping_address_id"]').forEach(input => input.addEventListener('change', () => {
      $$('.address-card').forEach(card => card.classList.remove('is-selected'));
      input.closest('.address-card').classList.add('is-selected');
    }));
    if (addressDialog.dataset.autopen === '1') openAddressDialog();
  }

  // Widget hỗ trợ khách hàng
  const chat = $('#support-chat'), chatToggle = $('#support-chat-toggle'), chatPanel = $('#support-chat-panel');
  const chatClose = $('#support-chat-close'), chatForm = $('#support-chat-form'), chatInput = $('#support-chat-input');
  const chatMessages = $('#support-chat-messages');
  if (chat && chatToggle && chatPanel && chatClose && chatForm && chatInput && chatMessages) {
    const setChatOpen = open => {
      chatPanel.hidden = !open;
      chatToggle.setAttribute('aria-expanded', String(open));
      chat.classList.toggle('is-open', open);
      if (open) setTimeout(() => chatInput.focus(), 80);
    };
    chatToggle.onclick = () => setChatOpen(chatPanel.hidden);
    chatClose.onclick = () => setChatOpen(false);

    const appendMessage = (text, type, links = []) => {
      const message = document.createElement('div');
      message.className = `support-message support-message--${type}`;
      message.textContent = text;
      chatMessages.append(message);
      links.forEach(link => {
        const a = document.createElement('a');
        a.className = 'support-chat__link';
        a.href = link.url;
        a.textContent = link.label;
        chatMessages.append(a);
      });
      chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    const sendChat = async message => {
      const text = message.trim();
      if (!text) return;
      appendMessage(text, 'user');
      chatInput.value = '';
      chatInput.disabled = true;
      chatForm.querySelector('button').disabled = true;
      const typing = document.createElement('div');
      typing.className = 'support-message support-message--bot support-message--typing';
      typing.textContent = 'Đang trả lời...';
      chatMessages.append(typing);
      chatMessages.scrollTop = chatMessages.scrollHeight;
      try {
        const response = await fetch('api/chat-support', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'fetch' },
          body: JSON.stringify({ message: text })
        });
        const data = await response.json();
        typing.remove();
        appendMessage(data.reply || 'Xin lỗi, tôi chưa thể trả lời lúc này.', data.ok ? 'bot' : 'bot', data.links || []);
        if (Array.isArray(data.suggestions) && data.suggestions.length) {
          const quick = $('.support-chat__quick', chat);
          quick.replaceChildren();
          data.suggestions.forEach(text => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = text;
            button.onclick = () => sendChat(text);
            quick.append(button);
          });
        }
      } catch (_) {
        typing.remove();
        appendMessage('Không thể kết nối máy chủ chat. Vui lòng thử lại.', 'bot');
      } finally {
        chatInput.disabled = false;
        chatForm.querySelector('button').disabled = false;
        chatInput.focus();
      }
    };

    chatForm.addEventListener('submit', event => {
      event.preventDefault();
      sendChat(chatInput.value);
    });
    $$('.support-chat__quick button', chat).forEach(button => {
      button.onclick = () => sendChat(button.dataset.chat || '');
    });
  }

  const authForm = $('#auth-form');
  if (authForm) {
    const mode = authForm.dataset.authMode || 'login';
    const nameEl = authForm.elements['name'];
    const emailEl = authForm.elements['email'];
    const passEl = authForm.elements['password'];
    const confirmEl = authForm.elements['confirm_password'];
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const setFieldError = (key, input, message) => {
      const errEl = $(`[data-auth-error="${key}"]`, authForm);
      if (input) input.setAttribute('aria-invalid', message ? 'true' : 'false');
      if (errEl) {
        errEl.textContent = message;
        errEl.hidden = !message;
      }
      return message === '';
    };
    const validateAuthField = key => {
      if (key === 'name' && nameEl) {
        const v = nameEl.value.trim().replace(/\s+/g, ' ');
        return setFieldError('name', nameEl, v.length >= 2 && v.length <= 120 ? '' : 'Họ và tên phải có từ 2 đến 120 ký tự.');
      }
      if (key === 'email' && emailEl) {
        const v = emailEl.value.trim();
        return setFieldError('email', emailEl, emailRegex.test(v) ? '' : 'Vui lòng nhập địa chỉ email hợp lệ.');
      }
      if (key === 'password' && passEl) {
        const minLen = mode === 'register' ? 6 : 1;
        const msg = passEl.value.length >= minLen ? '' : (mode === 'register' ? 'Mật khẩu phải có ít nhất 6 ký tự.' : 'Vui lòng nhập mật khẩu.');
        return setFieldError('password', passEl, msg);
      }
      if (key === 'confirm_password' && confirmEl && passEl) {
        const msg = confirmEl.value !== '' && confirmEl.value === passEl.value ? '' : 'Mật khẩu xác nhận không khớp.';
        return setFieldError('confirm_password', confirmEl, msg);
      }
      return true;
    };
    [['name', nameEl], ['email', emailEl], ['password', passEl], ['confirm_password', confirmEl]].forEach(([key, el]) => {
      if (!el) return;
      el.addEventListener('blur', () => validateAuthField(key));
      el.addEventListener('input', () => {
        if (el.getAttribute('aria-invalid') === 'true') validateAuthField(key);
        if (key === 'password' && confirmEl && confirmEl.value !== '') validateAuthField('confirm_password');
      });
    });
    authForm.addEventListener('submit', event => {
      const checks = [validateAuthField('email'), validateAuthField('password')];
      if (mode === 'register') {
        checks.unshift(validateAuthField('name'));
        checks.push(validateAuthField('confirm_password'));
      }
      if (checks.some(ok => !ok)) {
        event.preventDefault();
        const firstBad = $('[aria-invalid="true"]', authForm);
        if (firstBad) firstBad.focus();
      }
    });
  }

  // Tải trước trang khi rê chuột để chuyển trang gần như tức thì
  const seen = new Set();
  const pre = e => {
    const a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.origin !== location.origin || seen.has(a.href) || /logout/.test(a.href)) return;
    seen.add(a.href);
    const l = document.createElement('link'); l.rel = 'prefetch'; l.href = a.href; document.head.append(l);
  };
  addEventListener('mouseover', pre, { passive: true }); addEventListener('touchstart', pre, { passive: true });
})();
