<?php

namespace App\Controller;

use App\Controller\LegacyController as AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class BuildDensityController extends AbstractController
{
    private const QUERY_KEYS = [
        'dien_tich_lo',
        'rong',
        'dai',
        'dien_tich_chiem_dat',
        'chieu_cao',
        'khu_vuc_hien_huu',
    ];

    /**
     * Công cụ tính mật độ xây dựng thuần sơ bộ cho nhà ở riêng lẻ.
     *
     * @Route("/tinh-mat-do-xay-dung", name="build_density_calculator", methods={"GET"})
     */
    public function indexAction(Request $request): Response
    {
        $timezone = new \DateTimeZone('Asia/Ho_Chi_Minh');
        $today = new \DateTimeImmutable('today', $timezone);
        $qcvn2026EffectiveDate = new \DateTimeImmutable('2027-01-01', $timezone);

        $hasCalculationQuery = false;
        foreach (self::QUERY_KEYS as $key) {
            if ($request->query->has($key)) {
                $hasCalculationQuery = true;
                break;
            }
        }

        $width = $this->getScalarQueryValue($request, 'rong');
        $length = $this->getScalarQueryValue($request, 'dai');

        return $this->render('form/builddensity/index.html.twig', [
            'isQcvn2026' => $today >= $qcvn2026EffectiveDate,
            'hasCalculationQuery' => $hasCalculationQuery,
            'queryValues' => [
                'inputMode' => ($width !== '' || $length !== '') ? 'dims' : 'area',
                'landArea' => $this->getScalarQueryValue($request, 'dien_tich_lo'),
                'width' => $width,
                'length' => $length,
                'footprintArea' => $this->getScalarQueryValue($request, 'dien_tich_chiem_dat'),
                'buildingHeight' => $this->getScalarQueryValue($request, 'chieu_cao'),
                'existingUrbanArea' => filter_var($this->getScalarQueryValue($request, 'khu_vuc_hien_huu'), FILTER_VALIDATE_BOOLEAN),
            ],
        ]);
    }

    private function getScalarQueryValue(Request $request, string $name): string
    {
        $value = $request->query->all()[$name] ?? '';
        if (!is_scalar($value)) {
            return '';
        }

        // Only numeric characters are meaningful for this tool; drop anything else before echoing into inputs.
        $value = str_replace(',', '.', substr(trim((string) $value), 0, 32));

        return preg_match('/^\d+(\.\d+)?$/', $value) ? $value : '';
    }
}
