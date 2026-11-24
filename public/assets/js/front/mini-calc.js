(function () {
  'use strict';

  var form = document.getElementById('md-mini-calc-form');
  if (!form) return;

  // Same 2026 Minh Duy reference rates & coefficients as /chi-phi-xay-dung
  var unitPrices = {
    1: { 1: { 1: 3500000, 2: 3800000, 3: 4200000 }, 2: { 1: 5400000, 2: 6200000, 3: 7400000 } },
    2: { 1: { 1: 4000000, 2: 4400000, 3: 4800000 }, 2: { 1: 6200000, 2: 7200000, 3: 8500000 } },
    3: { 1: { 1: 3300000, 2: 3500000, 3: 3700000 }, 2: { 1: 4600000, 2: 5200000, 3: 5900000 } }
  };
  var mongCoef = { 1: 0.55, 2: 0.45, 3: 0.30 };
  var maiCoef = { 1: 0.30, 2: 0.45, 3: 0.70, 4: 1.00 };

  var fNha = document.getElementById('mc-nha');
  var fGoi = document.getElementById('mc-goi');
  var fMuc = document.getElementById('mc-muc');
  var fR = document.getElementById('mc-r');
  var fD = document.getElementById('mc-d');
  var fTang = document.getElementById('mc-tang');
  var fMong = document.getElementById('mc-mong');
  var fMai = document.getElementById('mc-mai');

  var outArea = document.getElementById('mc-out-area');
  var outCost = document.getElementById('mc-out-cost');
  var outUnit = document.getElementById('mc-out-unit');

  function update() {
    var nha = parseInt(fNha ? fNha.value : '1', 10) || 1;
    var goi = parseInt(fGoi ? fGoi.value : '1', 10) || 1;
    var muc = parseInt(fMuc ? fMuc.value : '1', 10) || 1;
    var r = Math.max(0, parseFloat(fR ? fR.value : '0') || 0);
    var d = Math.max(0, parseFloat(fD ? fD.value : '0') || 0);
    var tang = Math.max(1, parseInt(fTang ? fTang.value : '1', 10) || 1);
    var mong = parseInt(fMong ? fMong.value : '2', 10) || 2;
    var mai = parseInt(fMai ? fMai.value : '2', 10) || 2;

    var floorArea = r * d;
    var totalArea = floorArea > 0
      ? Math.round((floorArea * tang + floorArea * (mongCoef[mong] || 0.45) + floorArea * (maiCoef[mai] || 0.45)) * 100) / 100
      : 0;

    var unit = (unitPrices[nha] && unitPrices[nha][goi] && unitPrices[nha][goi][muc]) || 3500000;
    var totalCost = Math.round(totalArea * unit);

    if (outArea) outArea.textContent = totalArea.toLocaleString('vi-VN', { maximumFractionDigits: 1 }) + ' m²';
    if (outCost) outCost.textContent = totalCost.toLocaleString('vi-VN') + ' đ';
    if (outUnit) outUnit.textContent = unit.toLocaleString('vi-VN') + ' đ/m²';
  }

  if (fNha) {
    fNha.addEventListener('change', function () {
      if (parseInt(fNha.value, 10) === 3 && fTang) {
        fTang.value = '1';
      } else if (fTang && parseInt(fTang.value, 10) === 1) {
        fTang.value = '3';
      }
      update();
    });
  }

  [fGoi, fMuc, fR, fD, fTang, fMong, fMai].forEach(function (el) {
    if (!el) return;
    el.addEventListener('input', update);
    el.addEventListener('change', update);
  });

  update();
})();
