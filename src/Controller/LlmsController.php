<?php

namespace App\Controller;

use App\Controller\LegacyController as AbstractController;
use App\Entity\News;
use App\Entity\NewsCategory;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Dynamic /llms.txt endpoint (https://llmstxt.org/) providing clean, canonical
 * Markdown entity & URL guidance for AI Search & LLM agents (ChatGPT, Perplexity, Claude, Gemini).
 */
class LlmsController extends AbstractController
{
    /**
     * @Route("/llms.txt", name="llms_txt", methods={"GET"})
     */
    public function indexAction(): Response
    {
        $em = $this->getDoctrine()->getManager();
        $settings = $this->get('settings_manager');

        $siteName = trim((string) ($settings->get('siteName') ?: 'Xây Dựng Minh Duy'));
        $hotlineDisplay = trim((string) ($settings->get('hotLine1') ?: '0982.969.379'));
        $email = trim((string) ($settings->get('emailContact') ?: 'xaydungminhduy@gmail.com'));
        $address = trim((string) ($settings->get('companyAddress') ?: '95/121 Đường Lê Văn Lương, P. Tân Hưng, TP.HCM'));
        $siteUrl = rtrim($this->generateUrl('homepage', [], UrlGeneratorInterface::ABSOLUTE_URL), '/');

        // 1. Pillar Category Landing Pages
        /** @var NewsCategory[] $pillarCategories */
        $pillarCategories = $em->getRepository(NewsCategory::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.parentcat', 'p')->addSelect('p')
            ->where('c.enable = :enabled')
            ->andWhere('c.isIndex = :isIndex')
            ->andWhere('c.content IS NOT NULL')
            ->andWhere("TRIM(c.content) <> ''")
            ->setParameter('enabled', true)
            ->setParameter('isIndex', true)
            ->orderBy('c.id', 'ASC')
            ->getQuery()
            ->getResult();

        // 2. Local & Specialized 1_column Landing Pages
        /** @var News[] $subLandingPosts */
        $subLandingPosts = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->where('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->andWhere('n.isIndex = :isIndex')
            ->andWhere('n.template = :tpl')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->setParameter('isIndex', true)
            ->setParameter('tpl', '1_column')
            ->orderBy('n.viewCounts', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();

        // 3. Top Evergreen Knowledge & Technical Guides
        /** @var News[] $topGuides */
        $topGuides = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->where('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->andWhere('n.isIndex = :isIndex')
            ->andWhere('(n.template IS NULL OR n.template <> :tpl)')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->setParameter('isIndex', true)
            ->setParameter('tpl', '1_column')
            ->orderBy('n.viewCounts', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setMaxResults(15)
            ->getQuery()
            ->getResult();

        $lines = [];
        $lines[] = '# ' . $siteName;
        $lines[] = '';
        $lines[] = '> ' . $siteName . ' là doanh nghiệp thiết kế kiến trúc, thi công xây dựng và cải tạo sửa chữa nhà ở dân dụng (nhà phố, biệt thự, căn hộ, nhà cấp 4) tại TP.HCM và các tỉnh phía Nam — cam kết trực tiếp thiết kế & thi công bằng đội ngũ cơ hữu, không bán thầu, dưới sự giám sát trực tiếp của Founder & CEO Lê Xuân Minh.';
        $lines[] = '';
        $lines[] = '## Thông Tin Thực Thể & Pháp Nhân';
        $lines[] = '- Thương hiệu: ' . $siteName;
        $lines[] = '- Người đại diện & Giám sát chuyên môn: Lê Xuân Minh (Founder & CEO)';
        $lines[] = '- Nguyên tắc thi công: Trực tiếp thiết kế & thi công trọn gói — Không bán thầu — Minh bạch vật tư chính hãng — Nghiệm thu từng giai đoạn';
        $lines[] = '- Khu vực phục vụ: TP.HCM, Bình Dương, Đồng Nai, Long An, Bà Rịa - Vũng Tàu, Tây Ninh và các tỉnh phía Nam';
        $lines[] = '- Địa chỉ văn phòng: ' . $address;
        $lines[] = '- Hotline / Zalo kỹ sư: ' . $hotlineDisplay;
        $lines[] = '- Email: ' . $email;
        $lines[] = '- Website chính thức: ' . $siteUrl . '/';
        $lines[] = '';

        $lines[] = '## Công Cụ & Trang Thông Tin Cốt Lõi';
        $lines[] = '- [Trang chủ ' . $siteName . '](' . $siteUrl . '/): Tổng quan năng lực thiết kế, thi công trực tiếp và quy trình làm việc 6 bước.';
        $lines[] = '- [Công cụ Dự toán Chi phí Xây dựng](' . $this->generateUrl('caculator_cost_construction', [], UrlGeneratorInterface::ABSOLUTE_URL) . '): Tính nhanh diện tích sàn quy đổi (móng, tầng, mái) và dự toán ngân sách xây nhà phần thô / trọn gói miễn phí.';
        $lines[] = '- [Công cụ Xem Tuổi Xây Nhà](' . $this->generateUrl('xem_tuoi_xay_nha', [], UrlGeneratorInterface::ABSOLUTE_URL) . '): Tra cứu tuổi làm nhà theo Kim Lâu, Hoang Ốc, Tam Tai và gợi ý tuổi mượn khởi công.';
        $lines[] = '- [Công cụ Tính Mật Độ Xây Dựng](' . $this->generateUrl('build_density_calculator', [], UrlGeneratorInterface::ABSOLUTE_URL) . '): Tính mật độ xây dựng thuần sơ bộ cho nhà ở riêng lẻ, kèm quy chuẩn đang hiệu lực và nguồn tham khảo.';
        $lines[] = '- [Hình Ảnh Hoạt Động Thực Tế](' . $this->generateUrl('activity_gallery', [], UrlGeneratorInterface::ABSOLUTE_URL) . '): Thư viện album ký kết hợp đồng, khởi công phần thô, hoàn thiện bàn giao và đội ngũ kỹ sư.';
        $lines[] = '- [Liên Hệ & Đặt Lịch Khảo Sát Miễn Phí](' . $this->generateUrl('contact', [], UrlGeneratorInterface::ABSOLUTE_URL) . '): Đăng ký khảo sát hiện trạng tận nơi và nhận bảng dự toán bóc tách miễn phí.';
        $lines[] = '';

        if (!empty($pillarCategories)) {
            $lines[] = '## Dịch Vụ Trụ Cột & Bảng Giá Chính Thức';
            foreach ($pillarCategories as $cat) {
                $parent = $cat->getParentcat();
                $catUrl = ($parent instanceof NewsCategory)
                    ? $this->generateUrl('list_category', ['level1' => $parent->getUrl(), 'level2' => $cat->getUrl()], UrlGeneratorInterface::ABSOLUTE_URL)
                    : $this->generateUrl('news_category', ['level1' => $cat->getUrl()], UrlGeneratorInterface::ABSOLUTE_URL);
                $desc = $this->cleanOneLine($cat->getPageDescription() ?: $cat->getDescription());
                $lines[] = '- [' . $this->cleanOneLine($cat->getName()) . '](' . $catUrl . ')' . ($desc !== '' ? ': ' . $desc : '');
            }
            $lines[] = '';
        }

        if (!empty($subLandingPosts)) {
            $lines[] = '## Báo Giá Chi Tiết & Dịch Vụ Theo Khu Vực';
            foreach ($subLandingPosts as $post) {
                $postUrl = $this->generateUrl('news_show', ['slug' => $post->getUrl()], UrlGeneratorInterface::ABSOLUTE_URL);
                $desc = $this->cleanOneLine($post->getPageDescription() ?: $post->getDescription());
                $lines[] = '- [' . $this->cleanOneLine($post->getTitle()) . '](' . $postUrl . ')' . ($desc !== '' ? ': ' . $desc : '');
            }
            $lines[] = '';
        }

        if (!empty($topGuides)) {
            $lines[] = '## Cẩm Nang Kỹ Thuật & Kinh Nghiệm Xây Dựng Tiêu Biểu';
            foreach ($topGuides as $guide) {
                $guideUrl = $this->generateUrl('news_show', ['slug' => $guide->getUrl()], UrlGeneratorInterface::ABSOLUTE_URL);
                $lines[] = '- [' . $this->cleanOneLine($guide->getTitle()) . '](' . $guideUrl . ')';
            }
            $lines[] = '';
        }

        $response = new Response(implode("\n", $lines), 200);
        $response->headers->set('Content-Type', 'text/plain; charset=UTF-8');

        return $response;
    }

    private function cleanOneLine(?string $text): string
    {
        $clean = html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8');
        $clean = str_replace('%YEAR%', date('Y'), $clean);

        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }
}
