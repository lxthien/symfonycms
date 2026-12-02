<?php

namespace App\Controller;

use App\Controller\LegacyController as AbstractController;
use Symfony\Component\HttpFoundation\Request;

use App\Entity\ActivityAlbum;
use App\Entity\NewsCategory;
use App\Entity\News;

class HomepageController extends AbstractController
{
    private const PROJECT_CATEGORY_IDS = array(10, 11, 12);

    public function indexAction(Request $request)
    {
        $listCategoriesOnHomepage = $this->get('settings_manager')->get('listCategoryOnHomepage');
        $blocksOnHomepage = array();
        $items = $this->normalizeHomepageCategoryConfig($listCategoriesOnHomepage);

        if (!empty($items)) {
            $em = $this->getDoctrine()->getManager();
            $categories = $this->findHomepageCategories($items);
            $childCategoryIds = array();

            foreach ($items as $item) {
                if (isset($categories[$item['id']]) && $categories[$item['id']]->getId() == 2) {
                    $childCategoryIds[$item['id']] = $this->findEnabledChildCategoryIds($categories[$item['id']]);
                }
            }

            $usedJournalPostIds = array();

            foreach ($items as $item) {
                if (!isset($categories[$item['id']])) {
                    continue;
                }

                $category = $categories[$item['id']];
                $categoryIds = array($category->getId());

                if (isset($childCategoryIds[$category->getId()])) {
                    $categoryIds = array_merge($categoryIds, $childCategoryIds[$category->getId()]);
                }
                $uniqueCategoryIds = array_values(array_unique($categoryIds));
                $isProjectBlock = in_array((int) $category->getId(), self::PROJECT_CATEGORY_IDS, true);

                if ($isProjectBlock) {
                    $posts = $this->findProjectBlockPosts($em, $uniqueCategoryIds, (int) $item['items']);
                    $totalPosts = count($posts);
                } else {
                    $selection = $this->selectJournalClusterPosts(
                        $em,
                        $uniqueCategoryIds,
                        $usedJournalPostIds,
                        (int) $item['items']
                    );
                    $posts = $selection['posts'];
                    $totalPosts = $selection['total'];

                    foreach ($posts as $selectedPost) {
                        $usedJournalPostIds[$selectedPost->getId()] = true;
                    }
                }

                $blocksOnHomepage[] = (object) array(
                    'category' => $category,
                    'posts' => $posts,
                    'totalPosts' => $totalPosts,
                    'description' => $item['description'],
                );
            }
        }

        $activityAlbums = $this->getDoctrine()
            ->getRepository(ActivityAlbum::class)
            ->findLatestPublished(4);

        return $this->render('homepage/index.html.twig', [
            'blocksOnHomepage' => $blocksOnHomepage,
            'activityAlbums' => $activityAlbums,
            'showSlide' => true
        ]);
    }

    private function findProjectBlockPosts($em, array $categoryIds, $limit)
    {
        $idRows = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->select('DISTINCT n.id, n.createdAt')
            ->innerJoin('n.category', 't')
            ->where('t.id IN (:categoryIds)')
            ->andWhere('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->andWhere('n.isIndex = :isIndex')
            ->setParameter('categoryIds', $categoryIds)
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->setParameter('isIndex', true)
            ->orderBy('n.createdAt', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setMaxResults(max(1, (int) $limit))
            ->getQuery()
            ->getArrayResult();

        $ids = array();
        foreach ($idRows as $row) {
            $ids[] = (int) $row['id'];
        }

        return $this->hydrateNewsOrdered($em, $ids);
    }

    /**
     * Select optimal Homepage Journal posts per tab:
     *  - Filters strictly to published + postType='post' + isIndex=true
     *  - Deduplicates across all Homepage Journal tabs ($usedPostIds)
     *  - Slots 1..(N-1): Universal Evergreen Pillar guides (highest viewCounts, excluding narrow 1-district posts)
     *  - Slot N (4th):   1 newest published post in the category for fast Googlebot crawl discovery
     */
    private function selectJournalClusterPosts($em, array $categoryIds, array $usedPostIds, $limit = 4)
    {
        $limit = max(1, min(12, (int) $limit));

        $rows = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->select('DISTINCT n.id, n.title, n.viewCounts, n.publishedAt, n.createdAt, n.template')
            ->innerJoin('n.category', 't')
            ->where('t.id IN (:categoryIds)')
            ->andWhere('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->andWhere('n.isIndex = :isIndex')
            ->setParameter('categoryIds', $categoryIds)
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->setParameter('isIndex', true)
            ->getQuery()
            ->getArrayResult();

        // Deduplicate candidate rows within category (if post has multiple child categories)
        $allById = array();
        foreach ($rows as $row) {
            $allById[(int) $row['id']] = $row;
        }
        $totalInCluster = count($allById);

        // Exclude posts already shown in an earlier Homepage tab
        $candidates = array();
        foreach ($allById as $id => $row) {
            if (!isset($usedPostIds[$id])) {
                $candidates[] = $row;
            }
        }

        if (empty($candidates)) {
            return array('posts' => array(), 'total' => $totalInCluster);
        }

        $selectedIds = array();
        $selectedMap = array();
        $addId = function ($id) use (&$selectedIds, &$selectedMap, $limit) {
            $id = (int) $id;
            if ($id > 0 && !isset($selectedMap[$id]) && count($selectedIds) < $limit) {
                $selectedMap[$id] = true;
                $selectedIds[] = $id;
                return true;
            }
            return false;
        };

        $pillarQuota = max(0, $limit - 1); // 3 pillar slots when limit = 4

        // 1. Universal Evergreen Pillars (not 1_column local landing & not narrow single-district post)
        $universalCandidates = array();
        $otherCandidates = array();
        foreach ($candidates as $row) {
            $isLocalLanding = isset($row['template']) && $row['template'] === '1_column';
            if (!$isLocalLanding && !$this->isNarrowDistrictTitle($row['title'])) {
                $universalCandidates[] = $row;
            } else {
                $otherCandidates[] = $row;
            }
        }

        $sortByPopularity = function (array $a, array $b) {
            $vDiff = (int) $b['viewCounts'] <=> (int) $a['viewCounts'];
            return $vDiff !== 0 ? $vDiff : ((int) $b['id'] <=> (int) $a['id']);
        };
        usort($universalCandidates, $sortByPopularity);
        usort($otherCandidates, $sortByPopularity);

        foreach ($universalCandidates as $row) {
            if (count($selectedIds) >= $pillarQuota) {
                break;
            }
            $addId($row['id']);
        }

        // Fallback if category has fewer than 3 universal guides
        if (count($selectedIds) < $pillarQuota) {
            foreach ($otherCandidates as $row) {
                if (count($selectedIds) >= $pillarQuota) {
                    break;
                }
                $addId($row['id']);
            }
        }

        // 2. Final Slot (Freshness Signal): 1 newest published post in this category
        $byFreshness = $candidates;
        usort($byFreshness, function (array $a, array $b) {
            $tsA = $this->resolveRowTimestamp($a);
            $tsB = $this->resolveRowTimestamp($b);
            return ($tsB <=> $tsA) ?: ((int) $b['id'] <=> (int) $a['id']);
        });

        foreach ($byFreshness as $row) {
            if (count($selectedIds) >= $limit) {
                break;
            }
            $addId($row['id']);
        }

        return array(
            'posts' => $this->hydrateNewsOrdered($em, $selectedIds),
            'total' => $totalInCluster,
        );
    }

    private function isNarrowDistrictTitle($title)
    {
        if (!$title) {
            return false;
        }

        return preg_match(
            '/\b(quận\s*\d+|quận\s+(?:tân\s*phú|tân\s*bình|bình\s*tân|bình\s*thạnh|gò\s*vấp|phú\s*nhuận)|huyện\s+(?:hóc\s*môn|củ\s*chi|nhà\s*bè|bình\s*chánh|cần\s*giờ)|tp\.?\s*thủ\s*đức|hóc\s*môn|củ\s*chi|nhà\s*bè|bình\s*chánh)\b/iu',
            (string) $title
        ) === 1;
    }

    private function resolveRowTimestamp(array $row)
    {
        $dt = isset($row['publishedAt']) && $row['publishedAt'] instanceof \DateTimeInterface
            ? $row['publishedAt']
            : (isset($row['createdAt']) && $row['createdAt'] instanceof \DateTimeInterface ? $row['createdAt'] : null);

        return $dt ? $dt->getTimestamp() : 0;
    }

    private function hydrateNewsOrdered($em, array $orderedIds)
    {
        if (empty($orderedIds)) {
            return array();
        }

        $hydrated = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->leftJoin('n.category', 'c')->addSelect('c')
            ->where('n.id IN (:ids)')
            ->setParameter('ids', $orderedIds)
            ->getQuery()
            ->getResult();

        $byId = array();
        foreach ($hydrated as $entity) {
            $byId[$entity->getId()] = $entity;
        }

        $ordered = array();
        foreach ($orderedIds as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        return $ordered;
    }

    private function normalizeHomepageCategoryConfig($rawConfig)
    {
        if (empty($rawConfig)) {
            return array();
        }

        $decoded = json_decode($rawConfig, true);

        if (!is_array($decoded)) {
            return array();
        }

        $items = array();

        foreach ($decoded as $item) {
            $id = isset($item['id']) ? (int) $item['id'] : 0;

            if ($id <= 0) {
                continue;
            }

            $limit = isset($item['items']) ? (int) $item['items'] : 8;
            $limit = max(1, min(24, $limit));

            $items[] = array(
                'id' => $id,
                'items' => $limit,
                'description' => isset($item['description']) ? trim((string) $item['description']) : '',
            );
        }

        return $items;
    }

    private function findHomepageCategories(array $items)
    {
        $ids = array();

        foreach ($items as $item) {
            $ids[] = $item['id'];
        }

        if (!$ids) {
            return array();
        }

        $categories = $this->getDoctrine()
            ->getRepository(NewsCategory::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.parentcat', 'p')
            ->addSelect('p')
            ->where('c.id IN (:ids)')
            ->andWhere('c.enable = :enabled')
            ->setParameter('ids', array_values(array_unique($ids)))
            ->setParameter('enabled', true)
            ->getQuery()
            ->getResult();

        $indexed = array();

        foreach ($categories as $category) {
            $indexed[$category->getId()] = $category;
        }

        return $indexed;
    }

    private function findEnabledChildCategoryIds(NewsCategory $category)
    {
        $rows = $this->getDoctrine()
            ->getRepository(NewsCategory::class)
            ->createQueryBuilder('c')
            ->select('c.id')
            ->where('c.parentcat = :parentcat')
            ->andWhere('c.enable = :enabled')
            ->setParameter('parentcat', $category)
            ->setParameter('enabled', true)
            ->getQuery()
            ->getArrayResult();

        $ids = array();

        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids;
    }
}
