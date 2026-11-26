<?php

namespace App\Controller;

use App\Controller\LegacyController as AbstractController;
use App\Entity\News;
use App\Service\BuildAgeCalculator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class BuildAgeController extends AbstractController
{
    /**
     * Công cụ tra cứu xem tuổi xây nhà (Kim Lâu, Hoang Ốc, Tam Tai & Mượn tuổi).
     *
     * @Route("/xem-tuoi-xay-nha", name="xem_tuoi_xay_nha", methods={"GET"})
     */
    public function indexAction(Request $request, BuildAgeCalculator $calculator): Response
    {
        $currentYear = (int) date('Y');
        $defaultBuildYear = max(2027, min(BuildAgeCalculator::MAX_BUILD_YEAR, $currentYear));
        $defaultBirthYear = 1988;

        $hasExplicitInput = $request->query->has('nam_sinh') || $request->query->has('nam_xay');

        $birthYear = (int) $request->query->get('nam_sinh', $defaultBirthYear);
        $buildYear = (int) $request->query->get('nam_xay', $defaultBuildYear);

        if ($birthYear < BuildAgeCalculator::MIN_BIRTH_YEAR || $birthYear > BuildAgeCalculator::MAX_BIRTH_YEAR) {
            $birthYear = $defaultBirthYear;
        }
        if ($buildYear < BuildAgeCalculator::MIN_BUILD_YEAR || $buildYear > BuildAgeCalculator::MAX_BUILD_YEAR) {
            $buildYear = $defaultBuildYear;
        }
        if ($buildYear - $birthYear + 1 < 18) {
            $birthYear = max(BuildAgeCalculator::MIN_BIRTH_YEAR, $buildYear - 30);
        }

        $evaluation = $calculator->evaluate($birthYear, $buildYear);

        $birthYearOptions = [];
        for ($y = BuildAgeCalculator::MAX_BIRTH_YEAR; $y >= BuildAgeCalculator::MIN_BIRTH_YEAR; $y--) {
            $info = $calculator->getYearInfo($y);
            $birthYearOptions[] = [
                'year' => $y,
                'label' => sprintf('%d — %s (%s)', $y, $info['canChi'], $info['element']),
            ];
        }

        $buildYearOptions = [];
        for ($y = BuildAgeCalculator::MIN_BUILD_YEAR; $y <= BuildAgeCalculator::MAX_BUILD_YEAR; $y++) {
            $info = $calculator->getYearInfo($y);
            $buildYearOptions[] = [
                'year' => $y,
                'label' => sprintf('%d — %s', $y, $info['canChi']),
            ];
        }

        $em = $this->getDoctrine()->getManager();
        $post = $em->getRepository(News::class)->findOneBy(['url' => 'xem-tuoi-xay-nha']);

        return $this->render('form/buildage/index.html.twig', [
            'post' => $post,
            'hasExplicitInput' => $hasExplicitInput,
            'birthYear' => $birthYear,
            'buildYear' => $buildYear,
            'currentYear' => $defaultBuildYear,
            'evaluation' => $evaluation,
            'birthYearOptions' => $birthYearOptions,
            'buildYearOptions' => $buildYearOptions,
        ]);
    }
}
