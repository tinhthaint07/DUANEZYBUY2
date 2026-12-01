(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion:reduce)').matches;

  const searchForm = $('#search-form'), searchInput = $('#search-input'), suggestions = $('#search-suggestions');
  if (searchForm && searchInput && suggestions) {
    let timer, controller, activeIndex = -1;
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
          link.href = `product.php?id=${encodeURIComponent(item.id)}`;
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
        const params = new URLSearchParams({ q: query, cat: $('select[name="cat"]', searchForm).value });
        try {
          const response = await fetch(`search_suggestions.php?${params}`, { signal: controller.signal });
          if (!response.ok) throw new Error(`Search suggestions failed: ${response.status}`);
          const data = await response.json();
          renderSuggestions(Array.isArray(data.items) ? data.items : [], data.fallback === true);
        } catch (error) {
          if (error.name !== 'AbortError') closeSuggestions();
        }
      }, 180);
    };

    searchInput.addEventListener('input', loadSuggestions);
    $('select[name="cat"]', searchForm).addEventListener('change', () => searchForm.requestSubmit());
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
      const r = await fetch('cart.php', { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } });
      const c = $('.cart span'); c.textContent = (await r.json()).count;
      c.classList.remove('bump'); void c.offsetWidth; c.classList.add('bump');
      toast('Đã thêm vào giỏ hàng ✓'); fly(f);
    } catch (_) { f.submit(); }
    btn.disabled = false;
  });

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

  // Đếm ngược Flash Sale đến hết ngày
  const cds = $$('.cd');
  if (cds.length) {
    const run = () => {
      const n = new Date(), e = new Date(n); e.setHours(23, 59, 59, 999);
      const s = Math.max(0, (e - n) / 1000 | 0);
      const t = [s / 3600 | 0, s / 60 % 60 | 0, s % 60].map(v => String(v).padStart(2, '0')).join(':');
      cds.forEach(c => c.textContent = t);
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
    $$('input[name="payment_method"]').forEach(input => {
      input.addEventListener('change', () => {
        if (!input.checked) return;
        const [title, detail] = notes[input.value];
        paymentNote.replaceChildren();
        const strong = document.createElement('strong');
        strong.textContent = title;
        const small = document.createElement('small');
        small.textContent = detail;
        paymentNote.append(strong, small);
      });
    });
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
        const response = await fetch('chat_support.php', {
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
