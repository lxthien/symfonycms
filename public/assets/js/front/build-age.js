(function () {
    'use strict';

    const MIN_BIRTH_YEAR = 1940;
    const MAX_BIRTH_YEAR = 2012;
    const MIN_BUILD_YEAR = 2024;
    const MAX_BUILD_YEAR = 2045;

    const CAN = ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'];
    const CHI = ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'];

    const NAP_AM = [
        { name: 'Hải Trung Kim', element: 'Kim' },
        { name: 'Lư Trung Hỏa', element: 'Hỏa' },
        { name: 'Đại Lâm Mộc', element: 'Mộc' },
        { name: 'Lộ Bàng Thổ', element: 'Thổ' },
        { name: 'Kiếm Phong Kim', element: 'Kim' },
        { name: 'Sơn Đầu Hỏa', element: 'Hỏa' },
        { name: 'Giản Hạ Thủy', element: 'Thủy' },
        { name: 'Thành Đầu Thổ', element: 'Thổ' },
        { name: 'Bạch Lạp Kim', element: 'Kim' },
        { name: 'Dương Liễu Mộc', element: 'Mộc' },
        { name: 'Tuyền Trung Thủy', element: 'Thủy' },
        { name: 'Ốc Thượng Thổ', element: 'Thổ' },
        { name: 'Tích Lịch Hỏa', element: 'Hỏa' },
        { name: 'Tùng Bách Mộc', element: 'Mộc' },
        { name: 'Trường Lưu Thủy', element: 'Thủy' },
        { name: 'Sa Trung Kim', element: 'Kim' },
        { name: 'Sơn Hạ Hỏa', element: 'Hỏa' },
        { name: 'Bình Địa Mộc', element: 'Mộc' },
        { name: 'Bích Thượng Thổ', element: 'Thổ' },
        { name: 'Kim Bạch Kim', element: 'Kim' },
        { name: 'Phú Đăng Hỏa', element: 'Hỏa' },
        { name: 'Thiên Hà Thủy', element: 'Thủy' },
        { name: 'Đại Trạch Thổ', element: 'Thổ' },
        { name: 'Thoa Xuyến Kim', element: 'Kim' },
        { name: 'Tang Đố Mộc', element: 'Mộc' },
        { name: 'Đại Khê Thủy', element: 'Thủy' },
        { name: 'Sa Trung Thổ', element: 'Thổ' },
        { name: 'Thiên Thượng Hỏa', element: 'Hỏa' },
        { name: 'Thạch Lựu Mộc', element: 'Mộc' },
        { name: 'Đại Hải Thủy', element: 'Thủy' },
    ];

    const KIM_LAU_TYPES = {
        1: {
            name: 'Kim Lâu Thân',
            summary: 'Phạm vào bản thân gia chủ, dễ gặp trắc trở về sức khỏe hoặc công việc khi khởi công.',
        },
        3: {
            name: 'Kim Lâu Thê',
            summary: 'Phạm vào người vợ (hoặc bạn đời), dễ ảnh hưởng sức khỏe và sự hòa thuận trong gia đình.',
        },
        6: {
            name: 'Kim Lâu Tử',
            summary: 'Phạm vào con cái, gia chủ thường tránh tự đứng tên động thổ trong năm này.',
        },
        8: {
            name: 'Kim Lâu Lục Súc',
            summary: 'Phạm vào tài sản, kinh tế gia đình (xưa là vật nuôi, nay hiểu là công việc làm ăn và tài chính).',
        },
    };

    const HOANG_OC_CUNG = [
        {
            name: 'Nhất Cát',
            isGood: true,
            summary: 'Cung tốt: xây dựng nhà ở gặp chốn an cư thuận lợi, mọi việc hanh thông.',
        },
        {
            name: 'Nhì Nghi',
            isGood: true,
            summary: 'Cung tốt: làm nhà hưng vượng, gia đạo ổn định và tích lũy tài lộc tốt.',
        },
        {
            name: 'Tam Địa Sát',
            isGood: false,
            summary: 'Cung xấu: làm nhà phạm cung này theo quan niệm dân gian dễ ảnh hưởng sức khỏe gia chủ.',
        },
        {
            name: 'Tứ Tấn Tài',
            isGood: true,
            summary: 'Cung tốt: làm nhà gặp phúc lộc, công việc thuận lợi và tài vận khởi sắc.',
        },
        {
            name: 'Ngũ Thọ Tử',
            isGood: false,
            summary: 'Cung xấu: làm nhà phạm cung này dễ phát sinh bất hòa hoặc bất ổn trong gia đạo.',
        },
        {
            name: 'Lục Hoang Ốc',
            isGood: false,
            summary: 'Cung xấu: làm nhà phạm cung này khó giữ vượng khí, cuộc sống dễ gặp trở ngại.',
        },
    ];

    const TAM_TAI_GROUPS = [
        { groupLabel: 'Thân – Tý – Thìn', birthChis: [8, 0, 4], tamTaiChis: [2, 3, 4], tamTaiLabel: 'Dần – Mão – Thìn' },
        { groupLabel: 'Tỵ – Dậu – Sửu', birthChis: [5, 9, 1], tamTaiChis: [11, 0, 1], tamTaiLabel: 'Hợi – Tý – Sửu' },
        { groupLabel: 'Dần – Ngọ – Tuất', birthChis: [2, 6, 10], tamTaiChis: [8, 9, 10], tamTaiLabel: 'Thân – Dậu – Tuất' },
        { groupLabel: 'Hợi – Mão – Mùi', birthChis: [11, 3, 7], tamTaiChis: [5, 6, 7], tamTaiLabel: 'Tỵ – Ngọ – Mùi' },
    ];

    function getYearInfo(year) {
        const canIndex = (((year + 6) % 10) + 10) % 10;
        const chiIndex = (((year + 8) % 12) + 12) % 12;
        const cycleIndex = (((year - 4) % 60) + 60) % 60;
        const napAm = NAP_AM[Math.floor(cycleIndex / 2)];
        return {
            year: year,
            canIndex: canIndex,
            chiIndex: chiIndex,
            can: CAN[canIndex],
            chi: CHI[chiIndex],
            canChi: CAN[canIndex] + ' ' + CHI[chiIndex],
            napAm: napAm.name,
            element: napAm.element,
        };
    }

    function checkKimLau(tuoiMu) {
        const remainder = tuoiMu % 9;
        const type = KIM_LAU_TYPES[remainder];
        if (type) {
            return {
                isViolated: true,
                label: 'Phạm ' + type.name,
                typeName: type.name,
                formula: tuoiMu + ' chia 9 dư ' + remainder,
                summary: type.summary,
            };
        }
        return {
            isViolated: false,
            label: 'Không phạm Kim Lâu',
            typeName: 'Không phạm',
            formula: tuoiMu + ' chia 9 dư ' + remainder,
            summary: 'Tuổi mụ chia 9 không rơi vào các số dư 1, 3, 6, 8 — đạt tiêu chí tốt về Kim Lâu.',
        };
    }

    function checkHoangOc(tuoiMu) {
        const safeAge = Math.max(10, tuoiMu);
        const tens = Math.floor(safeAge / 10);
        const ones = safeAge % 10;
        const cungIndex = ((tens - 1) + ones) % 6;
        const cung = HOANG_OC_CUNG[cungIndex];
        return {
            isViolated: !cung.isGood,
            cungName: cung.name,
            label: cung.isGood ? 'Không phạm (' + cung.name + ')' : 'Phạm ' + cung.name,
            formula: 'Tuổi mụ ' + tuoiMu + ' rơi vào cung ' + cung.name,
            summary: cung.summary,
        };
    }

    function checkTamTai(birthYear, buildYear) {
        const birthInfo = getYearInfo(birthYear);
        const buildInfo = getYearInfo(buildYear);
        let matched = TAM_TAI_GROUPS[0];
        for (let i = 0; i < TAM_TAI_GROUPS.length; i++) {
            if (TAM_TAI_GROUPS[i].birthChis.indexOf(birthInfo.chiIndex) !== -1) {
                matched = TAM_TAI_GROUPS[i];
                break;
            }
        }
        const pos = matched.tamTaiChis.indexOf(buildInfo.chiIndex);
        if (pos !== -1) {
            const labels = ['năm đầu (nhập hạn)', 'năm thứ hai (giữa hạn)', 'năm thứ ba (mãn hạn)'];
            const orderText = labels[pos];
            return {
                isViolated: true,
                label: 'Phạm Tam Tai (' + orderText + ')',
                formula: 'Tuổi ' + birthInfo.chi + ' thuộc nhóm ' + matched.groupLabel + ', gặp năm ' + buildInfo.chi + ' (' + matched.tamTaiLabel + ')',
                summary: 'Gia chủ tuổi ' + birthInfo.canChi + ' đang trong ' + orderText + ' của chu kỳ Tam Tai (' + matched.tamTaiLabel + '), nên thận trọng khi khởi công xây mới.',
            };
        }
        return {
            isViolated: false,
            label: 'Không phạm Tam Tai',
            formula: 'Tuổi ' + birthInfo.chi + ' (Tam Tai các năm ' + matched.tamTaiLabel + '), năm ' + buildInfo.chi + ' không trùng hạn',
            summary: 'Năm ' + buildYear + ' (' + buildInfo.canChi + ') không thuộc 3 năm Tam Tai (' + matched.tamTaiLabel + ') của gia chủ tuổi ' + birthInfo.chi + '.',
        };
    }

    function findNextGoodYears(birthYear, fromYear, limit) {
        const results = [];
        const maxScan = Math.min(MAX_BUILD_YEAR + 15, fromYear + 20);
        for (let y = fromYear; y <= maxScan && results.length < limit; y++) {
            const tuoiMu = y - birthYear + 1;
            if (tuoiMu < 18) continue;
            const kl = checkKimLau(tuoiMu);
            const ho = checkHoangOc(tuoiMu);
            const tt = checkTamTai(birthYear, y);
            if (!kl.isViolated && !ho.isViolated && !tt.isViolated) {
                const info = getYearInfo(y);
                results.push({
                    year: y,
                    canChi: info.canChi,
                    tuoiMu: tuoiMu,
                    hoangOcCung: ho.cungName,
                    isCurrentSelection: y === fromYear,
                });
            }
        }
        return results;
    }

    function findGoodBirthYearsForBuildYear(buildYear) {
        const results = [];
        const startBirth = Math.max(MIN_BIRTH_YEAR, buildYear - 70 + 1);
        const endBirth = Math.min(MAX_BIRTH_YEAR, buildYear - 25 + 1);
        for (let b = startBirth; b <= endBirth; b++) {
            const tuoiMu = buildYear - b + 1;
            const kl = checkKimLau(tuoiMu);
            const ho = checkHoangOc(tuoiMu);
            const tt = checkTamTai(b, buildYear);
            if (!kl.isViolated && !ho.isViolated && !tt.isViolated) {
                const info = getYearInfo(b);
                results.push({
                    birthYear: b,
                    canChi: info.canChi,
                    napAm: info.napAm,
                    element: info.element,
                    tuoiMu: tuoiMu,
                    hoangOcCung: ho.cungName,
                });
            }
        }
        return results;
    }

    function evaluate(birthYear, buildYear) {
        const birthInfo = getYearInfo(birthYear);
        const buildInfo = getYearInfo(buildYear);
        const tuoiMu = buildYear - birthYear + 1;
        const kl = checkKimLau(tuoiMu);
        const ho = checkHoangOc(tuoiMu);
        const tt = checkTamTai(birthYear, buildYear);

        const violatedNames = [];
        if (kl.isViolated) violatedNames.push(kl.typeName);
        if (ho.isViolated) violatedNames.push('Hoang Ốc (' + ho.cungName + ')');
        if (tt.isViolated) violatedNames.push('Tam Tai');

        let status = 'good';
        let badge = 'Tuổi đẹp để khởi công';
        let headline = 'Gia chủ ' + birthInfo.canChi + ' (' + birthYear + ') rất thuận lợi xây nhà năm ' + buildYear + ' (' + buildInfo.canChi + ')';
        let advice = 'Không phạm cả 3 đại hạn Kim Lâu, Hoang Ốc và Tam Tai. Gia chủ có thể trực tiếp đứng tên làm lễ động thổ, đổ mái và nhập trạch trong năm này mà không cần mượn tuổi.';

        if (violatedNames.length > 0 && !kl.isViolated && !ho.isViolated && tt.isViolated) {
            status = 'caution';
            badge = 'Phạm Tam Tai — Nên cân nhắc';
            headline = 'Gia chủ ' + birthInfo.canChi + ' (' + birthYear + ') không phạm Kim Lâu & Hoang Ốc nhưng phạm Tam Tai năm ' + buildYear;
            advice = 'Hai yếu tố trọng tâm khi dựng nhà là Kim Lâu và Hoang Ốc đều tốt, tuy nhiên vẫn vướng hạn Tam Tai. Để an tâm trọn vẹn khi khởi công, gia chủ có thể mượn tuổi người thân hợp năm ' + buildYear + ' hoặc chọn năm đẹp gần nhất bên dưới.';
        } else if (violatedNames.length > 0) {
            status = 'bad';
            badge = 'Phạm ' + violatedNames.length + '/3 đại hạn — Nên mượn tuổi';
            headline = 'Gia chủ ' + birthInfo.canChi + ' (' + birthYear + ') chưa hợp tự đứng tên xây nhà năm ' + buildYear + ' (' + buildInfo.canChi + ')';
            advice = 'Năm ' + buildYear + ' (' + buildInfo.canChi + ') phạm ' + violatedNames.join(', ') + '. Nếu vẫn cần khởi công trong năm nay để ổn định chỗ ở hoặc kịp kế hoạch tài chính, giải pháp phổ biến là mượn tuổi người hợp năm ' + buildYear + ' đứng tên động thổ, hoặc dời sang năm đẹp gần nhất.';
        }

        return {
            birthYear: birthYear,
            buildYear: buildYear,
            tuoiMu: tuoiMu,
            birthInfo: birthInfo,
            buildInfo: buildInfo,
            kimLau: kl,
            hoangOc: ho,
            tamTai: tt,
            isGood: violatedNames.length === 0,
            verdict: { status: status, badge: badge, headline: headline, advice: advice },
            nextGoodYears: findNextGoodYears(birthYear, buildYear, 6),
            goodBirthYears: findGoodBirthYearsForBuildYear(buildYear),
        };
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function init() {
        const form = document.getElementById('md-build-age-form');
        const birthSelect = document.getElementById('md-birth-year');
        const buildSelect = document.getElementById('md-build-year');
        if (!form || !birthSelect || !buildSelect) return;

        const elBanner = document.getElementById('md-verdict-banner');
        const elBadge = document.getElementById('md-verdict-badge');
        const elVerdictMeta = document.getElementById('md-verdict-meta');
        const elHeadline = document.getElementById('md-verdict-headline');
        const elAdvice = document.getElementById('md-verdict-advice');

        const elMetaBirth = document.getElementById('md-meta-birth');
        const elMetaNapAm = document.getElementById('md-meta-napam');
        const elMetaBuild = document.getElementById('md-meta-build');
        const elMetaTuoiMu = document.getElementById('md-meta-tuoimu');

        const elKlFormula = document.getElementById('md-kl-formula');
        const elKlSummary = document.getElementById('md-kl-summary');
        const elKlBadge = document.getElementById('md-kl-badge');

        const elHoFormula = document.getElementById('md-ho-formula');
        const elHoSummary = document.getElementById('md-ho-summary');
        const elHoBadge = document.getElementById('md-ho-badge');

        const elTtFormula = document.getElementById('md-tt-formula');
        const elTtSummary = document.getElementById('md-tt-summary');
        const elTtBadge = document.getElementById('md-tt-badge');

        const elNextTitle = document.getElementById('md-next-years-title');
        const elNextFrom = document.getElementById('md-next-years-from');
        const elNextGrid = document.getElementById('md-next-years-grid');

        const elGoodTitle = document.getElementById('md-good-ages-title');
        const elGoodDesc = document.getElementById('md-good-ages-desc');
        const elGoodTbody = document.getElementById('md-good-ages-tbody');

        const copyBtn = document.getElementById('md-copy-link-btn');
        const copyLabel = document.getElementById('md-copy-link-label');
        const printBtn = document.getElementById('md-print-btn');

        const BANNER_STYLES = {
            good: 'border-b border-[#A7F3D0] bg-[#ECFDF5] p-6 sm:p-7',
            caution: 'border-b border-[#FDE68A] bg-[#FFFBEB] p-6 sm:p-7',
            bad: 'border-b border-[#FECACA] bg-[#FEF2F2] p-6 sm:p-7',
        };
        const BADGE_STYLES = {
            good: 'inline-flex items-center gap-1.5 rounded-[2px] px-2.5 py-1 text-xs font-semibold bg-[#0F5132] text-white',
            caution: 'inline-flex items-center gap-1.5 rounded-[2px] px-2.5 py-1 text-xs font-semibold bg-[#92400E] text-white',
            bad: 'inline-flex items-center gap-1.5 rounded-[2px] px-2.5 py-1 text-xs font-semibold bg-[#991B1B] text-white',
        };
        const CRIT_GOOD = 'inline-flex items-center gap-1.5 rounded-[2px] border px-2.5 py-1 text-xs font-semibold border-[#A7F3D0] bg-[#ECFDF5] text-[#0F5132]';
        const CRIT_BAD = 'inline-flex items-center gap-1.5 rounded-[2px] border px-2.5 py-1 text-xs font-semibold border-[#FECACA] bg-[#FEF2F2] text-[#7F1D1D]';
        const CRIT_WARN = 'inline-flex items-center gap-1.5 rounded-[2px] border px-2.5 py-1 text-xs font-semibold border-[#FDE68A] bg-[#FFFBEB] text-[#7C2D12]';

        function render(pushUrl) {
            let birthYear = parseInt(birthSelect.value, 10) || 1988;
            let buildYear = parseInt(buildSelect.value, 10) || 2027;

            if (buildYear - birthYear + 1 < 18) {
                birthYear = Math.max(MIN_BIRTH_YEAR, buildYear - 30);
                birthSelect.value = String(birthYear);
            }

            const ev = evaluate(birthYear, buildYear);

            if (elBanner) elBanner.className = BANNER_STYLES[ev.verdict.status];
            if (elBadge) {
                elBadge.className = BADGE_STYLES[ev.verdict.status];
                elBadge.textContent = ev.verdict.badge;
            }
            if (elVerdictMeta) elVerdictMeta.textContent = 'Tuổi mụ: ' + ev.tuoiMu + ' tuổi · Năm ' + ev.buildYear + ' (' + ev.buildInfo.canChi + ')';
            if (elHeadline) elHeadline.textContent = ev.verdict.headline;
            if (elAdvice) elAdvice.textContent = ev.verdict.advice;

            if (elMetaBirth) elMetaBirth.textContent = ev.birthYear + ' · ' + ev.birthInfo.canChi;
            if (elMetaNapAm) elMetaNapAm.textContent = ev.birthInfo.napAm;
            if (elMetaBuild) elMetaBuild.textContent = ev.buildYear + ' · ' + ev.buildInfo.canChi;
            if (elMetaTuoiMu) elMetaTuoiMu.textContent = ev.tuoiMu + ' tuổi';

            if (elKlFormula) elKlFormula.textContent = '(' + ev.kimLau.formula + ')';
            if (elKlSummary) elKlSummary.textContent = ev.kimLau.summary;
            if (elKlBadge) {
                elKlBadge.className = ev.kimLau.isViolated ? CRIT_BAD : CRIT_GOOD;
                elKlBadge.textContent = ev.kimLau.label;
            }

            if (elHoFormula) elHoFormula.textContent = '(' + ev.hoangOc.formula + ')';
            if (elHoSummary) elHoSummary.textContent = ev.hoangOc.summary;
            if (elHoBadge) {
                elHoBadge.className = ev.hoangOc.isViolated ? CRIT_BAD : CRIT_GOOD;
                elHoBadge.textContent = ev.hoangOc.label;
            }

            if (elTtFormula) elTtFormula.textContent = '(' + ev.tamTai.formula + ')';
            if (elTtSummary) elTtSummary.textContent = ev.tamTai.summary;
            if (elTtBadge) {
                elTtBadge.className = ev.tamTai.isViolated ? CRIT_WARN : CRIT_GOOD;
                elTtBadge.textContent = ev.tamTai.label;
            }

            if (elNextTitle) {
                elNextTitle.textContent = 'Các năm đẹp gần nhất cho gia chủ ' + ev.birthInfo.canChi + ' (' + ev.birthYear + ')';
            }
            if (elNextFrom) elNextFrom.textContent = String(ev.buildYear);

            if (elNextGrid) {
                if (!ev.nextGoodYears.length) {
                    elNextGrid.innerHTML = '<p class="col-span-full text-sm text-[#526071]">Không tìm thấy năm phù hợp trong khoảng tra cứu này.</p>';
                } else {
                    elNextGrid.innerHTML = ev.nextGoodYears.map(function (item) {
                        const active = item.isCurrentSelection;
                        const btnCls = active
                            ? 'flex cursor-pointer flex-col items-start rounded-[3px] border px-4 py-3 text-left transition-colors border-[#1E3A5F] bg-[#1E3A5F] text-white'
                            : 'flex cursor-pointer flex-col items-start rounded-[3px] border px-4 py-3 text-left transition-colors border-[#DDE4EE] bg-[#F7F9FB] text-[#0E1724] hover:border-[#1E3A5F] hover:bg-white';
                        const yearCls = active ? 'text-base font-semibold tabular-nums text-white' : 'text-base font-semibold tabular-nums text-[#1E3A5F]';
                        const subCls = active ? 'mt-0.5 text-xs font-medium text-[#EADBC0]' : 'mt-0.5 text-xs font-medium text-[#334155]';
                        const hoCls = active ? 'mt-1 text-xs text-[#C8D6E7]' : 'mt-1 text-xs text-[#526071]';
                        return (
                            '<button type="button" data-pick-build-year="' + item.year + '" class="' + btnCls + '">' +
                                '<span class="' + yearCls + '">Năm ' + item.year + '</span>' +
                                '<span class="' + subCls + '">' + escapeHtml(item.canChi) + ' · ' + item.tuoiMu + ' tuổi mụ</span>' +
                                '<span class="' + hoCls + '">Hoang Ốc: ' + escapeHtml(item.hoangOcCung) + '</span>' +
                            '</button>'
                        );
                    }).join('');
                }
            }

            if (elGoodTitle) {
                elGoodTitle.textContent = ev.isGood
                    ? 'Các tuổi đẹp cùng thuận lợi xây nhà năm ' + ev.buildYear + ' (' + ev.buildInfo.canChi + ')'
                    : 'Danh sách tuổi đẹp để mượn tuổi làm nhà năm ' + ev.buildYear + ' (' + ev.buildInfo.canChi + ')';
            }
            if (elGoodDesc) {
                elGoodDesc.textContent = 'Các năm sinh từ 25 đến 70 tuổi mụ không phạm cả 3 hạn Kim Lâu, Hoang Ốc và Tam Tai trong năm ' + ev.buildYear + '. Bấm vào một năm sinh bất kỳ để xem luận giải chi tiết.';
            }
            if (elGoodTbody) {
                const baseUrl = form.getAttribute('data-base-url') || window.location.pathname;
                elGoodTbody.innerHTML = ev.goodBirthYears.map(function (row) {
                    const isCurrent = row.birthYear === ev.birthYear;
                    const trCls = isCurrent ? 'transition-colors bg-[#EFF6FF]' : 'transition-colors hover:bg-[#F7F9FB]';
                    const rowHref = baseUrl + '?nam_sinh=' + encodeURIComponent(row.birthYear) + '&nam_xay=' + encodeURIComponent(ev.buildYear);
                    return (
                        '<tr class="' + trCls + '">' +
                            '<td class="px-5 py-3 font-semibold tabular-nums text-[#1E3A5F]">' +
                                '<a href="' + escapeHtml(rowHref) + '" rel="nofollow" data-pick-birth-year="' + row.birthYear + '" class="inline-block underline decoration-[#CBD5E1] underline-offset-4 transition-colors hover:text-[#0B1829] hover:decoration-[#1E3A5F]">' +
                                    row.birthYear +
                                '</a>' +
                            '</td>' +
                            '<td class="px-5 py-3 font-medium text-[#0E1724]">' + escapeHtml(row.canChi) + '</td>' +
                            '<td class="px-5 py-3 text-[#334155]">' + escapeHtml(row.napAm) + ' (' + escapeHtml(row.element) + ')</td>' +
                            '<td class="px-5 py-3 text-right tabular-nums font-medium text-[#0E1724]">' + row.tuoiMu + '</td>' +
                            '<td class="px-5 py-3">' +
                                '<span class="inline-flex rounded-[2px] border border-[#A7F3D0] bg-[#ECFDF5] px-2 py-0.5 text-xs font-medium text-[#0F5132]">' +
                                    escapeHtml(row.hoangOcCung) +
                                '</span>' +
                            '</td>' +
                        '</tr>'
                    );
                }).join('');
            }

            if (pushUrl && window.history && window.history.replaceState) {
                const baseUrl = form.getAttribute('data-base-url') || window.location.pathname;
                const nextUrl = baseUrl + '?nam_sinh=' + encodeURIComponent(birthYear) + '&nam_xay=' + encodeURIComponent(buildYear);
                window.history.replaceState(null, '', nextUrl);
            }
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            render(true);
            const banner = document.getElementById('md-verdict-banner');
            if (banner && window.innerWidth < 1024) {
                banner.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });

        birthSelect.addEventListener('change', function () {
            render(true);
        });

        buildSelect.addEventListener('change', function () {
            render(true);
        });

        document.addEventListener('click', function (e) {
            const pickBuild = e.target.closest('[data-pick-build-year]');
            if (pickBuild) {
                const y = parseInt(pickBuild.getAttribute('data-pick-build-year'), 10);
                if (y >= MIN_BUILD_YEAR && y <= MAX_BUILD_YEAR) {
                    buildSelect.value = String(y);
                    render(true);
                    const banner = document.getElementById('md-verdict-banner');
                    if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return;
            }

            const pickBirth = e.target.closest('[data-pick-birth-year]');
            if (pickBirth) {
                e.preventDefault();
                const b = parseInt(pickBirth.getAttribute('data-pick-birth-year'), 10);
                if (b >= MIN_BIRTH_YEAR && b <= MAX_BIRTH_YEAR) {
                    birthSelect.value = String(b);
                    render(true);
                    const banner = document.getElementById('md-verdict-banner');
                    if (banner) banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }
        });

        if (copyBtn) {
            let copyTimer = null;
            copyBtn.addEventListener('click', function () {
                const baseUrl = form.getAttribute('data-base-url') || window.location.pathname;
                const shareUrl = window.location.origin + baseUrl + '?nam_sinh=' + encodeURIComponent(birthSelect.value) + '&nam_xay=' + encodeURIComponent(buildSelect.value);

                const showCopied = function () {
                    if (copyLabel) copyLabel.textContent = 'Đã sao chép';
                    clearTimeout(copyTimer);
                    copyTimer = setTimeout(function () {
                        if (copyLabel) copyLabel.textContent = 'Sao chép link';
                    }, 2200);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(shareUrl).then(showCopied).catch(showCopied);
                } else {
                    const tmp = document.createElement('input');
                    tmp.value = shareUrl;
                    document.body.appendChild(tmp);
                    tmp.select();
                    try { document.execCommand('copy'); } catch (err) {}
                    document.body.removeChild(tmp);
                    showCopied();
                }
            });
        }

        if (printBtn) {
            printBtn.addEventListener('click', function () {
                window.print();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
