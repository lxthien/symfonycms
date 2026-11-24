(function () {
  'use strict';

  var app = document.getElementById('md-calculator-app');
  var form = document.getElementById('md-calculator-form');
  if (!app || !form) return;

  var cfg;
  try {
    cfg = JSON.parse(app.getAttribute('data-config') || '{}');
  } catch (e) {
    return;
  }

  var fields = {
    nha: document.getElementById('calc-nha'),
    goi: document.getElementById('calc-goi'),
    muc: document.getElementById('calc-muc'),
    mt: document.getElementById('calc-mt'),
    r: document.getElementById('calc-r'),
    d: document.getElementById('calc-d'),
    tang: document.getElementById('calc-tang'),
    hem: document.getElementById('calc-hem'),
    lung: document.getElementById('calc-lung'),
    tum: document.getElementById('calc-tum'),
    st: document.getElementById('calc-st'),
    bc: document.getElementById('calc-bc'),
    mong: document.getElementById('calc-mong'),
    ham: document.getElementById('calc-ham'),
    mai: document.getElementById('calc-mai'),
    sv: document.getElementById('calc-sv')
  };

  var outSummaryTotal = document.getElementById('calc-summary-total');
  var outSummaryArea = document.getElementById('calc-summary-area');
  var outSummaryUnit = document.getElementById('calc-summary-unit');
  var outSummaryMeta = document.getElementById('calc-summary-meta');
  var outSummaryAdjust = document.getElementById('calc-summary-adjustments');
  var outTableBody = document.getElementById('calc-table-body');
  var outTableTotalArea = document.getElementById('calc-table-total-area');
  var outTableTotalCost = document.getElementById('calc-table-total-cost');
  var outTableTitle = document.getElementById('calc-table-service-title');
  var outTableUnit = document.getElementById('calc-table-unit-price');
  var outFloorAreaHint = document.getElementById('calc-floor-area-hint');
  var btnReset = document.getElementById('calc-btn-reset');
  var btnCopyLink = document.getElementById('calc-btn-copy');
  var btnPrint = document.getElementById('calc-btn-print');
  var btnOpenPopup = document.getElementById('calc-btn-open-popup');
  var resultSection = document.getElementById('ket-qua-du-toan');

  var quotePopup = document.getElementById('md-quote-popup');
  var quotePopupForm = document.getElementById('md-quote-popup-form');
  var quotePopupContents = document.getElementById('md-popup-contents');
  var quotePopupName = document.getElementById('md-popup-name');
  var quotePopupPhone = document.getElementById('md-popup-phone');
  var quotePopupWebsite = document.getElementById('md-popup-website');
  var quotePopupError = document.getElementById('md-popup-error');
  var quotePopupSuccess = document.getElementById('md-popup-success');
  var quotePopupSuccessText = document.getElementById('md-popup-success-text');
  var quotePopupSubmit = document.getElementById('md-popup-submit');

  var hasExplicitInput = app.getAttribute('data-has-explicit-input') === 'true';
  var quoteEndpoint = app.getAttribute('data-quote-endpoint') || '/api/contact/quick-quote';
  var quoteToken = app.getAttribute('data-quote-token') || '';
  var POPUP_SUBMITTED_KEY = 'md_calc_quote_popup_submitted';
  var POPUP_DISMISS_KEY = 'md_calc_quote_popup_dismiss_count';
  var POPUP_MAX_DISMISS = 2;
  var popupTimerId = null;
  var popupSubmittedInCurrentOpen = false;

  function formatVnd(num) {
    return Math.round(num || 0).toLocaleString('vi-VN');
  }

  function formatArea(num) {
    var rounded = Math.round((num || 0) * 100) / 100;
    return rounded.toLocaleString('vi-VN', { maximumFractionDigits: 2 });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function readInput() {
    function num(el, fallback) {
      if (!el) return fallback;
      var v = parseFloat(String(el.value).replace(',', '.'));
      return isNaN(v) || v < 0 ? fallback : v;
    }
    function intVal(el, fallback) {
      if (!el) return fallback;
      var v = parseInt(el.value, 10);
      return isNaN(v) ? fallback : v;
    }

    return {
      nha: Math.max(1, Math.min(3, intVal(fields.nha, 1))),
      goi: Math.max(1, Math.min(2, intVal(fields.goi, 1))),
      muc: Math.max(1, Math.min(3, intVal(fields.muc, 1))),
      mt: Math.max(1, Math.min(2, intVal(fields.mt, 1))),
      r: Math.max(0, Math.min(100, num(fields.r, 0))),
      d: Math.max(0, Math.min(200, num(fields.d, 0))),
      tang: Math.max(1, Math.min(10, intVal(fields.tang, 1))),
      hem: Math.max(1, Math.min(3, intVal(fields.hem, 1))),
      lung: Math.max(0, num(fields.lung, 0)),
      tum: Math.max(0, num(fields.tum, 0)),
      st: Math.max(1, Math.min(2, intVal(fields.st, 1))),
      bc: Math.max(0, Math.min(1, intVal(fields.bc, 0))),
      mong: Math.max(1, Math.min(3, intVal(fields.mong, 2))),
      ham: Math.max(1, Math.min(7, intVal(fields.ham, 1))),
      mai: Math.max(1, Math.min(4, intVal(fields.mai, 2))),
      sv: Math.max(0, num(fields.sv, 0))
    };
  }

  function compute(input) {
    var floorArea = Math.round(input.r * input.d * 100) / 100;
    var baseUnitPrice =
      (cfg.unitPrices &&
        cfg.unitPrices[input.nha] &&
        cfg.unitPrices[input.nha][input.goi] &&
        cfg.unitPrices[input.nha][input.goi][input.muc]) ||
      3500000;

    var facadeExtra = (cfg.facadeExtra && cfg.facadeExtra[input.mt]) || 0;
    var alleyExtra = (cfg.alleyExtra && cfg.alleyExtra[input.hem]) || 0;
    var unitPrice = baseUnitPrice + facadeExtra + alleyExtra;

    var adjustments = [];
    if (facadeExtra > 0) {
      adjustments.push({ label: 'Phụ phí công trình 2 mặt tiền', amount: facadeExtra });
    }
    if (alleyExtra > 0) {
      var alleyLabel = (cfg.alleyLabels && cfg.alleyLabels[input.hem]) || 'Hẻm nhỏ';
      adjustments.push({ label: 'Phụ phí thi công ' + alleyLabel.toLowerCase(), amount: alleyExtra });
    }

    var items = [];
    var stt = 1;

    if (floorArea > 0) {
      // 1. Móng
      var mongInfo = (cfg.foundation && cfg.foundation[input.mong]) || { label: 'Móng cọc (Móng đài)', coef: 0.45 };
      var mongArea = Math.round(floorArea * mongInfo.coef * 100) / 100;
      items.push({
        stt: stt++,
        name: mongInfo.label,
        note: Math.round(mongInfo.coef * 100) + '% diện tích sàn trệt',
        area: mongArea,
        amount: Math.round(mongArea * unitPrice)
      });

      // 2. Tầng hầm
      var hamInfo = (cfg.basement && cfg.basement[input.ham]) || { label: 'Không tầng hầm', coef: 0 };
      if (hamInfo.coef > 0) {
        var hamArea = Math.round(floorArea * hamInfo.coef * 100) / 100;
        items.push({
          stt: stt++,
          name: hamInfo.label,
          note: Math.round(hamInfo.coef * 100) + '% diện tích sàn trệt',
          area: hamArea,
          amount: Math.round(hamArea * unitPrice)
        });
      }

      // 3. Tầng trệt + các tầng lầu
      for (var f = 0; f < input.tang; f++) {
        items.push({
          stt: stt++,
          name: f === 0 ? 'Tầng trệt' : 'Lầu ' + f + ' (Tầng ' + (f + 1) + ')',
          note: '100% diện tích sàn',
          area: floorArea,
          amount: Math.round(floorArea * unitPrice)
        });
      }

      // 4. Ban công
      if (input.bc === 1 && input.tang > 1) {
        var upperFloors = input.tang - 1;
        var balconyArea = Math.round(input.r * (cfg.balconyDepth || 1.0) * upperFloors * 100) / 100;
        if (balconyArea > 0) {
          items.push({
            stt: stt++,
            name: 'Ban công (' + upperFloors + ' tầng lầu)',
            note: '100% diện tích ban công (vươn 1.0m)',
            area: balconyArea,
            amount: Math.round(balconyArea * unitPrice)
          });
        }
      }

      // 5. Lửng & Ô thông tầng lửng
      if (input.lung > 0) {
        var lungArea = Math.round(Math.min(input.lung, floorArea) * 100) / 100;
        items.push({
          stt: stt++,
          name: 'Tầng lửng',
          note: '100% diện tích sàn lửng',
          area: lungArea,
          amount: Math.round(lungArea * unitPrice)
        });
        var voidRaw = Math.max(0, floorArea - lungArea);
        if (voidRaw > 0) {
          var voidCoef = cfg.mezzanineVoidCoef || 0.5;
          var voidArea = Math.round(voidRaw * voidCoef * 100) / 100;
          items.push({
            stt: stt++,
            name: 'Ô thông tầng lửng',
            note: Math.round(voidCoef * 100) + '% diện tích khoảng thông tầng',
            area: voidArea,
            amount: Math.round(voidArea * unitPrice)
          });
        }
      }

      // 6. Tum & Sân thượng
      var hasTum = input.tum > 0;
      var tumArea = hasTum ? Math.round(Math.min(input.tum, floorArea) * 100) / 100 : 0;
      if (hasTum) {
        items.push({
          stt: stt++,
          name: 'Tum (Tầng thượng)',
          note: '100% diện tích tum',
          area: tumArea,
          amount: Math.round(tumArea * unitPrice)
        });
        var terraceRaw = Math.max(0, floorArea - tumArea);
        if (terraceRaw > 0) {
          var terraceInfo = (cfg.terrace && cfg.terrace[input.st]) || { label: 'Sân thượng (không mái)', coef: 0.45 };
          var terraceArea = Math.round(terraceRaw * terraceInfo.coef * 100) / 100;
          items.push({
            stt: stt++,
            name: terraceInfo.label,
            note: Math.round(terraceInfo.coef * 100) + '% diện tích sân thượng còn lại',
            area: terraceArea,
            amount: Math.round(terraceArea * unitPrice)
          });
        }
      }

      // 7. Mái
      var roofInfo = (cfg.roof && cfg.roof[input.mai]) || { label: 'Mái bê tông cốt thép (BTCT)', coef: 0.45 };
      var roofBase = hasTum ? tumArea : floorArea;
      var roofArea = Math.round(roofBase * roofInfo.coef * 100) / 100;
      items.push({
        stt: stt++,
        name: roofInfo.label,
        note: Math.round(roofInfo.coef * 100) + '% diện tích ' + (hasTum ? 'mái tum' : 'sàn mái'),
        area: roofArea,
        amount: Math.round(roofArea * unitPrice)
      });

      // 8. Sân vườn
      if (input.sv > 0) {
        var gardenCoef = cfg.gardenCoef || 0.7;
        var gardenArea = Math.round(input.sv * gardenCoef * 100) / 100;
        items.push({
          stt: stt++,
          name: 'Sân vườn + móng sân & tường rào',
          note: Math.round(gardenCoef * 100) + '% diện tích sân vườn',
          area: gardenArea,
          amount: Math.round(gardenArea * unitPrice)
        });
      }
    }

    var totalArea = 0;
    var totalCost = 0;
    items.forEach(function (it) {
      totalArea += it.area;
      totalCost += it.amount;
    });
    totalArea = Math.round(totalArea * 100) / 100;

    return {
      floorArea: floorArea,
      baseUnitPrice: baseUnitPrice,
      unitPrice: unitPrice,
      adjustments: adjustments,
      houseLabel: (cfg.houseLabels && cfg.houseLabels[input.nha]) || 'Nhà phố',
      serviceLabel: (cfg.serviceLabels && cfg.serviceLabels[input.goi]) || 'Xây nhà phần thô',
      tierLabel: (cfg.tierLabels && cfg.tierLabels[input.muc]) || 'Phổ thông',
      items: items,
      totalArea: totalArea,
      totalCost: totalCost
    };
  }

  function buildShareUrl(input) {
    var params = new URLSearchParams();
    // Always include core parameters; include optional add-ons only when non-default for ultra-clean share URLs
    params.set('nha', String(input.nha));
    params.set('goi', String(input.goi));
    params.set('muc', String(input.muc));
    if (input.mt !== 1) params.set('mt', String(input.mt));
    params.set('r', String(input.r));
    params.set('d', String(input.d));
    params.set('tang', String(input.tang));
    if (input.hem !== 1) params.set('hem', String(input.hem));
    if (input.lung > 0) params.set('lung', String(input.lung));
    if (input.tum > 0) {
      params.set('tum', String(input.tum));
      if (input.st !== 1) params.set('st', String(input.st));
    }
    if (input.bc === 1) params.set('bc', '1');
    params.set('mong', String(input.mong));
    if (input.ham !== 1) params.set('ham', String(input.ham));
    params.set('mai', String(input.mai));
    if (input.sv > 0) params.set('sv', String(input.sv));
    return window.location.origin + window.location.pathname + '?' + params.toString();
  }

  function render(updateHistory) {
    var input = readInput();
    var res = compute(input);

    if (outFloorAreaHint) {
      outFloorAreaHint.textContent =
        res.floorArea > 0
          ? 'Diện tích 1 sàn: ' + formatArea(res.floorArea) + ' m² (' + formatArea(input.r) + 'm × ' + formatArea(input.d) + 'm)'
          : 'Nhập chiều rộng và chiều dài lớn hơn 0 để tính diện tích sàn.';
    }

    if (outSummaryTotal) {
      outSummaryTotal.textContent = formatVnd(res.totalCost) + ' đ';
    }
    if (outSummaryArea) {
      outSummaryArea.textContent = formatArea(res.totalArea) + ' m²';
    }
    if (outSummaryUnit) {
      outSummaryUnit.textContent = formatVnd(res.unitPrice) + ' đ/m²';
    }
    if (outSummaryMeta) {
      outSummaryMeta.textContent = res.houseLabel + ' · ' + res.serviceLabel + ' · Gói ' + res.tierLabel;
    }
    if (outSummaryAdjust) {
      if (res.adjustments.length > 0) {
        outSummaryAdjust.innerHTML = res.adjustments
          .map(function (a) {
            return (
              '<div class="flex items-center justify-between gap-2 text-xs text-[#C2D2E4]">' +
              '<span>' + escapeHtml(a.label) + '</span>' +
              '<span class="font-semibold tabular-nums text-white">+' + formatVnd(a.amount) + ' đ/m²</span>' +
              '</div>'
            );
          })
          .join('');
        outSummaryAdjust.classList.remove('hidden');
      } else {
        outSummaryAdjust.innerHTML = '';
        outSummaryAdjust.classList.add('hidden');
      }
    }

    if (outTableTitle) {
      outTableTitle.textContent = res.serviceLabel + ' (' + res.houseLabel + ' · ' + res.tierLabel + ')';
    }
    if (outTableUnit) {
      outTableUnit.textContent = formatVnd(res.unitPrice) + ' VNĐ/m²';
    }
    if (outTableTotalArea) {
      outTableTotalArea.textContent = formatArea(res.totalArea) + ' m²';
    }
    if (outTableTotalCost) {
      outTableTotalCost.textContent = formatVnd(res.totalCost) + ' VNĐ';
    }

    if (outTableBody) {
      if (res.items.length === 0) {
        outTableBody.innerHTML =
          '<tr><td colspan="5" class="px-5 py-8 text-center text-sm text-[#526071]">Vui lòng nhập chiều rộng và chiều dài khu đất lớn hơn 0 để hiển thị bảng bóc tách diện tích.</td></tr>';
      } else {
        outTableBody.innerHTML = res.items
          .map(function (it) {
            return (
              '<tr class="border-b border-[#E3E8EF] last:border-b-0 hover:bg-[#F7F9FB]/70 transition-colors">' +
              '<td class="px-4 py-3.5 text-center text-xs font-semibold tabular-nums text-[#526071]">' + it.stt + '</td>' +
              '<td class="px-4 py-3.5 text-sm font-medium text-[#0E1724]">' + escapeHtml(it.name) + '</td>' +
              '<td class="hidden sm:table-cell px-4 py-3.5 text-xs text-[#526071]">' + escapeHtml(it.note) + '</td>' +
              '<td class="px-4 py-3.5 text-right text-sm font-semibold tabular-nums text-[#0E1724]">' + formatArea(it.area) + ' m²</td>' +
              '<td class="px-4 py-3.5 text-right text-sm font-semibold tabular-nums text-[#1E3A5F]">' + formatVnd(it.amount) + ' đ</td>' +
              '</tr>'
            );
          })
          .join('');
      }
    }

    if (updateHistory && window.history && window.history.replaceState) {
      window.history.replaceState(null, '', buildShareUrl(input));
    }
  }

  // Smart defaults when switching to Nhà cấp 4
  if (fields.nha) {
    fields.nha.addEventListener('change', function () {
      if (parseInt(fields.nha.value, 10) === 3) {
        if (fields.tang) fields.tang.value = '1';
        if (fields.ham) fields.ham.value = '1';
      } else if (fields.tang && parseInt(fields.tang.value, 10) === 1) {
        fields.tang.value = '3';
      }
      render(true);
    });
  }

  Object.keys(fields).forEach(function (k) {
    var el = fields[k];
    if (!el || k === 'nha') return;
    el.addEventListener('input', function () { render(true); });
    el.addEventListener('change', function () { render(true); });
  });

  function buildLeadContents(input, res) {
    var mongLabel = (cfg.foundation && cfg.foundation[input.mong] && cfg.foundation[input.mong].label) || 'Móng cọc';
    var hamLabel = (cfg.basement && cfg.basement[input.ham] && cfg.basement[input.ham].label) || 'Không tầng hầm';
    var roofLabel = (cfg.roof && cfg.roof[input.mai] && cfg.roof[input.mai].label) || 'Mái BTCT';
    var alleyLabel = (cfg.alleyLabels && cfg.alleyLabels[input.hem]) || 'Hẻm rộng hơn 5m';
    var terraceLabel = (cfg.terrace && cfg.terrace[input.st] && cfg.terrace[input.st].label) || 'Sân thượng';

    var lines = [
      '=== THÔNG SỐ DỰ TOÁN CHI PHÍ XÂY DỰNG ===',
      '- Loại nhà: ' + res.houseLabel,
      '- Dịch vụ: ' + res.serviceLabel,
      '- Mức đầu tư: ' + res.tierLabel,
      '- Kích thước đất: ' + formatArea(input.r) + 'm × ' + formatArea(input.d) + 'm (1 sàn: ' + formatArea(res.floorArea) + ' m²)',
      '- Số tầng: ' + input.tang + ' tầng | Mặt tiền: ' + input.mt + ' mặt tiền | Đường/hẻm: ' + alleyLabel,
      '- Móng: ' + mongLabel + ' | Tầng hầm: ' + hamLabel + ' | Mái: ' + roofLabel
    ];
    if (input.lung > 0) lines.push('- Tầng lửng: ' + formatArea(input.lung) + ' m²');
    if (input.tum > 0) lines.push('- Tum / tầng thượng: ' + formatArea(input.tum) + ' m² (' + terraceLabel + ')');
    if (input.bc === 1) lines.push('- Ban công tầng lầu: Có (vươn 1.0m)');
    if (input.sv > 0) lines.push('- Sân vườn: ' + formatArea(input.sv) + ' m²');

    lines.push('');
    lines.push('--- KẾT QUẢ BÓC TÁCH SƠ BỘ ---');
    res.items.forEach(function (it) {
      lines.push(it.stt + '. ' + it.name + ' (' + it.note + '): ' + formatArea(it.area) + ' m² = ' + formatVnd(it.amount) + ' đ');
    });
    lines.push('');
    lines.push('=> Tổng diện tích XD quy đổi: ' + formatArea(res.totalArea) + ' m²');
    lines.push('=> Đơn giá áp dụng: ' + formatVnd(res.unitPrice) + ' VNĐ/m²');
    lines.push('=> Tổng chi phí dự kiến (tham khảo): ' + formatVnd(res.totalCost) + ' VNĐ');
    lines.push('=> Link cấu hình dự toán: ' + buildShareUrl(input));

    return lines.join('\n');
  }

  function isPopupSubmitted() {
    try {
      return window.sessionStorage && window.sessionStorage.getItem(POPUP_SUBMITTED_KEY) === '1';
    } catch (e) {
      return false;
    }
  }

  function markPopupSubmitted() {
    try {
      if (window.sessionStorage) {
        window.sessionStorage.setItem(POPUP_SUBMITTED_KEY, '1');
      }
    } catch (e) {
      // Ignore private-mode storage errors
    }
  }

  function getPopupDismissCount() {
    try {
      if (!window.sessionStorage) return 0;
      var raw = parseInt(window.sessionStorage.getItem(POPUP_DISMISS_KEY) || '0', 10);
      return isNaN(raw) || raw < 0 ? 0 : raw;
    } catch (e) {
      return 0;
    }
  }

  function incrementPopupDismissCount() {
    try {
      if (window.sessionStorage) {
        window.sessionStorage.setItem(POPUP_DISMISS_KEY, String(getPopupDismissCount() + 1));
      }
    } catch (e) {
      // Ignore private-mode storage errors
    }
  }

  function canAutoOpenPopup() {
    return !isPopupSubmitted() && getPopupDismissCount() < POPUP_MAX_DISMISS;
  }

  function openQuotePopup() {
    if (!quotePopup) return;
    if (popupTimerId) {
      clearTimeout(popupTimerId);
      popupTimerId = null;
    }
    popupSubmittedInCurrentOpen = false;
    var input = readInput();
    var res = compute(input);
    if (quotePopupContents) {
      quotePopupContents.value = buildLeadContents(input, res);
    }
    if (quotePopupError) {
      quotePopupError.textContent = '';
      quotePopupError.classList.add('hidden');
    }
    if (quotePopupSuccess && quotePopupForm) {
      quotePopupSuccess.classList.add('hidden');
      quotePopupForm.classList.remove('hidden');
    }
    quotePopup.classList.remove('hidden');
    quotePopup.classList.add('flex');
    quotePopup.setAttribute('aria-hidden', 'false');
    quotePopup.inert = false;
    document.body.style.overflow = 'hidden';
    if (quotePopupName) {
      setTimeout(function () { quotePopupName.focus(); }, 60);
    }
  }

  function closeQuotePopup() {
    if (!quotePopup) return;
    if (!quotePopup.classList.contains('hidden') && !popupSubmittedInCurrentOpen && !isPopupSubmitted()) {
      incrementPopupDismissCount();
    }
    quotePopup.classList.add('hidden');
    quotePopup.classList.remove('flex');
    quotePopup.setAttribute('aria-hidden', 'true');
    quotePopup.inert = true;
    document.body.style.overflow = '';
  }

  function scheduleQuotePopupAfter10s() {
    if (!quotePopup || !canAutoOpenPopup()) return;
    if (popupTimerId) {
      clearTimeout(popupTimerId);
    }
    popupTimerId = setTimeout(function () {
      if (canAutoOpenPopup() && quotePopup.classList.contains('hidden')) {
        openQuotePopup();
      }
    }, 10000);
  }

  if (quotePopup) {
    quotePopup.querySelectorAll('[data-popup-close], [data-popup-backdrop]').forEach(function (el) {
      el.addEventListener('click', closeQuotePopup);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !quotePopup.classList.contains('hidden')) {
        closeQuotePopup();
      }
    });
  }

  if (btnOpenPopup) {
    btnOpenPopup.addEventListener('click', function () {
      openQuotePopup();
    });
  }

  if (quotePopupForm) {
    quotePopupForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var nameVal = quotePopupName ? quotePopupName.value.trim() : '';
      var phoneVal = quotePopupPhone ? quotePopupPhone.value.trim() : '';
      var digitsOnly = phoneVal.replace(/\D+/g, '');

      function showErr(msg, focusEl) {
        if (quotePopupError) {
          quotePopupError.textContent = msg;
          quotePopupError.classList.remove('hidden');
        }
        if (focusEl) focusEl.focus();
      }

      if (nameVal.length < 2) {
        showErr('Vui lòng nhập họ và tên của bạn (tối thiểu 2 ký tự).', quotePopupName);
        return;
      }
      if (digitsOnly.length < 9 || digitsOnly.length > 12) {
        showErr('Vui lòng nhập số điện thoại hợp lệ (9–12 chữ số).', quotePopupPhone);
        return;
      }

      if (quotePopupError) {
        quotePopupError.classList.add('hidden');
      }

      var input = readInput();
      var res = compute(input);
      var editedContents = quotePopupContents ? quotePopupContents.value.trim() : '';
      var payload = {
        _token: quoteToken,
        name: nameVal,
        phone: phoneVal,
        website: quotePopupWebsite ? quotePopupWebsite.value : '',
        title: 'Yêu cầu bảng giá chi tiết (' + res.houseLabel + ' - ' + res.serviceLabel + ')',
        contents: editedContents || buildLeadContents(input, res),
        sourcePage: window.location.pathname || '/chi-phi-xay-dung'
      };

      if (quotePopupSubmit) {
        quotePopupSubmit.disabled = true;
      }

      fetch(quoteEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(payload)
      })
        .then(function (r) {
          return r.json().then(function (data) {
            return { ok: r.ok && data && data.ok, data: data || {} };
          });
        })
        .then(function (resp) {
          if (resp.ok) {
            popupSubmittedInCurrentOpen = true;
            markPopupSubmitted();
            quotePopupForm.classList.add('hidden');
            if (quotePopupSuccessText) {
              quotePopupSuccessText.textContent =
                resp.data.message || 'Kỹ sư Xây Dựng Minh Duy sẽ liên hệ gửi bảng báo giá chi tiết cho bạn sớm nhất.';
            }
            if (quotePopupSuccess) {
              quotePopupSuccess.classList.remove('hidden');
            }
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({ event: 'subscriber', source: 'chi-phi-xay-dung' });
          } else {
            showErr(resp.data.message || 'Không thể gửi yêu cầu lúc này, vui lòng thử lại.', null);
          }
        })
        .catch(function () {
          showErr('Kết nối tạm gián đoạn, vui lòng thử lại hoặc gọi Hotline 0982.969.379.', null);
        })
        .finally(function () {
          if (quotePopupSubmit) {
            quotePopupSubmit.disabled = false;
          }
        });
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    render(true);
    if (resultSection) {
      resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    scheduleQuotePopupAfter10s();
  });

  if (btnReset) {
    btnReset.addEventListener('click', function () {
      var defaults = {
        nha: '1', goi: '1', muc: '1', mt: '1',
        r: '5', d: '20', tang: '3', hem: '1',
        lung: '0', tum: '0', st: '1', bc: '0',
        mong: '2', ham: '1', mai: '2', sv: '0'
      };
      Object.keys(defaults).forEach(function (k) {
        if (fields[k]) fields[k].value = defaults[k];
      });
      render(false);
      if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', window.location.pathname);
      }
    });
  }

  if (btnCopyLink) {
    btnCopyLink.addEventListener('click', function () {
      var url = buildShareUrl(readInput());
      if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', url);
      }
      var labelSpan = btnCopyLink.querySelector('[data-copy-label]');
      function showDone() {
        if (!labelSpan) return;
        var orig = labelSpan.textContent;
        labelSpan.textContent = 'Đã sao chép link';
        setTimeout(function () { labelSpan.textContent = orig; }, 2200);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(showDone).catch(showDone);
      } else {
        showDone();
      }
    });
  }

  if (btnPrint) {
    btnPrint.addEventListener('click', function () {
      window.print();
    });
  }

  render(false);

  // If user arrived after submitting an estimator form (e.g. from Homepage / Sidebar GET params), start the 10s timer
  if (hasExplicitInput) {
    scheduleQuotePopupAfter10s();
  }
})();
