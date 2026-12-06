(function () {
  'use strict';

  var form = document.getElementById('md-density-form');
  if (!form) return;

  var $ = function (id) { return document.getElementById(id); };

  var newStandardActive = form.getAttribute('data-qcvn-2026') === 'true';
  var costUrl = form.getAttribute('data-cost-url') || '/chi-phi-xay-dung';
  var standardLabel = newStandardActive ? 'QCVN 01:2026/BXD' : 'QCVN 01:2021/BXD';
  var standardTable = newStandardActive ? 'Bảng 8' : 'Bảng 2.8';

  var fields = {
    area: $('md-land-area'),
    width: $('md-land-width'),
    length: $('md-land-length'),
    footprint: $('md-footprint-area'),
    height: $('md-building-height'),
    existing: $('md-existing-area')
  };
  var modeRadios = document.querySelectorAll('input[name="cach_nhap"]');
  var modePanels = document.querySelectorAll('[data-mode-panel]');
  var presetButtons = form.querySelectorAll('[data-preset-width]');
  var heightGroup = $('md-height-group');
  var tableRows = document.querySelectorAll('[data-ref-area]');
  var announceTimer = null;

  var referencePoints = [
    { area: 90, density: 100 },
    { area: 100, density: 90 },
    { area: 200, density: 70 },
    { area: 300, density: 60 },
    { area: 500, density: 50 },
    { area: 1000, density: 40 }
  ];

  var EPS = 0.000001;

  /* ---------------- helpers ---------------- */

  function format(value, digits) {
    return new Intl.NumberFormat('vi-VN', {
      maximumFractionDigits: digits === undefined ? 2 : digits,
      minimumFractionDigits: 0
    }).format(value);
  }

  function readNumber(input) {
    if (!input) return NaN;
    var raw = String(input.value || '').trim().replace(',', '.');
    return raw === '' ? NaN : Number(raw);
  }

  function errorNode(input) {
    var ids = (input.getAttribute('aria-describedby') || '').split(' ');
    for (var i = 0; i < ids.length; i += 1) {
      if (/-error$/.test(ids[i])) return $(ids[i]);
    }
    return null;
  }

  function setError(input, message) {
    if (!input) return;
    var node = errorNode(input);
    if (message) {
      input.setAttribute('aria-invalid', 'true');
    } else {
      input.removeAttribute('aria-invalid');
    }
    if (node) {
      node.textContent = message || '';
      node.classList.toggle('hidden', !message);
    }
  }

  function setText(id, value) {
    var node = $(id);
    if (node) node.textContent = value;
  }

  var activeMode = 'area';

  function currentMode() {
    for (var i = 0; i < modeRadios.length; i += 1) {
      if (modeRadios[i].checked) return modeRadios[i].value;
    }
    return 'area';
  }

  function setMode(mode) {
    activeMode = mode;
    for (var i = 0; i < modeRadios.length; i += 1) {
      modeRadios[i].checked = modeRadios[i].value === mode;
    }
    for (var j = 0; j < modePanels.length; j += 1) {
      modePanels[j].hidden = modePanels[j].getAttribute('data-mode-panel') !== mode;
    }
  }

  /* ---------------- reading + validation ---------------- */

  // strict = show errors for empty required fields (on submit); otherwise only flag bad non-empty values.
  function readInput(strict) {
    var mode = currentMode();
    var result = { mode: mode, valid: true, land: NaN, width: NaN, length: NaN };

    function check(input, label, minimum, required) {
      var value = readNumber(input);
      var empty = !input || String(input.value).trim() === '';
      if (empty) {
        if (required && strict) {
          setError(input, 'Vui lòng nhập ' + label.toLowerCase() + '.');
          return { ok: false, value: NaN };
        }
        setError(input, '');
        return { ok: !required, value: NaN };
      }
      if (!isFinite(value) || value < minimum || (minimum > 0 && value <= 0)) {
        setError(input, label + (minimum > 0 ? ' phải lớn hơn 0.' : ' phải từ 0 trở lên.'));
        return { ok: false, value: NaN };
      }
      setError(input, '');
      return { ok: true, value: value };
    }

    if (mode === 'dims') {
      setError(fields.area, '');
      var w = check(fields.width, 'Chiều rộng', 0.01, true);
      var l = check(fields.length, 'Chiều dài', 0.01, true);
      result.width = w.value;
      result.length = l.value;
      result.land = w.ok && l.ok ? w.value * l.value : NaN;
      result.valid = w.ok && l.ok;
    } else {
      setError(fields.width, '');
      setError(fields.length, '');
      var a = check(fields.area, 'Diện tích lô đất', 0.01, true);
      result.land = a.value;
      result.valid = a.ok;
    }

    var f = check(fields.footprint, 'Diện tích chiếm đất', 0, false);
    var h = fields.existing.checked ? check(fields.height, 'Chiều cao công trình', 0, false) : { ok: true, value: NaN };
    if (!fields.existing.checked) setError(fields.height, '');
    result.footprint = f.value;
    result.height = h.value;
    result.optionalValid = f.ok && h.ok;
    result.existing = fields.existing.checked;
    return result;
  }

  /* ---------------- regulation lookup ---------------- */

  function interpolate(area) {
    if (area <= referencePoints[0].area) {
      return { low: 100, high: 100, exact: true, rows: [90], basis: 'mốc ≤ 90 m²' };
    }
    var last = referencePoints[referencePoints.length - 1];
    if (area >= last.area) {
      return { low: 40, high: 40, exact: true, rows: [1000], basis: 'mốc ≥ 1.000 m²' };
    }
    for (var i = 0; i < referencePoints.length - 1; i += 1) {
      var lower = referencePoints[i];
      var upper = referencePoints[i + 1];
      if (Math.abs(area - upper.area) < EPS) {
        return { low: upper.density, high: upper.density, exact: true, rows: [upper.area], basis: 'mốc ' + format(upper.area, 0) + ' m²' };
      }
      if (area < upper.area) {
        var ratio = (area - lower.area) / (upper.area - lower.area);
        var density = lower.density + (upper.density - lower.density) * ratio;
        return {
          low: density, high: density, exact: true, rows: [lower.area, upper.area],
          basis: 'nội suy giữa mốc ' + format(lower.area, 0) + ' m² và ' + format(upper.area, 0) + ' m²'
        };
      }
    }
    return { low: 40, high: 40, exact: true, rows: [1000], basis: 'mốc ≥ 1.000 m²' };
  }

  function tableRange(area) {
    if (area <= 90) return { low: 100, high: 100, exact: true, rows: [90], basis: 'mốc ≤ 90 m²' };
    if (area >= 1000) return { low: 40, high: 40, exact: true, rows: [1000], basis: 'mốc ≥ 1.000 m²' };
    for (var i = 0; i < referencePoints.length; i += 1) {
      if (Math.abs(area - referencePoints[i].area) < EPS) {
        return { low: referencePoints[i].density, high: referencePoints[i].density, exact: true, rows: [referencePoints[i].area], basis: 'mốc ' + format(referencePoints[i].area, 0) + ' m²' };
      }
    }
    for (var p = 0; p < referencePoints.length - 1; p += 1) {
      var first = referencePoints[p];
      var second = referencePoints[p + 1];
      if (area > first.area && area < second.area) {
        return {
          low: Math.min(first.density, second.density),
          high: Math.max(first.density, second.density),
          exact: false,
          rows: [first.area, second.area],
          basis: 'khoảng giữa mốc ' + format(first.area, 0) + ' m² và ' + format(second.area, 0) + ' m²'
        };
      }
    }
    return { low: 40, high: 40, exact: true, rows: [1000], basis: 'mốc ≥ 1.000 m²' };
  }

  /* ---------------- core calculation ---------------- */

  function evaluate(input) {
    var land = input.land;
    var hasFootprint = isFinite(input.footprint);
    var hasHeight = isFinite(input.height);
    var exception = input.existing && land <= 100 && hasHeight && input.height <= 25;

    var ref = exception
      ? { low: 100, high: 100, exact: true, rows: [], basis: 'ngoại lệ khu vực đô thị hiện hữu' }
      : (newStandardActive ? tableRange(land) : interpolate(land));

    var out = {
      land: land,
      ref: ref,
      exception: exception,
      hasFootprint: hasFootprint,
      minArea: land * ref.low / 100,
      maxArea: land * ref.high / 100,
      actual: hasFootprint ? (input.footprint / land) * 100 : NaN,
      footprint: input.footprint,
      tone: 'info',
      status: '',
      notes: []
    };

    if (hasFootprint) {
      var overHigh = out.actual > ref.high + EPS;
      var underLow = out.actual <= ref.low + EPS;
      if (ref.exact) {
        out.tone = overHigh ? 'over' : 'ok';
        out.status = overHigh ? 'Phương án vượt mức mật độ tối đa tham chiếu.' : 'Phương án nằm trong mức mật độ tối đa tham chiếu.';
      } else if (underLow) {
        out.tone = 'ok';
        out.status = 'Phương án thấp hơn cả hai mốc kề nhau trong Bảng 8.';
      } else if (overHigh) {
        out.tone = 'over';
        out.status = 'Phương án cao hơn cả hai mốc kề nhau trong Bảng 8.';
      } else {
        out.tone = 'info';
        out.status = 'Phương án nằm giữa hai mốc trong Bảng 8; chưa thể kết luận đạt hay vượt.';
      }
    }

    if (exception) {
      out.notes.push('Ngoại lệ chỉ áp dụng khi đồng thời đáp ứng điều kiện về khu vực, diện tích và chiều cao; vẫn phải tuân thủ khoảng lùi, khoảng cách và quy định liên quan.');
    } else if (!newStandardActive) {
      out.notes.push('Mức tham chiếu được nội suy tuyến tính theo Bảng 2.8; chỉ tiêu quy hoạch của thửa đất có thể chặt hơn.');
    } else if (!ref.exact) {
      out.notes.push('QCVN 01:2026/BXD không nêu riêng cách nội suy cho Bảng 8. Cần xác nhận chỉ tiêu cụ thể trong quy hoạch được duyệt.');
    } else {
      out.notes.push('Cần tiếp tục kiểm tra quy hoạch, khoảng lùi, khoảng cách và điều kiện cấp phép của thửa đất.');
    }

    if (input.existing && !exception) {
      if (land > 100) {
        out.notes.push('Chưa áp dụng ngoại lệ 100% vì lô đất lớn hơn 100 m².');
      } else if (!hasHeight) {
        out.notes.push('Nhập chiều cao công trình để kiểm tra điều kiện ngoại lệ (không quá 25 m).');
      } else if (input.height > 25) {
        out.notes.push('Chưa áp dụng ngoại lệ 100% vì chiều cao đã nhập lớn hơn 25 m.');
      }
    }

    return out;
  }

  /* ---------------- rendering ---------------- */

  function rangeText(low, high, unit) {
    if (Math.abs(high - low) < 0.005) return format(high) + unit;
    return format(low) + '–' + format(high) + unit;
  }

  function renderEmpty() {
    $('md-result-empty').hidden = false;
    $('md-result-content').hidden = true;
    setText('md-land-hint', 'Diện tích lô: — m²');
    for (var i = 0; i < tableRows.length; i += 1) tableRows[i].setAttribute('data-active', 'false');
    renderPlan(null, null);
    $('md-cost-link').setAttribute('href', costUrl);
  }

  function renderResult(input, out) {
    var ref = out.ref;
    $('md-result-empty').hidden = true;
    $('md-result-content').hidden = false;

    setText('md-land-hint', 'Diện tích lô: ' + format(out.land) + ' m²');
    setText('md-result-label', ref.exact ? 'Mật độ tối đa tham chiếu' : 'Khoảng mật độ tham chiếu');
    setText('md-result-density', rangeText(ref.low, ref.high, '%'));

    var meta = 'Lô đất ' + format(out.land) + ' m²';
    if (input.mode === 'dims') meta += ' (' + format(input.width) + ' × ' + format(input.length) + ' m)';
    meta += ' · ' + (out.exception ? ref.basis : ref.basis + ', ' + standardTable + ' ' + standardLabel);
    setText('md-result-meta', meta);

    setText('md-result-max-area', rangeText(out.minArea, out.maxArea, ' m²'));
    setText('md-result-open-area', rangeText(Math.max(0, out.land - out.maxArea), Math.max(0, out.land - out.minArea), ' m²'));

    var planned = $('md-result-planned');
    planned.hidden = !out.hasFootprint;
    if (out.hasFootprint) {
      setText('md-result-status-text', out.status);
      $('md-status-icon-ok').classList.toggle('hidden', out.tone !== 'ok');
      $('md-status-icon-over').classList.toggle('hidden', out.tone !== 'over');
      $('md-status-icon-info').classList.toggle('hidden', out.tone !== 'info');
      setText('md-result-actual', format(out.actual) + '% · ' + format(out.footprint) + ' m²');

      var diffLow = out.minArea - out.footprint;
      var diffHigh = out.maxArea - out.footprint;
      var diffText;
      if (ref.exact) {
        if (Math.abs(diffHigh) < 0.005) diffText = 'Đúng bằng mức tối đa';
        else diffText = diffHigh > 0 ? 'Còn dư ' + format(diffHigh) + ' m²' : 'Vượt ' + format(-diffHigh) + ' m²';
      } else if (diffHigh < 0) {
        diffText = 'Vượt ' + format(-diffHigh) + '–' + format(-diffLow) + ' m²';
      } else if (diffLow > 0) {
        diffText = 'Còn dư ' + format(diffLow) + '–' + format(diffHigh) + ' m²';
      } else {
        diffText = 'Nằm trong khoảng tham chiếu';
      }
      setText('md-result-difference', diffText);
    }

    setText('md-result-note', out.notes.join(' '));

    for (var i = 0; i < tableRows.length; i += 1) {
      var rowArea = Number(tableRows[i].getAttribute('data-ref-area'));
      tableRows[i].setAttribute('data-active', ref.rows.indexOf(rowArea) !== -1 ? 'true' : 'false');
    }

    renderPlan(input, out);

    var link = costUrl;
    if (input.mode === 'dims' && isFinite(input.width) && isFinite(input.length)) {
      link += '?r=' + encodeURIComponent(input.width) + '&d=' + encodeURIComponent(input.length);
    }
    $('md-cost-link').setAttribute('href', link);
  }

  /* Plan diagram: lot drawn inside a 170 × 272 box (x 30–200, y 14–286); front edge at the bottom; annotations sit to the right. */
  function renderPlan(input, out) {
    var BOX_W = 170;
    var BOX_H = 272;
    var BOX_X = 30;
    var CX = BOX_X + BOX_W / 2;
    var TOP = 14;
    var lot = $('md-plan-lot');
    var maxRect = $('md-plan-max');
    var rangeRect = $('md-plan-range');
    var maxLabel = $('md-plan-max-label');
    var openLabel = $('md-plan-open-label');
    var plannedLine = $('md-plan-planned');
    var plannedLabel = $('md-plan-planned-label');
    var widthLabel = $('md-plan-width-label');
    var lengthLabel = $('md-plan-length-label');
    var empty = $('md-plan-empty');

    if (!out) {
      lot.setAttribute('x', BOX_X); lot.setAttribute('y', TOP);
      lot.setAttribute('width', BOX_W); lot.setAttribute('height', BOX_H);
      maxRect.setAttribute('height', 0);
      rangeRect.setAttribute('height', 0);
      maxLabel.textContent = '';
      openLabel.textContent = '';
      plannedLine.setAttribute('visibility', 'hidden');
      plannedLabel.setAttribute('visibility', 'hidden');
      widthLabel.textContent = 'Mặt tiền';
      widthLabel.setAttribute('y', TOP + BOX_H + 20);
      lengthLabel.textContent = '';
      empty.setAttribute('visibility', 'visible');
      setText('md-plan-caption', 'Mặt bằng lô đất, tỷ lệ minh họa');
      return;
    }

    empty.setAttribute('visibility', 'hidden');

    var known = input.mode === 'dims';
    var ratio = known ? input.length / input.width : 2.5;
    var scale = Math.min(BOX_W / 1, BOX_H / ratio);
    var w = Math.max(24, scale);
    var h = Math.max(24, scale * ratio);
    var x = CX - w / 2;
    var y = TOP + (BOX_H - h) / 2;
    var bottom = y + h;

    lot.setAttribute('x', x.toFixed(2)); lot.setAttribute('y', y.toFixed(2));
    lot.setAttribute('width', w.toFixed(2)); lot.setAttribute('height', h.toFixed(2));

    var lowH = h * out.ref.low / 100;
    var highH = h * out.ref.high / 100;
    [maxRect, rangeRect].forEach(function (r) {
      r.setAttribute('x', x.toFixed(2));
      r.setAttribute('width', w.toFixed(2));
    });
    maxRect.setAttribute('y', (bottom - lowH).toFixed(2));
    maxRect.setAttribute('height', lowH.toFixed(2));
    rangeRect.setAttribute('y', (bottom - highH).toFixed(2));
    rangeRect.setAttribute('height', highH.toFixed(2));

    maxLabel.textContent = rangeText(out.minArea, out.maxArea, ' m²');
    maxLabel.setAttribute('x', CX);
    maxLabel.setAttribute('y', (bottom - lowH / 2 + 4).toFixed(2));
    maxLabel.setAttribute('visibility', lowH >= 20 ? 'visible' : 'hidden');

    var labelX = (x + w + 8).toFixed(2);
    var openH = h - highH;
    var openArea = Math.max(0, out.land - out.maxArea);
    var openY = y + openH / 2 + 3.5;
    openLabel.textContent = openArea > 0.005 ? 'Trống ' + format(openArea) + ' m²' : '';
    openLabel.setAttribute('x', labelX);
    openLabel.setAttribute('y', openY.toFixed(2));
    var showOpen = openArea > 0.005;

    if (out.hasFootprint) {
      var pct = Math.min(out.actual, 100);
      var lineY = bottom - h * pct / 100;
      plannedLine.setAttribute('x1', (x - 6).toFixed(2));
      plannedLine.setAttribute('x2', (x + w + 4).toFixed(2));
      plannedLine.setAttribute('y1', lineY.toFixed(2));
      plannedLine.setAttribute('y2', lineY.toFixed(2));
      plannedLine.setAttribute('stroke', out.tone === 'over' ? '#B91C1C' : '#C9A96E');
      plannedLine.setAttribute('visibility', 'visible');
      plannedLabel.textContent = 'Dự kiến ' + format(out.actual, 1) + '%';
      var plannedY = Math.max(10, lineY + 3.5);
      plannedLabel.setAttribute('x', labelX);
      plannedLabel.setAttribute('y', plannedY.toFixed(2));
      if (Math.abs(plannedY - openY) < 13) {
        // Keep both readable: nudge the open-area note above or below the planned line.
        openY = plannedY > y + 20 ? plannedY - 13 : plannedY + 13;
        openLabel.setAttribute('y', openY.toFixed(2));
      }
      plannedLabel.setAttribute('class', out.tone === 'over' ? 'fill-[#B91C1C] text-[10px] font-semibold tabular-nums' : 'fill-[#7D5E26] text-[10px] font-semibold tabular-nums');
      plannedLabel.setAttribute('visibility', 'visible');
    } else {
      plannedLine.setAttribute('visibility', 'hidden');
      plannedLabel.setAttribute('visibility', 'hidden');
    }

    openLabel.setAttribute('visibility', showOpen ? 'visible' : 'hidden');

    widthLabel.textContent = known ? 'Mặt tiền ' + format(input.width) + ' m' : 'Mặt tiền';
    widthLabel.setAttribute('y', (bottom + 20).toFixed(2));
    lengthLabel.textContent = known ? format(input.length) + ' m' : '';
    lengthLabel.setAttribute('transform', 'translate(' + (x - 12).toFixed(2) + ' ' + (y + h / 2).toFixed(2) + ') rotate(-90)');

    setText('md-plan-caption', known
      ? 'Mặt bằng lô ' + format(input.width) + ' × ' + format(input.length) + ' m theo tỷ lệ'
      : 'Lô ' + format(out.land) + ' m², hình dạng minh họa (chưa có kích thước)');
  }

  function announce(out) {
    clearTimeout(announceTimer);
    announceTimer = setTimeout(function () {
      var text = out
        ? 'Mật độ tối đa ' + rangeText(out.ref.low, out.ref.high, '%') + ', chiếm đất tối đa ' + rangeText(out.minArea, out.maxArea, ' mét vuông') + '.' + (out.hasFootprint ? ' ' + out.status : '')
        : '';
      setText('md-result-announce', text);
    }, 700);
  }

  function syncPresets(input) {
    for (var i = 0; i < presetButtons.length; i += 1) {
      var b = presetButtons[i];
      var on = input.mode === 'dims'
        && Number(b.getAttribute('data-preset-width')) === input.width
        && Number(b.getAttribute('data-preset-length')) === input.length;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    }
  }

  function update(strict) {
    var input = readInput(strict);
    syncPresets(input);
    if (!input.valid || !isFinite(input.land) || input.land <= 0) {
      renderEmpty();
      announce(null);
      return null;
    }
    var out = evaluate(input);
    renderResult(input, out);
    announce(out);
    return { input: input, out: out };
  }

  /* ---------------- URL sharing ---------------- */

  function buildShareUrl(input) {
    var params = new URLSearchParams();
    if (input.mode === 'dims') {
      params.set('rong', String(input.width));
      params.set('dai', String(input.length));
    } else {
      params.set('dien_tich_lo', String(input.land));
    }
    if (isFinite(input.footprint)) params.set('dien_tich_chiem_dat', String(input.footprint));
    if (input.existing) {
      params.set('khu_vuc_hien_huu', '1');
      if (isFinite(input.height)) params.set('chieu_cao', String(input.height));
    }
    return window.location.pathname + '?' + params.toString();
  }

  function replaceUrl(url) {
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', url);
    }
  }

  /* ---------------- events ---------------- */

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var state = update(true);
    if (!state) {
      var firstInvalid = form.querySelector('[aria-invalid="true"]');
      if (firstInvalid) firstInvalid.focus();
      return;
    }
    replaceUrl(buildShareUrl(state.input));
    var result = $('ket-qua-mat-do');
    if (result && window.matchMedia && !window.matchMedia('(min-width: 1024px)').matches) {
      var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      result.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    }
  });

  ['area', 'width', 'length', 'footprint', 'height'].forEach(function (key) {
    var input = fields[key];
    if (!input) return;
    input.addEventListener('input', function () { update(false); });
  });

  fields.existing.addEventListener('change', function () {
    heightGroup.hidden = !fields.existing.checked;
    update(false);
  });

  Array.prototype.forEach.call(modeRadios, function (radio) {
    radio.addEventListener('change', function () {
      // The radio is already checked here, so read the area with the mode that was active before the switch.
      var previousLand = NaN;
      if (activeMode === 'dims') {
        previousLand = readNumber(fields.width) * readNumber(fields.length);
      }
      setMode(radio.value);
      // Carry the computed area across when switching from dimensions to area entry.
      if (radio.value === 'area' && isFinite(previousLand) && fields.area.value.trim() === '') {
        fields.area.value = String(Math.round(previousLand * 100) / 100);
      }
      update(false);
    });
  });

  Array.prototype.forEach.call(presetButtons, function (button) {
    button.addEventListener('click', function () {
      setMode('dims');
      fields.width.value = button.getAttribute('data-preset-width');
      fields.length.value = button.getAttribute('data-preset-length');
      update(false);
    });
  });

  var resetButton = $('md-btn-reset');
  if (resetButton) {
    resetButton.addEventListener('click', function () {
      ['area', 'width', 'length', 'footprint', 'height'].forEach(function (key) {
        if (fields[key]) fields[key].value = '';
      });
      fields.existing.checked = false;
      heightGroup.hidden = true;
      update(false);
      replaceUrl(window.location.pathname);
      (currentMode() === 'dims' ? fields.width : fields.area).focus();
    });
  }

  var copyButton = $('md-btn-copy');
  if (copyButton) {
    copyButton.addEventListener('click', function () {
      var state = update(true);
      var label = copyButton.querySelector('[data-copy-label]');
      var original = label ? label.textContent : '';
      if (!state) {
        var firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) firstInvalid.focus();
        return;
      }
      var url = buildShareUrl(state.input);
      replaceUrl(url);
      var absolute = window.location.origin + url;
      function done(ok) {
        if (!label) return;
        label.textContent = ok ? 'Đã sao chép link' : 'Link đã cập nhật trên thanh địa chỉ';
        setTimeout(function () { label.textContent = original; }, 2200);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(absolute).then(function () { done(true); }, function () { done(false); });
      } else {
        done(false);
      }
    });
  }

  /* ---------------- init ---------------- */
  setMode(currentMode());
  heightGroup.hidden = !fields.existing.checked;
  update(false);
})();
