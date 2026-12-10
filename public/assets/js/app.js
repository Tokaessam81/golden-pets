(function () {
  'use strict';

  /* Header shadow */
  var head = document.getElementById('siteHead');
  if (head) {
    var onScroll = function () {
      head.classList.toggle('is-stuck', window.scrollY > 8);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* Mobile nav */
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }


  /* Admin drawer (mobile) */
  var admToggle = document.getElementById('admToggle');
  var admSide = document.getElementById('admSide');
  var admBackdrop = document.getElementById('admBackdrop');
  if (admToggle && admSide) {
    var setDrawer = function (open) {
      admSide.classList.toggle('is-open', open);
      if (admBackdrop) admBackdrop.classList.toggle('is-on', open);
      admToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.classList.toggle('adm-drawer-open', open);
    };
    admToggle.addEventListener('click', function () {
      setDrawer(!admSide.classList.contains('is-open'));
    });
    if (admBackdrop) admBackdrop.addEventListener('click', function () { setDrawer(false); });
    admSide.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { setDrawer(false); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setDrawer(false);
    });
  }

  /* Reveal on scroll */
  var reveals = document.querySelectorAll('.reveal');
  if (reveals.length) {
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) {
            en.target.classList.add('is-in');
            io.unobserve(en.target);
          }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
      reveals.forEach(function (el) { io.observe(el); });
    } else {
      reveals.forEach(function (el) { el.classList.add('is-in'); });
    }
  }

  /* Toasts auto-hide */
  document.querySelectorAll('.toast').forEach(function (t) {
    setTimeout(function () {
      t.style.transition = 'opacity .4s, transform .4s';
      t.style.opacity = '0';
      t.style.transform = 'translateY(8px)';
      setTimeout(function () { t.remove(); }, 420);
    }, 4200);
  });

  /* Quantity steppers */
  document.querySelectorAll('.qty').forEach(function (box) {
    var input = box.querySelector('input');
    box.querySelectorAll('.qty-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var step = parseInt(btn.dataset.qty, 10) || 0;
        var max = parseInt(input.max, 10) || 20;
        var next = Math.min(max, Math.max(1, (parseInt(input.value, 10) || 1) + step));
        input.value = next;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });

  /* Variant price swap */
  var priceNow = document.querySelector('.price-box .now');
  document.querySelectorAll('input[name="variant_id"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (!priceNow || !radio.dataset.price) return;
      var p = parseFloat(radio.dataset.price);
      if (!isNaN(p)) {
        priceNow.textContent = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(p) + ' ج.م';
      }
    });
  });

  /* AJAX add to cart */
  var cartCount = document.querySelector('[data-cart-count]');
  function bumpCart(n) {
    if (!cartCount) return;
    cartCount.textContent = n;
    cartCount.classList.remove('pop');
    void cartCount.offsetWidth;
    cartCount.classList.add('pop');
  }
  function showToast(msg, type) {
    var box = document.querySelector('.toasts');
    if (!box) {
      box = document.createElement('div');
      box.className = 'toasts';
      document.body.appendChild(box);
    }
    var el = document.createElement('div');
    el.className = 'toast toast-' + (type || 'success');
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(function () {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 420);
    }, 3600);
  }

  document.querySelectorAll('form.js-add').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.fetch) return;
      ev.preventDefault();
      var btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'حصلت مشكلة' }; }); })
        .then(function (data) {
          if (data.ok) {
            bumpCart(data.count);
            showToast(data.message || 'اتضاف للسلة', 'success');
          } else {
            showToast(data.message || 'المنتج مش متاح', 'error');
          }
        })
        .catch(function () { showToast('مش قادرين نضيف للسلة، جرب تاني', 'error'); })
        .finally(function () { if (btn) btn.disabled = false; });
    });
  });

  /* Weight selling: mode toggle + live price */
  var weightForm = document.querySelector('form.js-add[data-ppk]');
  if (weightForm) {
    var ppk = parseFloat(weightForm.dataset.ppk) || 0;
    var minG = parseInt(weightForm.dataset.min, 10) || 0;
    var stepG = parseInt(weightForm.dataset.step, 10) || 50;
    var sealedBlock = weightForm.querySelector('.js-sealed-block');
    var looseBlock = weightForm.querySelector('.js-loose-block');
    var weightInput = weightForm.querySelector('input[name="weight_kg"]');
    var totalEl = weightForm.querySelector('.js-weight-total');
    var noteEl = weightForm.querySelector('.js-weight-note');
    var money = function (v) { return new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(v) + ' ج.م'; };
    var gramsOf = function (kg) { return Math.round((parseFloat(kg) || 0) * 1000); };

    var paint = function () {
      var mode = weightForm.querySelector('input[name="sell_mode"]:checked');
      var loose = mode && mode.value === 'loose';
      if (sealedBlock) sealedBlock.hidden = loose;
      if (looseBlock) looseBlock.hidden = !loose;
      weightForm.querySelectorAll('.mode-opt').forEach(function (o) {
        var r = o.querySelector('input');
        o.classList.toggle('is-on', !!(r && r.checked));
      });
    };
    var paintTotal = function () {
      if (!weightInput || !totalEl) return;
      var g = gramsOf(weightInput.value);
      var ok = g > 0 && g >= minG;
      totalEl.textContent = ok ? money(g / 1000 * ppk) : '—';
      if (noteEl) {
        noteEl.classList.toggle('is-bad', !ok);
        noteEl.textContent = !ok
          ? 'أقل وزن ' + (minG / 1000) + ' كجم'
          : 'الوزن ' + (g >= 1000 ? (g / 1000) + ' كجم' : g + ' جرام') + ' · خطوة ' + (stepG / 1000) + ' كجم';
      }
      var submit = looseBlock && looseBlock.querySelector('button[type="submit"]');
      if (submit) submit.disabled = !ok;
    };
    weightForm.querySelectorAll('input[name="sell_mode"]').forEach(function (r) { r.addEventListener('change', paint); });
    weightForm.querySelectorAll('input[name="preset_weight"]').forEach(function (r) {
      r.addEventListener('change', function () {
        if (weightInput && r.dataset.grams) {
          weightInput.value = (parseInt(r.dataset.grams, 10) / 1000).toString();
          paintTotal();
        }
      });
    });
    if (weightInput) {
      weightInput.addEventListener('input', function () {
        weightForm.querySelectorAll('input[name="preset_weight"]').forEach(function (r) { r.checked = false; });
        paintTotal();
      });
    }
    paint();
    paintTotal();
  }

  /* Admin: variants editor */
  var editor = document.getElementById('variantsEditor');
  var addBtn = document.getElementById('addVariant');
  if (editor && addBtn) {
    addBtn.addEventListener('click', function () {
      var row = document.createElement('div');
      row.className = 'v-row';
      row.innerHTML = '<input type="text" name="v_label[]" placeholder="4 كجم">' +
        '<input type="number" name="v_price[]" step="0.01" min="0" placeholder="السعر">' +
        '<input type="number" name="v_stock[]" min="0" placeholder="المخزون">' +
        '<button type="button" class="link-danger js-del-variant">شيل</button>';
      editor.appendChild(row);
    });
    editor.addEventListener('click', function (ev) {
      if (ev.target.classList.contains('js-del-variant')) {
        ev.target.closest('.v-row').remove();
      }
    });
  }
})();
