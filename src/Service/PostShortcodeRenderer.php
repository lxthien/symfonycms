<?php

namespace App\Service;

use App\Entity\News;
use App\Entity\NewsCategory;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Environment;

/**
 * Render shortcode [bai_viet] trong nội dung CKEditor (trang danh mục & bài viết).
 *
 * Ví dụ:
 *   [bai_viet danh_muc="20" so_luong="6"]
 *   [bai_viet danh_muc="20" so_luong="4" kieu="hop" tieu_de="Đọc thêm về Xây nhà cấp 4"]
 *   [bai_viet danh_muc="18" so_luong="6" sap_xep="xem_nhieu"]
 *   [bai_viet bai_viet="10,12,15"]
 */
class PostShortcodeRenderer
{
    private const DEFAULT_LIMIT = 6;
    private const MAX_LIMIT = 24;

    private $em;
    private $twig;

    public function __construct(EntityManagerInterface $em, Environment $twig)
    {
        $this->em = $em;
        $this->twig = $twig;
    }

    public function render(?string $content, ?int $excludePostId = null, ?int $contextCategoryId = null): string
    {
        return $this->renderWithTracking($content, $excludePostId, $contextCategoryId)['html'];
    }

    /**
     * Render toàn bộ shortcode [bai_viet] trong một khối nội dung, chống trùng lặp giữa
     * nhiều shortcode trên cùng trang và trả về danh sách ID đã hiển thị để khử trùng ở cuối trang.
     *
     * @return array{html: string, postIds: list<int>}
     */
    public function renderWithTracking(?string $content, ?int $excludePostId = null, ?int $contextCategoryId = null): array
    {
        if ($content === null || $content === '') {
            return ['html' => '', 'postIds' => []];
        }

        $usedIds = [];
        if ($excludePostId !== null && $excludePostId > 0) {
            $usedIds[$excludePostId] = true;
        }
        $renderedPostIds = [];

        $html = Shortcode::replaceBlocks(
            $content,
            'bai_viet',
            function (string $shortcode) use ($excludePostId, $contextCategoryId, &$usedIds, &$renderedPostIds): string {
                $rendered = $this->renderPostList($shortcode, $excludePostId, $contextCategoryId, $usedIds);
                foreach ($rendered['postIds'] as $pid) {
                    $usedIds[$pid] = true;
                    $renderedPostIds[$pid] = $pid;
                }

                return $rendered['html'];
            }
        );

        return [
            'html' => $html,
            'postIds' => array_values($renderedPostIds),
        ];
    }

    public function hasPostShortcode(?string $content): bool
    {
        if ($content === null || $content === '') {
            return false;
        }

        return preg_match('/\[bai_viet(?:\s[^\]]*)?\]/iu', $content) === 1;
    }

    /**
     * Extract explicit post IDs referenced in [bai_viet bai_viet="..."|id="..."|ids="..."] shortcodes.
     *
     * @return list<int>
     */
    public function extractExplicitPostIds(?string $content): array
    {
        if ($content === null || $content === '') {
            return [];
        }

        if (!preg_match_all('/\[bai_viet(?:\s[^\]]*)?\]/iu', $content, $matches)) {
            return [];
        }

        $ids = [];
        foreach ($matches[0] as $shortcode) {
            $params = Shortcode::attributes($shortcode);
            $raw = $params['bai_viet'] ?? ($params['id'] ?? ($params['ids'] ?? ''));
            foreach ($this->parseIds($raw) as $id) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * @param array<int, bool> $alreadyRenderedIds
     *
     * @return array{html: string, postIds: list<int>}
     */
    private function renderPostList(string $shortcode, ?int $excludePostId, ?int $contextCategoryId, array $alreadyRenderedIds): array
    {
        $params = Shortcode::attributes($shortcode);

        $categoryIds = $this->parseIds($params['danh_muc'] ?? '');
        $postIds = $this->parseIds($params['bai_viet'] ?? ($params['id'] ?? ($params['ids'] ?? '')));
        $rawSort = strtolower(trim((string) ($params['sap_xep'] ?? ($params['sort'] ?? ''))));
        $rawLayout = strtolower(trim((string) ($params['kieu'] ?? ($params['layout'] ?? 'luoi'))));
        $customHeading = trim(strip_tags((string) ($params['tieu_de'] ?? ($params['title'] ?? ''))));

        $layout = in_array($rawLayout, ['hop', 'danh_sach', 'compact', 'box', 'list'], true) ? 'hop' : 'luoi';

        $hasExplicitLimit = isset($params['so_luong']) && (int) $params['so_luong'] > 0;
        if ($hasExplicitLimit) {
            $limit = max(1, min(self::MAX_LIMIT, (int) $params['so_luong']));
        } elseif ($postIds !== []) {
            $limit = min(self::MAX_LIMIT, count($postIds));
        } else {
            $limit = self::DEFAULT_LIMIT;
        }

        if ($postIds !== []) {
            $posts = $this->fetchExplicitPosts($postIds, $limit);
        } else {
            $sortMode = $rawSort !== '' ? $rawSort : 'can_bang';
            $excludeList = array_keys($alreadyRenderedIds);
            if ($excludePostId && $excludePostId > 0) {
                $excludeList[] = $excludePostId;
            }
            $posts = $this->fetchClusterPosts($categoryIds, $excludeList, $limit, $sortMode);
        }

        if ($posts === []) {
            return ['html' => '', 'postIds' => []];
        }

        // Ẩn nhãn chuyên mục lặp lại nếu danh sách nằm ngay trong landing/chuyên mục trùng khớp.
        $hideEyebrow = ($contextCategoryId !== null && count($categoryIds) === 1 && $categoryIds[0] === $contextCategoryId);

        $html = $this->twig->render('news/components/postListShortcode.html.twig', [
            'posts' => $posts,
            'layout' => $layout,
            'heading' => $customHeading,
            'hide_eyebrow' => $hideEyebrow,
        ]);

        $ids = [];
        foreach ($posts as $p) {
            if ($p instanceof News && $p->getId()) {
                $ids[] = (int) $p->getId();
            }
        }

        return ['html' => $html, 'postIds' => $ids];
    }

    /**
     * @param list<int> $postIds
     *
     * @return list<News>
     */
    private function fetchExplicitPosts(array $postIds, int $limit): array
    {
        $posts = $this->em->createQueryBuilder()
            ->select('DISTINCT n')
            ->from(News::class, 'n')
            ->leftJoin('n.category', 'c')->addSelect('c')
            ->where('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->andWhere('n.id IN (:postIds)')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->setParameter('postIds', $postIds)
            ->getQuery()
            ->getResult();

        $orderMap = array_flip($postIds);
        usort($posts, static function (News $a, News $b) use ($orderMap): int {
            return ($orderMap[$a->getId()] ?? PHP_INT_MAX) <=> ($orderMap[$b->getId()] ?? PHP_INT_MAX);
        });

        return array_slice($posts, 0, $limit);
    }

    /**
     * Chọn bài cho [bai_viet danh_muc="..."] tối ưu SEO & GEO:
     *  - Chỉ lấy bài published + postType='post' + isIndex=true
     *  - Mặc định 'can_bang': giữ (limit - 1) bài trụ cột có viewCounts cao nhất + 1 bài mới nhất (khử trùng)
     *  - Hỗ trợ 'xem_nhieu'/'popular' và 'moi_nhat'/'recent'
     *
     * @param list<int> $categoryIds
     * @param list<int> $excludeIds
     *
     * @return list<News>
     */
    private function fetchClusterPosts(array $categoryIds, array $excludeIds, int $limit, string $sortMode): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('DISTINCT n.id, n.viewCounts, n.publishedAt, n.createdAt')
            ->from(News::class, 'n')
            ->where('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->andWhere('n.isIndex = :isIndex')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->setParameter('isIndex', true);

        if ($categoryIds !== []) {
            $qb->innerJoin('n.category', 'c')
                ->andWhere('c.id IN (:categories)')
                ->setParameter('categories', $this->withChildCategories($categoryIds));
        }

        $cleanExclude = array_values(array_unique(array_filter(array_map('intval', $excludeIds))));
        if ($cleanExclude !== []) {
            $qb->andWhere('n.id NOT IN (:excludeIds)')
                ->setParameter('excludeIds', $cleanExclude);
        }

        $rows = $qb->getQuery()->getArrayResult();
        if ($rows === []) {
            return [];
        }

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $candidates = array_values($byId);

        $getTs = static function (array $row): int {
            $dt = ($row['publishedAt'] ?? null) instanceof \DateTimeInterface
                ? $row['publishedAt']
                : (($row['createdAt'] ?? null) instanceof \DateTimeInterface ? $row['createdAt'] : null);

            return $dt ? $dt->getTimestamp() : 0;
        };

        $selectedIds = [];
        if ($sortMode === 'moi_nhat' || $sortMode === 'recent') {
            usort($candidates, static fn (array $a, array $b): int => ($getTs($b) <=> $getTs($a)) ?: ((int) $b['id'] <=> (int) $a['id']));
            foreach (array_slice($candidates, 0, $limit) as $row) {
                $selectedIds[] = (int) $row['id'];
            }
        } elseif ($sortMode === 'xem_nhieu' || $sortMode === 'popular') {
            usort($candidates, static fn (array $a, array $b): int => ((int) $b['viewCounts'] <=> (int) $a['viewCounts']) ?: ((int) $b['id'] <=> (int) $a['id']));
            foreach (array_slice($candidates, 0, $limit) as $row) {
                $selectedIds[] = (int) $row['id'];
            }
        } else {
            // Hybrid balanced mode: (limit - 1) top evergreen pillar posts + 1 newest post
            $popularQuota = max(1, $limit - 1);
            $byPopular = $candidates;
            usort($byPopular, static fn (array $a, array $b): int => ((int) $b['viewCounts'] <=> (int) $a['viewCounts']) ?: ((int) $b['id'] <=> (int) $a['id']));

            $selectedMap = [];
            foreach ($byPopular as $row) {
                if (count($selectedIds) >= $popularQuota) {
                    break;
                }
                $id = (int) $row['id'];
                $selectedMap[$id] = true;
                $selectedIds[] = $id;
            }

            $byFresh = $candidates;
            usort($byFresh, static fn (array $a, array $b): int => ($getTs($b) <=> $getTs($a)) ?: ((int) $b['id'] <=> (int) $a['id']));
            foreach ($byFresh as $row) {
                if (count($selectedIds) >= $limit) {
                    break;
                }
                $id = (int) $row['id'];
                if (!isset($selectedMap[$id])) {
                    $selectedMap[$id] = true;
                    $selectedIds[] = $id;
                }
            }
        }

        if ($selectedIds === []) {
            return [];
        }

        $hydrated = $this->em->createQueryBuilder()
            ->select('n')
            ->from(News::class, 'n')
            ->leftJoin('n.category', 'c')->addSelect('c')
            ->where('n.id IN (:ids)')
            ->setParameter('ids', $selectedIds)
            ->getQuery()
            ->getResult();

        $entityMap = [];
        foreach ($hydrated as $entity) {
            $entityMap[$entity->getId()] = $entity;
        }

        $ordered = [];
        foreach ($selectedIds as $id) {
            if (isset($entityMap[$id])) {
                $ordered[] = $entityMap[$id];
            }
        }

        return $ordered;
    }

    /**
     * @return list<int>
     */
    private function parseIds(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', preg_split('/[\s,]+/', $raw) ?: []),
            static fn (int $id): bool => $id > 0
        )));
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private function withChildCategories(array $ids): array
    {
        $children = $this->em->createQueryBuilder()
            ->select('c.id')
            ->from(NewsCategory::class, 'c')
            ->where('IDENTITY(c.parentcat) IN (:ids)')
            ->andWhere('c.enable = true')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_unique(array_merge($ids, array_map('intval', $children))));
    }
}
