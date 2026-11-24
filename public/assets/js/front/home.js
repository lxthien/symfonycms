(function () {
  'use strict';

  // Floating utility dock, click-to-top, header & drawer are owned by shared nav.js

  // 1. Interactive Quiet Luxury Architectural Capabilities Showcase
  var serviceItems = document.querySelectorAll('[data-service-item]');
  var serviceTabs = document.querySelectorAll('[data-service-tab]');
  var servicePanels = document.querySelectorAll('[data-service-image]');

  function activateService(index) {
    serviceItems.forEach(function (item) {
      var active = item.getAttribute('data-service-item') === index;
      item.classList.toggle('bg-[#F7F9FB]', active);
      item.classList.toggle('bg-white', !active);
      item.classList.toggle('hover:bg-[#F7F9FB]/60', !active);

      var btn = item.querySelector('[data-service-tab]');
      if (btn) {
        btn.setAttribute('aria-expanded', active ? 'true' : 'false');
      }

      var num = item.querySelector('[data-service-num]');
      if (num) {
        num.classList.toggle('text-[#7D5E26]', active);
        num.classList.toggle('text-[#5A6B7F]', !active);
      }

      var arrow = item.querySelector('[data-service-arrow]');
      if (arrow) {
        arrow.classList.toggle('text-[#1E3A5F]', active);
        arrow.classList.toggle('text-[#94A3B8]', !active);
      }

      var detail = item.querySelector('[data-service-detail]');
      if (detail) {
        detail.classList.toggle('hidden', !active);
      }
    });

    servicePanels.forEach(function (panel) {
      var active = panel.getAttribute('data-service-image') === index;
      panel.classList.toggle('opacity-100', active);
      panel.classList.toggle('scale-100', active);
      panel.classList.toggle('z-10', active);
      panel.classList.toggle('opacity-0', !active);
      panel.classList.toggle('scale-[1.03]', !active);
      panel.classList.toggle('pointer-events-none', !active);
      panel.classList.toggle('z-0', !active);
    });
  }

  serviceTabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activateService(btn.getAttribute('data-service-tab'));
    });
  });

  // 5. Curated Project Portfolio Filter Tabs
  var projectFilterBtns = document.querySelectorAll('[data-project-filter]');
  var projectCards = document.querySelectorAll('[data-project-cat]');

  projectFilterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cat = btn.getAttribute('data-project-filter');
      projectFilterBtns.forEach(function (b) {
        var active = b === btn;
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
        b.classList.toggle('bg-[#0B1829]', active);
        b.classList.toggle('text-white', active);
        b.classList.toggle('border-[#0B1829]', active);
        b.classList.toggle('bg-white', !active);
        b.classList.toggle('text-[#526071]', !active);
        b.classList.toggle('border-[#E3E8EF]', !active);
      });
      projectCards.forEach(function (card) {
        var match = cat === 'all' || card.getAttribute('data-project-cat') === cat;
        card.classList.toggle('hidden', !match);
      });
    });
  });

  // 6. Interactive Floor-Area & Scale Estimator (Synced Sliders + Inputs)
  var widthRange = document.getElementById('est-width-range');
  var widthInput = document.getElementById('est-width-input');
  var lengthRange = document.getElementById('est-length-range');
  var lengthInput = document.getElementById('est-length-input');
  var floorBtns = document.querySelectorAll('[data-floor-btn]');
  var floorsHidden = document.getElementById('est-floors-hidden');
  var areaOutput = document.getElementById('est-area-output');
  var footprintOutput = document.getElementById('est-footprint-output');
  var selectedFloors = 3;

  function renderArea() {
    if (!widthInput || !lengthInput || !areaOutput) return;
    if (floorsHidden) floorsHidden.value = selectedFloors;
    var w = parseFloat(widthInput.value) || 0;
    var l = parseFloat(lengthInput.value) || 0;
    var footprint = Math.round(w * l * 10) / 10;
    var total = Math.round(footprint * selectedFloors * 10) / 10;
    areaOutput.textContent = total.toLocaleString('vi-VN', { maximumFractionDigits: 1 }) + ' m²';
    if (footprintOutput) {
      footprintOutput.textContent = footprint.toLocaleString('vi-VN', { maximumFractionDigits: 1 }) + ' m² / sàn × ' + selectedFloors + ' tầng';
    }
  }

  if (widthRange && widthInput) {
    widthRange.addEventListener('input', function () { widthInput.value = widthRange.value; renderArea(); });
    widthInput.addEventListener('input', function () { widthRange.value = Math.min(25, Math.max(3, parseFloat(widthInput.value) || 5)); renderArea(); });
  }
  if (lengthRange && lengthInput) {
    lengthRange.addEventListener('input', function () { lengthInput.value = lengthRange.value; renderArea(); });
    lengthInput.addEventListener('input', function () { lengthRange.value = Math.min(40, Math.max(6, parseFloat(lengthInput.value) || 20)); renderArea(); });
  }
  floorBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      selectedFloors = parseInt(btn.getAttribute('data-floor-btn'), 10) || 3;
      floorBtns.forEach(function (b) {
        var active = b === btn;
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
        b.classList.toggle('bg-white', active);
        b.classList.toggle('text-[#11233B]', active);
        b.classList.toggle('border-white', active);
        b.classList.toggle('bg-white/5', !active);
        b.classList.toggle('text-slate-200', !active);
        b.classList.toggle('border-white/20', !active);
      });
      renderArea();
    });
  });
  renderArea();

  // 7. Quiet Luxury Architectural Journal Category Tabs
  var journalTabs = document.querySelectorAll('[data-journal-tab]');
  var journalPanels = document.querySelectorAll('[data-journal-panel]');

  journalTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('data-journal-tab');
      journalTabs.forEach(function (t) {
        var active = t === tab;
        t.setAttribute('aria-selected', active ? 'true' : 'false');
        t.classList.toggle('bg-[#0B1829]', active);
        t.classList.toggle('border-[#0B1829]', active);
        t.classList.toggle('text-white', active);
        t.classList.toggle('bg-white', !active);
        t.classList.toggle('border-[#E3E8EF]', !active);
        t.classList.toggle('text-[#526071]', !active);
      });
      journalPanels.forEach(function (p) {
        p.classList.toggle('hidden', p.getAttribute('data-journal-panel') !== target);
      });
    });
  });
})();
