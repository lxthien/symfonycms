<?php

namespace App\Service;

class BuildAgeCalculator
{
    public const MIN_BIRTH_YEAR = 1940;
    public const MAX_BIRTH_YEAR = 2012;
    public const MIN_BUILD_YEAR = 2024;
    public const MAX_BUILD_YEAR = 2045;

    private const CAN = [
        'Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý',
    ];

    private const CHI = [
        'Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi',
    ];

    private const ZODIAC_ANIMALS = [
        'Chuột', 'Trâu', 'Hổ', 'Mèo', 'Rồng', 'Rắn', 'Ngựa', 'Dê', 'Khỉ', 'Gà', 'Chó', 'Lợn',
    ];

    /**
     * 30 cặp Ngũ Hành Nạp Âm theo chu kỳ Lục Thập Hoa Giáp (0 = Giáp Tý / Ất Sửu).
     */
    private const NAP_AM = [
        ['name' => 'Hải Trung Kim', 'element' => 'Kim'],
        ['name' => 'Lư Trung Hỏa', 'element' => 'Hỏa'],
        ['name' => 'Đại Lâm Mộc', 'element' => 'Mộc'],
        ['name' => 'Lộ Bàng Thổ', 'element' => 'Thổ'],
        ['name' => 'Kiếm Phong Kim', 'element' => 'Kim'],
        ['name' => 'Sơn Đầu Hỏa', 'element' => 'Hỏa'],
        ['name' => 'Giản Hạ Thủy', 'element' => 'Thủy'],
        ['name' => 'Thành Đầu Thổ', 'element' => 'Thổ'],
        ['name' => 'Bạch Lạp Kim', 'element' => 'Kim'],
        ['name' => 'Dương Liễu Mộc', 'element' => 'Mộc'],
        ['name' => 'Tuyền Trung Thủy', 'element' => 'Thủy'],
        ['name' => 'Ốc Thượng Thổ', 'element' => 'Thổ'],
        ['name' => 'Tích Lịch Hỏa', 'element' => 'Hỏa'],
        ['name' => 'Tùng Bách Mộc', 'element' => 'Mộc'],
        ['name' => 'Trường Lưu Thủy', 'element' => 'Thủy'],
        ['name' => 'Sa Trung Kim', 'element' => 'Kim'],
        ['name' => 'Sơn Hạ Hỏa', 'element' => 'Hỏa'],
        ['name' => 'Bình Địa Mộc', 'element' => 'Mộc'],
        ['name' => 'Bích Thượng Thổ', 'element' => 'Thổ'],
        ['name' => 'Kim Bạch Kim', 'element' => 'Kim'],
        ['name' => 'Phú Đăng Hỏa', 'element' => 'Hỏa'],
        ['name' => 'Thiên Hà Thủy', 'element' => 'Thủy'],
        ['name' => 'Đại Trạch Thổ', 'element' => 'Thổ'],
        ['name' => 'Thoa Xuyến Kim', 'element' => 'Kim'],
        ['name' => 'Tang Đố Mộc', 'element' => 'Mộc'],
        ['name' => 'Đại Khê Thủy', 'element' => 'Thủy'],
        ['name' => 'Sa Trung Thổ', 'element' => 'Thổ'],
        ['name' => 'Thiên Thượng Hỏa', 'element' => 'Hỏa'],
        ['name' => 'Thạch Lựu Mộc', 'element' => 'Mộc'],
        ['name' => 'Đại Hải Thủy', 'element' => 'Thủy'],
    ];

    private const KIM_LAU_TYPES = [
        1 => [
            'name' => 'Kim Lâu Thân',
            'summary' => 'Phạm vào bản thân gia chủ, dễ gặp trắc trở về sức khỏe hoặc công việc khi khởi công.',
        ],
        3 => [
            'name' => 'Kim Lâu Thê',
            'summary' => 'Phạm vào người vợ (hoặc bạn đời), dễ ảnh hưởng sức khỏe và sự hòa thuận trong gia đình.',
        ],
        6 => [
            'name' => 'Kim Lâu Tử',
            'summary' => 'Phạm vào con cái, gia chủ thường tránh tự đứng tên động thổ trong năm này.',
        ],
        8 => [
            'name' => 'Kim Lâu Lục Súc',
            'summary' => 'Phạm vào tài sản, kinh tế gia đình (xưa là vật nuôi, nay hiểu là công việc làm ăn và tài chính).',
        ],
    ];

    private const HOANG_OC_CUNG = [
        0 => [
            'name' => 'Nhất Cát',
            'isGood' => true,
            'summary' => 'Cung tốt: xây dựng nhà ở gặp chốn an cư thuận lợi, mọi việc hanh thông.',
        ],
        1 => [
            'name' => 'Nhì Nghi',
            'isGood' => true,
            'summary' => 'Cung tốt: làm nhà hưng vượng, gia đạo ổn định và tích lũy tài lộc tốt.',
        ],
        2 => [
            'name' => 'Tam Địa Sát',
            'isGood' => false,
            'summary' => 'Cung xấu: làm nhà phạm cung này theo quan niệm dân gian dễ ảnh hưởng sức khỏe gia chủ.',
        ],
        3 => [
            'name' => 'Tứ Tấn Tài',
            'isGood' => true,
            'summary' => 'Cung tốt: làm nhà gặp phúc lộc, công việc thuận lợi và tài vận khởi sắc.',
        ],
        4 => [
            'name' => 'Ngũ Thọ Tử',
            'isGood' => false,
            'summary' => 'Cung xấu: làm nhà phạm cung này dễ phát sinh bất hòa hoặc bất ổn trong gia đạo.',
        ],
        5 => [
            'name' => 'Lục Hoang Ốc',
            'isGood' => false,
            'summary' => 'Cung xấu: làm nhà phạm cung này khó giữ vượng khí, cuộc sống dễ gặp trở ngại.',
        ],
    ];

    /**
     * Nhóm Tam Hợp (chi index) => 3 năm Tam Tai (chi index theo thứ tự năm đầu, giữa, cuối).
     */
    private const TAM_TAI_GROUPS = [
        [
            'groupLabel' => 'Thân – Tý – Thìn',
            'birthChis' => [8, 0, 4],
            'tamTaiChis' => [2, 3, 4],
            'tamTaiLabel' => 'Dần – Mão – Thìn',
        ],
        [
            'groupLabel' => 'Tỵ – Dậu – Sửu',
            'birthChis' => [5, 9, 1],
            'tamTaiChis' => [11, 0, 1],
            'tamTaiLabel' => 'Hợi – Tý – Sửu',
        ],
        [
            'groupLabel' => 'Dần – Ngọ – Tuất',
            'birthChis' => [2, 6, 10],
            'tamTaiChis' => [8, 9, 10],
            'tamTaiLabel' => 'Thân – Dậu – Tuất',
        ],
        [
            'groupLabel' => 'Hợi – Mão – Mùi',
            'birthChis' => [11, 3, 7],
            'tamTaiChis' => [5, 6, 7],
            'tamTaiLabel' => 'Tỵ – Ngọ – Mùi',
        ],
    ];

    public function getYearInfo(int $year): array
    {
        $canIndex = (($year + 6) % 10 + 10) % 10;
        $chiIndex = (($year + 8) % 12 + 12) % 12;
        $cycleIndex = (($year - 4) % 60 + 60) % 60;
        $napAm = self::NAP_AM[intdiv($cycleIndex, 2)];

        return [
            'year' => $year,
            'canIndex' => $canIndex,
            'chiIndex' => $chiIndex,
            'can' => self::CAN[$canIndex],
            'chi' => self::CHI[$chiIndex],
            'canChi' => self::CAN[$canIndex] . ' ' . self::CHI[$chiIndex],
            'animal' => self::ZODIAC_ANIMALS[$chiIndex],
            'napAm' => $napAm['name'],
            'element' => $napAm['element'],
        ];
    }

    public function checkKimLau(int $tuoiMu): array
    {
        $remainder = $tuoiMu % 9;
        $isViolated = isset(self::KIM_LAU_TYPES[$remainder]);

        if ($isViolated) {
            $type = self::KIM_LAU_TYPES[$remainder];

            return [
                'isViolated' => true,
                'remainder' => $remainder,
                'label' => 'Phạm ' . $type['name'],
                'typeName' => $type['name'],
                'formula' => sprintf('%d chia 9 dư %d', $tuoiMu, $remainder),
                'summary' => $type['summary'],
            ];
        }

        return [
            'isViolated' => false,
            'remainder' => $remainder,
            'label' => 'Không phạm Kim Lâu',
            'typeName' => 'Không phạm',
            'formula' => sprintf('%d chia 9 dư %d', $tuoiMu, $remainder),
            'summary' => 'Tuổi mụ chia 9 không rơi vào các số dư 1, 3, 6, 8 — đạt tiêu chí tốt về Kim Lâu.',
        ];
    }

    public function checkHoangOc(int $tuoiMu): array
    {
        $safeAge = max(10, $tuoiMu);
        $tens = intdiv($safeAge, 10);
        $ones = $safeAge % 10;
        $cungIndex = (($tens - 1) + $ones) % 6;
        $cung = self::HOANG_OC_CUNG[$cungIndex];

        return [
            'isViolated' => !$cung['isGood'],
            'cungIndex' => $cungIndex,
            'cungName' => $cung['name'],
            'label' => $cung['isGood']
                ? 'Không phạm (' . $cung['name'] . ')'
                : 'Phạm ' . $cung['name'],
            'formula' => sprintf('Tuổi mụ %d rơi vào cung %s', $tuoiMu, $cung['name']),
            'summary' => $cung['summary'],
        ];
    }

    public function checkTamTai(int $birthYear, int $buildYear): array
    {
        $birthInfo = $this->getYearInfo($birthYear);
        $buildInfo = $this->getYearInfo($buildYear);

        $matchedGroup = self::TAM_TAI_GROUPS[0];
        foreach (self::TAM_TAI_GROUPS as $group) {
            if (in_array($birthInfo['chiIndex'], $group['birthChis'], true)) {
                $matchedGroup = $group;
                break;
            }
        }

        $tamTaiPos = array_search($buildInfo['chiIndex'], $matchedGroup['tamTaiChis'], true);
        $isViolated = $tamTaiPos !== false;

        if ($isViolated) {
            $yearOrderLabels = ['năm đầu (nhập hạn)', 'năm thứ hai (giữa hạn)', 'năm thứ ba (mãn hạn)'];
            $orderText = $yearOrderLabels[$tamTaiPos];

            return [
                'isViolated' => true,
                'groupLabel' => $matchedGroup['groupLabel'],
                'tamTaiLabel' => $matchedGroup['tamTaiLabel'],
                'yearOrder' => $tamTaiPos + 1,
                'label' => 'Phạm Tam Tai (' . $orderText . ')',
                'formula' => sprintf(
                    'Tuổi %s thuộc nhóm %s, gặp năm %s (%s)',
                    $birthInfo['chi'],
                    $matchedGroup['groupLabel'],
                    $buildInfo['chi'],
                    $matchedGroup['tamTaiLabel']
                ),
                'summary' => sprintf(
                    'Gia chủ tuổi %s đang trong %s của chu kỳ Tam Tai (%s), nên thận trọng khi khởi công xây mới.',
                    $birthInfo['canChi'],
                    $orderText,
                    $matchedGroup['tamTaiLabel']
                ),
            ];
        }

        return [
            'isViolated' => false,
            'groupLabel' => $matchedGroup['groupLabel'],
            'tamTaiLabel' => $matchedGroup['tamTaiLabel'],
            'yearOrder' => 0,
            'label' => 'Không phạm Tam Tai',
            'formula' => sprintf(
                'Tuổi %s (Tam Tai các năm %s), năm %s không trùng hạn',
                $birthInfo['chi'],
                $matchedGroup['tamTaiLabel'],
                $buildInfo['chi']
            ),
            'summary' => sprintf(
                'Năm %d (%s) không thuộc 3 năm Tam Tai (%s) của gia chủ tuổi %s.',
                $buildYear,
                $buildInfo['canChi'],
                $matchedGroup['tamTaiLabel'],
                $birthInfo['chi']
            ),
        ];
    }

    public function evaluate(int $birthYear, int $buildYear): array
    {
        $birthInfo = $this->getYearInfo($birthYear);
        $buildInfo = $this->getYearInfo($buildYear);
        $tuoiMu = $buildYear - $birthYear + 1;

        $kimLau = $this->checkKimLau($tuoiMu);
        $hoangOc = $this->checkHoangOc($tuoiMu);
        $tamTai = $this->checkTamTai($birthYear, $buildYear);

        $violatedNames = [];
        if ($kimLau['isViolated']) {
            $violatedNames[] = $kimLau['typeName'];
        }
        if ($hoangOc['isViolated']) {
            $violatedNames[] = 'Hoang Ốc (' . $hoangOc['cungName'] . ')';
        }
        if ($tamTai['isViolated']) {
            $violatedNames[] = 'Tam Tai';
        }

        $violationCount = count($violatedNames);

        if ($violationCount === 0) {
            $verdictStatus = 'good';
            $verdictBadge = 'Tuổi đẹp để khởi công';
            $verdictHeadline = sprintf(
                'Gia chủ %s (%d) rất thuận lợi xây nhà năm %d (%s)',
                $birthInfo['canChi'],
                $birthYear,
                $buildYear,
                $buildInfo['canChi']
            );
            $verdictAdvice = 'Không phạm cả 3 đại hạn Kim Lâu, Hoang Ốc và Tam Tai. Gia chủ có thể trực tiếp đứng tên làm lễ động thổ, đổ mái và nhập trạch trong năm này mà không cần mượn tuổi.';
        } elseif (!$kimLau['isViolated'] && !$hoangOc['isViolated'] && $tamTai['isViolated']) {
            $verdictStatus = 'caution';
            $verdictBadge = 'Phạm Tam Tai — Nên cân nhắc';
            $verdictHeadline = sprintf(
                'Gia chủ %s (%d) không phạm Kim Lâu & Hoang Ốc nhưng phạm Tam Tai năm %d',
                $birthInfo['canChi'],
                $birthYear,
                $buildYear
            );
            $verdictAdvice = 'Hai yếu tố trọng tâm khi dựng nhà là Kim Lâu và Hoang Ốc đều tốt, tuy nhiên vẫn vướng hạn Tam Tai. Để an tâm trọn vẹn khi khởi công, gia chủ có thể mượn tuổi người thân hợp năm ' . $buildYear . ' hoặc chọn năm đẹp gần nhất bên dưới.';
        } else {
            $verdictStatus = 'bad';
            $verdictBadge = sprintf('Phạm %d/3 đại hạn — Nên mượn tuổi', $violationCount);
            $verdictHeadline = sprintf(
                'Gia chủ %s (%d) chưa hợp tự đứng tên xây nhà năm %d (%s)',
                $birthInfo['canChi'],
                $birthYear,
                $buildYear,
                $buildInfo['canChi']
            );
            $verdictAdvice = sprintf(
                'Năm %d (%s) phạm %s. Nếu vẫn cần khởi công trong năm nay để ổn định chỗ ở hoặc kịp kế hoạch tài chính, giải pháp phổ biến là mượn tuổi người hợp năm %d đứng tên động thổ, hoặc dời sang năm đẹp gần nhất.',
                $buildYear,
                $buildInfo['canChi'],
                implode(', ', $violatedNames),
                $buildYear
            );
        }

        return [
            'birthYear' => $birthYear,
            'buildYear' => $buildYear,
            'tuoiMu' => $tuoiMu,
            'birthInfo' => $birthInfo,
            'buildInfo' => $buildInfo,
            'kimLau' => $kimLau,
            'hoangOc' => $hoangOc,
            'tamTai' => $tamTai,
            'violationCount' => $violationCount,
            'violatedNames' => $violatedNames,
            'isGood' => $violationCount === 0,
            'verdict' => [
                'status' => $verdictStatus,
                'badge' => $verdictBadge,
                'headline' => $verdictHeadline,
                'advice' => $verdictAdvice,
            ],
            'nextGoodYears' => $this->findNextGoodYears($birthYear, $buildYear, 6),
            'goodBirthYearsInBuildYear' => $this->findGoodBirthYearsForBuildYear($buildYear),
        ];
    }

    /**
     * Tìm các năm đẹp tiếp theo (không phạm Kim Lâu, Hoang Ốc, Tam Tai) cho gia chủ sinh năm $birthYear.
     */
    public function findNextGoodYears(int $birthYear, int $fromYear, int $limit = 6): array
    {
        $results = [];
        $maxScan = min(self::MAX_BUILD_YEAR + 15, $fromYear + 20);

        for ($year = $fromYear; $year <= $maxScan && count($results) < $limit; $year++) {
            $tuoiMu = $year - $birthYear + 1;
            if ($tuoiMu < 18) {
                continue;
            }
            $kl = $this->checkKimLau($tuoiMu);
            $ho = $this->checkHoangOc($tuoiMu);
            $tt = $this->checkTamTai($birthYear, $year);

            if (!$kl['isViolated'] && !$ho['isViolated'] && !$tt['isViolated']) {
                $yearInfo = $this->getYearInfo($year);
                $results[] = [
                    'year' => $year,
                    'canChi' => $yearInfo['canChi'],
                    'tuoiMu' => $tuoiMu,
                    'hoangOcCung' => $ho['cungName'],
                    'isCurrentSelection' => $year === $fromYear,
                ];
            }
        }

        return $results;
    }

    /**
     * Danh sách các năm sinh đẹp để xây nhà / mượn tuổi trong $buildYear (tuổi mụ từ 25 đến 70).
     */
    public function findGoodBirthYearsForBuildYear(int $buildYear, int $minAge = 25, int $maxAge = 70): array
    {
        $results = [];
        $startBirthYear = max(self::MIN_BIRTH_YEAR, $buildYear - $maxAge + 1);
        $endBirthYear = min(self::MAX_BIRTH_YEAR, $buildYear - $minAge + 1);

        for ($birthYear = $startBirthYear; $birthYear <= $endBirthYear; $birthYear++) {
            $tuoiMu = $buildYear - $birthYear + 1;
            $kl = $this->checkKimLau($tuoiMu);
            $ho = $this->checkHoangOc($tuoiMu);
            $tt = $this->checkTamTai($birthYear, $buildYear);

            if (!$kl['isViolated'] && !$ho['isViolated'] && !$tt['isViolated']) {
                $info = $this->getYearInfo($birthYear);
                $results[] = [
                    'birthYear' => $birthYear,
                    'canChi' => $info['canChi'],
                    'napAm' => $info['napAm'],
                    'element' => $info['element'],
                    'tuoiMu' => $tuoiMu,
                    'hoangOcCung' => $ho['cungName'],
                ];
            }
        }

        return $results;
    }
}
