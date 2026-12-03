<?php

namespace App\Controller;

use App\Analytics\NewsViewTracker;
use App\Controller\LegacyController as AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\ResetType;
use Symfony\Component\Form\Extension\Core\Type\ButtonType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use App\Entity\NewsCategory;
use App\Entity\News;
use App\Entity\Comment;
use App\Entity\Tag;
use App\Entity\Rating;

use App\Form\Type\RatingType;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

use App\Service\PostShortcodeRenderer;
use App\Utils\ConvertImages;
use Symfony\Component\Mailer\MailerInterface;

class NewsController extends AbstractController
{
    private $helper;
    private $convertImages;
    private $shortcodeRenderer;

    public function __construct(
        UploaderHelper $helper,
        ConvertImages $convertImages,
        ?PostShortcodeRenderer $shortcodeRenderer = null
    ) {
        $this->helper = $helper;
        $this->convertImages = $convertImages;
        $this->shortcodeRenderer = $shortcodeRenderer;
    }

    /**
     * Render the list posts by the category
     * 
     * @return News
     */
    public function listAction($level1, $level2 = null, $page = 1)
    {
        $em = $this->getDoctrine()->getManager();
        $categoryRepository = $em->getRepository(NewsCategory::class);
        $category = $categoryRepository->findOneBy(array('url' => $level1, 'enable' => true));

        if (!$category) {
            throw $this->createNotFoundException("The item does not exist");
        }

        $currentCategory = $category;
        $subCategory = null;
        $listCategories = array();
        $listCategoriesIds = array($category->getId());

        if (!empty($level2)) {
            $subCategory = $categoryRepository->findOneBy(array('url' => $level2, 'enable' => true));

            if (!$subCategory) {
                throw $this->createNotFoundException("The item does not exist");
            }

            if (!is_object($subCategory->getParentcat()) || $subCategory->getParentcat()->getId() != $category->getId()) {
                return $this->redirectToRoute('homepage', [], 301);
            }

            $currentCategory = $subCategory;
            $listCategoriesIds = array($subCategory->getId());
        } else {
            $listCategories = $categoryRepository
                ->createQueryBuilder('c')
                ->where('c.parentcat = :parentcat')
                ->andWhere('c.enable = :enabled')
                ->setParameter('parentcat', $category)
                ->setParameter('enabled', true)
                ->orderBy('c.name', 'ASC')
                ->getQuery()
                ->getResult();

            foreach ($listCategories as $value) {
                $listCategoriesIds[] = $value->getId();
            }
        }

        // Init breadcrum for category page
        $breadcrumbs = $this->buildBreadcrums($currentCategory, null, null);

        $baseUrl = !empty($level2)
            ? $this->generateUrl('list_category', array('level1' => $level1, 'level2' => $level2), UrlGeneratorInterface::ABSOLUTE_URL)
            : $this->generateUrl('news_category', array('level1' => $level1), UrlGeneratorInterface::ABSOLUTE_URL);

        // Nếu danh mục có nội dung landing page, render template landing riêng biệt (không phân trang / rel=prev,next)
        if (trim((string) $currentCategory->getContent()) !== '') {
            if ((int) $page > 1) {
                return $this->redirect($baseUrl, 301);
            }

            $rating = $this->getRatingSummaryByTarget((int) $currentCategory->getId(), Rating::TARGET_CATEGORY);
            $comments = $this->findApprovedCommentsByCategory($currentCategory);
            $commentThreads = $this->buildCommentThreads($comments);
            $form = $this->renderFormComment(null, $currentCategory);
            $clusterPostCount = (int) $em->getRepository(News::class)
                ->createQueryBuilder('n')
                ->select('COUNT(DISTINCT n.id)')
                ->leftJoin('n.category', 't')
                ->where('t.id IN (:listCategoriesIds)')
                ->andWhere('n.status = :status')
                ->andWhere('n.postType = :postType')
                ->setParameter('listCategoriesIds', array_values(array_unique($listCategoriesIds)))
                ->setParameter('status', News::STATUS_PUBLISHED)
                ->setParameter('postType', 'post')
                ->getQuery()
                ->getSingleScalarResult();

            $archiveUrl = !empty($level2)
                ? $this->generateUrl('list_category_articles', array('level1' => $level1, 'level2' => $level2))
                : $this->generateUrl('news_category_articles', array('level1' => $level1));

            $rawLandingContent = (string) $currentCategory->getContent();
            $hasEmbeddedShortcode = $this->hasEmbeddedPostShortcode($rawLandingContent);
            $lazyLandingHtml = $this->lazyloadHtmlContent(
                $rawLandingContent,
                (string) ($currentCategory->getTitleLandingPage() ?: $currentCategory->getName())
            );
            $embeddedPostIds = $this->extractEmbeddedPostIds($rawLandingContent);
            if ($hasEmbeddedShortcode && $this->shortcodeRenderer) {
                $renderedSc = $this->shortcodeRenderer->renderWithTracking(
                    $lazyLandingHtml,
                    null,
                    (int) $currentCategory->getId()
                );
                $lazyLandingHtml = $renderedSc['html'];
                $embeddedPostIds = array_values(array_unique(array_merge($embeddedPostIds, $renderedSc['postIds'])));
            }
            $uniqueCatIds = array_values(array_unique($listCategoriesIds));

            // Always surface local/pricing 1_column sub-landings directly from Pillar Hub (excluding shortcode duplicates)
            $localAreaPosts = $this->findCategoryLocalLandingPosts($uniqueCatIds, $embeddedPostIds, 12);
            // Only render automatic 6-card cluster grid when editor has not curated [bai_viet] in body
            $clusterFeaturedPosts = $hasEmbeddedShortcode
                ? array()
                : $this->findCategoryFeaturedClusterPosts($uniqueCatIds, $embeddedPostIds, 6);
            $siblingLandingCategories = $this->findSiblingOrChildLandingCategories($currentCategory, 6);

            return $this->render('news/landing.html.twig', [
                'baseUrl' => $baseUrl,
                'archiveUrl' => $archiveUrl,
                'clusterPostCount' => $clusterPostCount,
                'hasEmbeddedShortcode' => $hasEmbeddedShortcode,
                'localAreaPosts' => $localAreaPosts,
                'clusterFeaturedPosts' => $clusterFeaturedPosts,
                'siblingLandingCategories' => $siblingLandingCategories,
                'category' => $currentCategory,
                'contentsLazy' => $lazyLandingHtml,
                'rating' => $rating['display'],
                'ratingPercent' => $rating['percent'],
                'ratingValue' => $rating['value'],
                'ratingCount' => $rating['count'],
                'comments' => $comments,
                'commentThreads' => $commentThreads,
                'form' => $form->createView(),
            ]);
        }

        $ordering = $this->resolveCategoryOrdering($currentCategory, $category);

        $query = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->select('DISTINCT n')
            ->leftJoin('n.category', 't')
            ->where('t.id IN (:listCategoriesIds)')
            ->andWhere('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->setParameter('listCategoriesIds', array_values(array_unique($listCategoriesIds)))
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->orderBy('n.' . $ordering['field'], $ordering['direction'])
            ->getQuery();

        $paginator = $this->get('knp_paginator');
        $pagination = $paginator->paginate(
            $query,
            max(1, (int) $page),
            $this->get('settings_manager')->get('numberRecordOnPage') ?: 10
        );

        return $this->render('news/list.html.twig', [
            'baseUrl' => $baseUrl,
            'category' => $currentCategory,
            'listCategories' => count($listCategories) > 0 ? $listCategories : NULL,
            'pagination' => $pagination
        ]);
    }

    /**
     * Render paginated cluster article archive (/bai-viet) for a landing-page category.
     * SEO policy: noindex, follow + self-referencing canonical + internal link back to Pillar page.
     * Non-landing categories 301 redirect to their primary category URL to avoid duplicate content.
     */
    public function listArticlesAction($level1, $level2 = null, $page = 1)
    {
        $em = $this->getDoctrine()->getManager();
        $categoryRepository = $em->getRepository(NewsCategory::class);
        $category = $categoryRepository->findOneBy(array('url' => $level1, 'enable' => true));

        if (!$category) {
            throw $this->createNotFoundException("The item does not exist");
        }

        $currentCategory = $category;
        $listCategories = array();
        $listCategoriesIds = array($category->getId());

        if (!empty($level2)) {
            $subCategory = $categoryRepository->findOneBy(array('url' => $level2, 'enable' => true));

            if (!$subCategory) {
                throw $this->createNotFoundException("The item does not exist");
            }

            if (!is_object($subCategory->getParentcat()) || $subCategory->getParentcat()->getId() != $category->getId()) {
                return $this->redirectToRoute('homepage', [], 301);
            }

            $currentCategory = $subCategory;
            $listCategoriesIds = array($subCategory->getId());
        } else {
            $listCategories = $categoryRepository
                ->createQueryBuilder('c')
                ->where('c.parentcat = :parentcat')
                ->andWhere('c.enable = :enabled')
                ->setParameter('parentcat', $category)
                ->setParameter('enabled', true)
                ->orderBy('c.name', 'ASC')
                ->getQuery()
                ->getResult();

            foreach ($listCategories as $value) {
                $listCategoriesIds[] = $value->getId();
            }
        }

        $pillarUrl = !empty($level2)
            ? $this->generateUrl('list_category', array('level1' => $level1, 'level2' => $level2), UrlGeneratorInterface::ABSOLUTE_URL)
            : $this->generateUrl('news_category', array('level1' => $level1), UrlGeneratorInterface::ABSOLUTE_URL);

        // Non-landing categories already list their posts at the primary URL -> 301 redirect to avoid duplication
        if (trim((string) $currentCategory->getContent()) === '') {
            return $this->redirect($pillarUrl, 301);
        }

        $currentPage = max(1, (int) $page);
        $baseUrl = !empty($level2)
            ? $this->generateUrl('list_category_articles', array('level1' => $level1, 'level2' => $level2), UrlGeneratorInterface::ABSOLUTE_URL)
            : $this->generateUrl('news_category_articles', array('level1' => $level1), UrlGeneratorInterface::ABSOLUTE_URL);
        $canonicalUrl = $currentPage > 1 ? ($baseUrl . '/' . $currentPage) : $baseUrl;

        $ordering = $this->resolveCategoryOrdering($currentCategory, $category);

        $query = $em->getRepository(News::class)
            ->createQueryBuilder('n')
            ->select('DISTINCT n')
            ->leftJoin('n.category', 't')
            ->where('t.id IN (:listCategoriesIds)')
            ->andWhere('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->setParameter('listCategoriesIds', array_values(array_unique($listCategoriesIds)))
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('postType', 'post')
            ->orderBy('n.' . $ordering['field'], $ordering['direction'])
            ->getQuery();

        $paginator = $this->get('knp_paginator');
        $pagination = $paginator->paginate(
            $query,
            $currentPage,
            $this->get('settings_manager')->get('numberRecordOnPage') ?: 10
        );

        return $this->render('news/list.html.twig', [
            'baseUrl' => $baseUrl,
            'canonicalUrl' => $canonicalUrl,
            'pillarUrl' => $pillarUrl,
            'isLandingArchive' => true,
            'category' => $currentCategory,
            'listCategories' => count($listCategories) > 0 ? $listCategories : NULL,
            'pagination' => $pagination,
        ]);
    }

    private function resolveCategoryOrdering(NewsCategory $currentCategory, NewsCategory $parentCategory)
    {
        $sortBy = $currentCategory->getSortBy() ?: $parentCategory->getSortBy();
        $orderingData = $sortBy ? json_decode($sortBy, true) : null;

        if (!is_array($orderingData) || count($orderingData) === 0) {
            $orderingData = array('createdAt' => 'DESC');
        }

        $field = key($orderingData);
        $direction = strtoupper((string) current($orderingData));
        $allowedFields = array(
            'createdAt' => 'createdAt',
            'updatedAt' => 'updatedAt',
            'publishedAt' => 'publishedAt',
            'ordering' => 'ordering',
            'viewCounts' => 'viewCounts',
            'title' => 'title',
            'name' => 'title',
            'id' => 'id',
        );

        if (!isset($allowedFields[$field])) {
            $field = 'createdAt';
        }

        if (!in_array($direction, array('ASC', 'DESC'), true)) {
            $direction = 'DESC';
        }

        return array(
            'field' => $allowedFields[$field],
            'direction' => $direction,
        );
    }

    /**
     * @Route("{slug}.html",
     *      defaults={"_format"="html"},
     *      name="news_show",
     *      requirements={
     *          "slug": "[^/\.]++"
     *      })
     */
    public function showAction($slug, Request $request, NewsViewTracker $viewTracker)
    {
        $previewToken = $request->query->get('preview_token');
        $em = $this->getDoctrine()->getManager();
        $postRepository = $em->getRepository(News::class);

        if ($previewToken) {
            if (!$this->isValidPreviewToken($previewToken)) {
                throw $this->createNotFoundException("The item does not exist");
            }

            // Secure preview: only accessible with a valid token.
            $post = $postRepository->createQueryBuilder('n')
                ->leftJoin('n.category', 'c')
                ->addSelect('c')
                ->where('n.previewToken = :previewToken')
                ->andWhere('n.url = :slug')
                ->setParameter('previewToken', $previewToken)
                ->setParameter('slug', $slug)
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        } else {
            // Normal access: only published content.
            $post = $postRepository->createQueryBuilder('n')
                ->leftJoin('n.category', 'c')
                ->addSelect('c')
                ->where('n.url = :slug')
                ->andWhere('n.status = :status')
                ->setParameter('slug', $slug)
                ->setParameter('status', News::STATUS_PUBLISHED)
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        }

        if (!$post) {
            throw $this->createNotFoundException("The item does not exist");
        }

        $viewCookie = $viewTracker->track($post, $request);

        $category = $this->resolvePrimaryCategory($post, $request->query->get('cat'));
        $categoryPrimary = $category ? $category->getId() : 0;

        // Get the list comment for post
        $comments = $this->findApprovedComments($post);
        $commentThreads = $this->buildCommentThreads($comments);

        // Render form comment for post.
        $form = $this->renderFormComment($post);

        // Render form rating for post.
        $formRating = $this->createFormBuilder(null, array(
            'csrf_protection' => false,
        ))
            ->setAction($this->generateUrl('rating'))
            ->add('rating', RatingType::class)
            ->getForm();

        $rating = $this->getRatingSummary($post);

        // Init breadcrum for the post
        $breadcrumbs = $this->buildBreadcrums(null, $post, null, $categoryPrimary);

        // Filter content to support Lazy Loading, SSR heading IDs, and tracked shortcode deduplication
        $contentsLazy = $this->lazyloadContent($post);
        $embeddedPostIds = $this->extractEmbeddedPostIds($post->getContents());
        if ($this->shortcodeRenderer && $this->hasEmbeddedPostShortcode($contentsLazy)) {
            $renderedSc = $this->shortcodeRenderer->renderWithTracking(
                $contentsLazy,
                (int) $post->getId(),
                $category ? (int) $category->getId() : null
            );
            $contentsLazy = $renderedSc['html'];
            $embeddedPostIds = array_values(array_unique(array_merge($embeddedPostIds, $renderedSc['postIds'])));
        }
        $relatedNews = $category ? $this->findRelatedNews($post, $category, 6, $embeddedPostIds) : array();
        $articleBody = $this->strip_tags_content($contentsLazy);

        $qAs = $post->getQa();
        $imageSize = $this->getPostImageSize($post);
        if ($post->isPage()) {
            $template = 'news/page.html.twig';
        } elseif ($post->getTemplate() === '1_column') {
            $template = 'news/show_landing.html.twig';
        } else {
            $template = 'news/show.html.twig';
        }
        $parameters = array(
            'post' => $post,
            'qAs' => !empty($qAs) ? json_decode($qAs) : NULL,
            'contentsLazy' => $contentsLazy,
            'form' => $form->createView(),
            'formRating' => $formRating->createView(),
            'rating' => $rating['display'],
            'ratingPercent' => $rating['percent'],
            'ratingValue' => $rating['value'],
            'ratingCount' => $rating['count'],
            'comments' => $comments,
            'commentThreads' => $commentThreads,
            'imageSize' => $imageSize,
        );

        if ($post->isPage()) {
            $pageAncestors = array();
            $visited = $post->getId() ? array($post->getId() => true) : array();
            $cursor = $post->getParent();
            while ($cursor !== null) {
                $cursorId = $cursor->getId();
                if ($cursorId && isset($visited[$cursorId])) {
                    break;
                }
                if ($cursorId) {
                    $visited[$cursorId] = true;
                }
                $pageAncestors[] = array(
                    'name' => $cursor->getTitle(),
                    'url' => $cursor->getStatus() === News::STATUS_PUBLISHED
                        ? $this->generateUrl('news_show', array('slug' => $cursor->getUrl()))
                        : null,
                );
                $cursor = $cursor->getParent();
            }
            $parameters['pageAncestors'] = array_reverse($pageAncestors);
        } else {
            $cleanWords = preg_split('/\s+/u', trim((string) $articleBody), -1, PREG_SPLIT_NO_EMPTY);
            $parameters['articleBody'] = $articleBody;
            $parameters['wordCount'] = is_array($cleanWords) ? count($cleanWords) : 0;
            $parameters['relatedNews'] = !empty($relatedNews) ? $relatedNews : NULL;
            $parameters['category'] = $category;

            if ($template === 'news/show.html.twig') {
                $excludeIds = array_merge(array($post->getId()), $embeddedPostIds);
                foreach ($relatedNews as $relPost) {
                    $excludeIds[] = $relPost->getId();
                }

                $parameters['popularNews'] = $this->findSidebarNews($excludeIds, 'popular', 5);
                $parameters['recentNews'] = $this->findSidebarNews($excludeIds, 'recent', 5);
            }
        }

        $response = $this->render($template, $parameters);

        if ($viewCookie) {
            $response->headers->setCookie($viewCookie);
        }

        return $response;
    }

    private function isValidPreviewToken($previewToken)
    {
        return is_string($previewToken) && preg_match('/^[a-f0-9]{32,64}$/i', $previewToken);
    }

    private function resolvePrimaryCategory(News $post, $categoryParam = null)
    {
        $categoryRepository = $this->getDoctrine()->getRepository(NewsCategory::class);

        if ($categoryParam) {
            $category = ctype_digit((string) $categoryParam)
                ? $categoryRepository->find((int) $categoryParam)
                : $categoryRepository->findOneByUrl($categoryParam);

            if ($category) {
                return $category;
            }
        }

        if ($post->getCategoryPrimary() > 0) {
            $category = $categoryRepository->find($post->getCategoryPrimary());

            if ($category) {
                return $category;
            }
        }

        if (!$post->getCategory()->isEmpty()) {
            return $post->getCategory()->first();
        }

        return null;
    }

    private function findRelatedNews(News $post, $category, $limit = 6, array $extraExcludeIds = array())
    {
        if (!$category instanceof NewsCategory) {
            return array();
        }

        $repo = $this->getDoctrine()->getRepository(News::class);
        $currentId = (int) $post->getId();
        $postType = $post->getPostType();
        $isOneColumnLanding = ($post->getTemplate() === '1_column');

        $excludeIds = array_values(array_unique(array_merge(
            array($currentId),
            array_filter(array_map('intval', $extraExcludeIds))
        )));

        // 1. Lightweight scalar fetch of indexed sibling posts in primary category
        $rows = $repo->createQueryBuilder('r')
            ->select('r.id, r.title, r.viewCounts, r.publishedAt, r.createdAt, r.template')
            ->innerJoin('r.category', 't')
            ->where('t.id = :catId')
            ->andWhere('r.id NOT IN (:excludeIds)')
            ->andWhere('r.postType = :postType')
            ->andWhere('r.status = :status')
            ->andWhere('r.isIndex = :isIndex')
            ->setParameter('catId', $category->getId())
            ->setParameter('excludeIds', $excludeIds)
            ->setParameter('postType', $postType)
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('isIndex', true)
            ->orderBy('r.id', 'ASC')
            ->getQuery()
            ->getArrayResult();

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

        if (!empty($rows)) {
            // For 1_column Local/Pricing Landing Pages, ring-link peer 1_column landing pages first
            $ringPool = $rows;
            if ($isOneColumnLanding) {
                $peerLandings = array_values(array_filter($rows, function ($row) {
                    return isset($row['template']) && $row['template'] === '1_column';
                }));
                if (!empty($peerLandings)) {
                    $ringPool = $peerLandings;
                }
            }

            $prevRows = array();
            $nextRows = array();
            foreach ($ringPool as $row) {
                if ((int) $row['id'] < $currentId) {
                    $prevRows[] = $row;
                } else {
                    $nextRows[] = $row;
                }
            }
            // Nearest previous first
            $prevNearest = array_reverse($prevRows);

            // A. Ring Internal Linking (3 deterministic slots: 2 nearest prev + 1 nearest next, with wrap-around)
            $ringTarget = min(3, $limit);
            $prevPicked = 0;
            foreach ($prevNearest as $row) {
                if ($prevPicked >= 2) {
                    break;
                }
                if ($addId($row['id'])) {
                    $prevPicked++;
                }
            }
            if (!empty($nextRows)) {
                $addId($nextRows[0]['id']);
            }
            // Wrap-around if near start/end of category so every post has 3 ring neighbors
            if (count($selectedIds) < $ringTarget) {
                foreach (array_reverse($nextRows) as $row) {
                    if (count($selectedIds) >= $ringTarget) {
                        break;
                    }
                    $addId($row['id']);
                }
            }
            if (count($selectedIds) < $ringTarget) {
                foreach ($prevRows as $row) {
                    if (count($selectedIds) >= $ringTarget) {
                        break;
                    }
                    $addId($row['id']);
                }
            }

            // B. Semantic Title Relevance + Popularity (2 deterministic slots for GEO / Topic Cluster coherence)
            $postTokens = $this->extractVietnameseTokens($post->getTitle());
            $scored = array();
            foreach ($rows as $row) {
                $rid = (int) $row['id'];
                if (isset($selectedMap[$rid])) {
                    continue;
                }
                $candTokens = $this->extractVietnameseTokens($row['title']);
                $overlap = !empty($postTokens) && !empty($candTokens)
                    ? count(array_intersect($postTokens, $candTokens))
                    : 0;
                $views = max(0, (int) $row['viewCounts']);
                $score = ($overlap * 10.0) + (log10(max(1, $views)) * 2.0);
                $scored[] = array(
                    'id' => $rid,
                    'score' => $score,
                    'views' => $views,
                    'ts' => $this->resolvePostTimestamp($row),
                );
            }

            usort($scored, function ($a, $b) {
                if ($a['score'] !== $b['score']) {
                    return $b['score'] <=> $a['score'];
                }
                if ($a['views'] !== $b['views']) {
                    return $b['views'] <=> $a['views'];
                }
                return $b['id'] <=> $a['id'];
            });

            $semanticPicked = 0;
            $semanticTarget = max(0, $limit - 1 - count($selectedIds));
            foreach ($scored as $item) {
                if ($semanticPicked >= $semanticTarget) {
                    break;
                }
                if ($addId($item['id'])) {
                    $semanticPicked++;
                }
            }

            // C. Freshness slot (1 newest remaining post in category)
            if (count($selectedIds) < $limit && !empty($scored)) {
                usort($scored, function ($a, $b) {
                    if ($a['ts'] !== $b['ts']) {
                        return $b['ts'] <=> $a['ts'];
                    }
                    return $b['id'] <=> $a['id'];
                });
                foreach ($scored as $item) {
                    if (count($selectedIds) >= $limit) {
                        break;
                    }
                    $addId($item['id']);
                }
            }
        }

        // D. Cluster Fallback: sibling categories sharing same parentcat if primary category has < $limit posts
        if (count($selectedIds) < $limit) {
            $fallbackCatIds = array();
            $parentCat = $category->getParentcat();
            if ($parentCat instanceof NewsCategory) {
                $siblingRows = $this->getDoctrine()->getRepository(NewsCategory::class)->createQueryBuilder('c')
                    ->select('c.id')
                    ->where('c.parentcat = :parent')
                    ->andWhere('c.enable = :enabled')
                    ->andWhere('c.id <> :selfCat')
                    ->setParameter('parent', $parentCat)
                    ->setParameter('enabled', true)
                    ->setParameter('selfCat', $category->getId())
                    ->getQuery()
                    ->getArrayResult();
                foreach ($siblingRows as $sRow) {
                    $fallbackCatIds[] = (int) $sRow['id'];
                }
            }
            foreach ($post->getCategory() as $postCat) {
                if ($postCat instanceof NewsCategory && $postCat->getId() !== $category->getId()) {
                    $fallbackCatIds[] = (int) $postCat->getId();
                }
            }
            $fallbackCatIds = array_values(array_unique($fallbackCatIds));

            if (!empty($fallbackCatIds)) {
                $exclude = array_values(array_unique(array_merge($excludeIds, $selectedIds)));
                $fallbackRows = $repo->createQueryBuilder('r')
                    ->select('DISTINCT r.id, r.viewCounts')
                    ->innerJoin('r.category', 't')
                    ->where('t.id IN (:catIds)')
                    ->andWhere('r.id NOT IN (:excludeIds)')
                    ->andWhere('r.postType = :postType')
                    ->andWhere('r.status = :status')
                    ->andWhere('r.isIndex = :isIndex')
                    ->setParameter('catIds', $fallbackCatIds)
                    ->setParameter('excludeIds', $exclude)
                    ->setParameter('postType', $postType)
                    ->setParameter('status', News::STATUS_PUBLISHED)
                    ->setParameter('isIndex', true)
                    ->orderBy('r.viewCounts', 'DESC')
                    ->addOrderBy('r.id', 'DESC')
                    ->setMaxResults($limit - count($selectedIds))
                    ->getQuery()
                    ->getArrayResult();

                foreach ($fallbackRows as $fRow) {
                    $addId($fRow['id']);
                }
            }
        }

        if (empty($selectedIds)) {
            return array();
        }

        // 2. Hydrate only the final 6 entities in 1 query with eager category join, preserving exact slot order
        return $this->hydrateNewsByOrderedIds($selectedIds);
    }

    private function findCategoryLocalLandingPosts(array $categoryIds, array $excludeIds = array(), $limit = 12)
    {
        if (empty($categoryIds)) {
            return array();
        }

        $qb = $this->getDoctrine()->getRepository(News::class)->createQueryBuilder('r')
            ->select('DISTINCT r.id')
            ->innerJoin('r.category', 't')
            ->where('t.id IN (:catIds)')
            ->andWhere('r.postType = :postType')
            ->andWhere('r.status = :status')
            ->andWhere('r.isIndex = :isIndex')
            ->andWhere('r.template = :tpl')
            ->setParameter('catIds', $categoryIds)
            ->setParameter('postType', 'post')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('isIndex', true)
            ->setParameter('tpl', '1_column')
            ->orderBy('r.viewCounts', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults($limit);

        $excludeIds = array_values(array_unique(array_filter(array_map('intval', $excludeIds))));
        if (!empty($excludeIds)) {
            $qb->andWhere('r.id NOT IN (:excludeIds)')
                ->setParameter('excludeIds', $excludeIds);
        }

        $ids = array_map(function ($row) {
            return (int) $row['id'];
        }, $qb->getQuery()->getArrayResult());

        return $this->hydrateNewsByOrderedIds($ids);
    }

    private function findCategoryFeaturedClusterPosts(array $categoryIds, array $excludeIds = array(), $limit = 6)
    {
        if (empty($categoryIds)) {
            return array();
        }

        $qb = $this->getDoctrine()->getRepository(News::class)->createQueryBuilder('r')
            ->select('DISTINCT r.id, r.viewCounts, r.publishedAt, r.createdAt, r.template')
            ->innerJoin('r.category', 't')
            ->where('t.id IN (:catIds)')
            ->andWhere('r.postType = :postType')
            ->andWhere('r.status = :status')
            ->andWhere('r.isIndex = :isIndex')
            ->setParameter('catIds', $categoryIds)
            ->setParameter('postType', 'post')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('isIndex', true);

        $excludeIds = array_values(array_unique(array_filter(array_map('intval', $excludeIds))));
        if (!empty($excludeIds)) {
            $qb->andWhere('r.id NOT IN (:excludeIds)')
                ->setParameter('excludeIds', $excludeIds);
        }

        $rows = $qb->getQuery()->getArrayResult();
        if (empty($rows)) {
            return array();
        }

        // Deduplicate rows by ID (in case post belongs to multiple categories in $categoryIds)
        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $candidates = array_values($byId);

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

        // 1. Prioritize up to 3 sub-landing pages (1_column) by viewCounts DESC
        $localRows = array_values(array_filter($candidates, function ($r) {
            return isset($r['template']) && $r['template'] === '1_column';
        }));
        usort($localRows, function ($a, $b) {
            return ((int) $b['viewCounts'] <=> (int) $a['viewCounts']) ?: ((int) $b['id'] <=> (int) $a['id']);
        });
        $localPicked = 0;
        foreach ($localRows as $r) {
            if ($localPicked >= 3) {
                break;
            }
            if ($addId($r['id'])) {
                $localPicked++;
            }
        }

        // 2. Reserve 1 freshness slot, fill remaining slots with highest viewCounts guides
        usort($candidates, function ($a, $b) {
            return ((int) $b['viewCounts'] <=> (int) $a['viewCounts']) ?: ((int) $b['id'] <=> (int) $a['id']);
        });
        $popularTarget = max(0, $limit - 1);
        foreach ($candidates as $r) {
            if (count($selectedIds) >= $popularTarget) {
                break;
            }
            $addId($r['id']);
        }

        // 3. Last slot: newest remaining post in cluster
        usort($candidates, function ($a, $b) {
            $tsDiff = $this->resolvePostTimestamp($b) <=> $this->resolvePostTimestamp($a);
            return $tsDiff !== 0 ? $tsDiff : ((int) $b['id'] <=> (int) $a['id']);
        });
        foreach ($candidates as $r) {
            if (count($selectedIds) >= $limit) {
                break;
            }
            $addId($r['id']);
        }

        return $this->hydrateNewsByOrderedIds($selectedIds);
    }

    private function findSiblingOrChildLandingCategories(NewsCategory $category, $limit = 6)
    {
        $repo = $this->getDoctrine()->getRepository(NewsCategory::class);
        $parent = $category->getParentcat();

        $qb = $repo->createQueryBuilder('c')
            ->leftJoin('c.parentcat', 'p')->addSelect('p')
            ->where('c.enable = :enabled')
            ->andWhere('c.isIndex = :isIndex')
            ->andWhere('c.id <> :selfId')
            ->andWhere('c.content IS NOT NULL')
            ->andWhere("TRIM(c.content) <> ''")
            ->setParameter('enabled', true)
            ->setParameter('isIndex', true)
            ->setParameter('selfId', $category->getId())
            ->orderBy('c.id', 'ASC')
            ->setMaxResults($limit);

        if ($parent instanceof NewsCategory) {
            // Child landing page: link horizontally to sibling service landing pages
            $qb->andWhere('c.parentcat = :parent')
                ->setParameter('parent', $parent);
        } else {
            // Root landing page (e.g. /xay-dung, /sua-chua-nha): link down to child service landing pages
            $qb->andWhere('c.parentcat = :selfParent')
                ->setParameter('selfParent', $category);
        }

        return $qb->getQuery()->getResult();
    }

    private function hydrateNewsByOrderedIds(array $orderedIds)
    {
        if (empty($orderedIds)) {
            return array();
        }

        $hydrated = $this->getDoctrine()->getRepository(News::class)->createQueryBuilder('r')
            ->leftJoin('r.category', 'c')->addSelect('c')
            ->where('r.id IN (:ids)')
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

    private function hasEmbeddedPostShortcode($content)
    {
        if (!$content) {
            return false;
        }

        return preg_match('/\[bai_viet(?:\s[^\]]*)?\]/iu', (string) $content) === 1;
    }

    private function extractEmbeddedPostIds($content)
    {
        if (!$content || !preg_match_all('/\[bai_viet(?:\s[^\]]*)?\]/iu', (string) $content, $matches)) {
            return array();
        }

        $ids = array();
        foreach ($matches[0] as $shortcode) {
            if (preg_match_all('/\b(?:bai_viet|ids?)\s*=\s*["\']([^"\']+)["\']/iu', $shortcode, $attrMatches)) {
                foreach ($attrMatches[1] as $raw) {
                    foreach (preg_split('/[\s,]+/', trim($raw)) as $part) {
                        $val = (int) $part;
                        if ($val > 0) {
                            $ids[$val] = $val;
                        }
                    }
                }
            }
        }

        return array_values($ids);
    }

    private function findSidebarNews(array $excludeIds, $mode = 'recent', $limit = 5)
    {
        $repo = $this->getDoctrine()->getRepository(News::class);
        $qb = $repo->createQueryBuilder('r')
            ->select('r.id')
            ->where('r.postType = :postType')
            ->andWhere('r.status = :status')
            ->andWhere('r.isIndex = :isIndex')
            ->setParameter('postType', 'post')
            ->setParameter('status', News::STATUS_PUBLISHED)
            ->setParameter('isIndex', true)
            ->setMaxResults($limit);

        $excludeIds = array_values(array_unique(array_filter(array_map('intval', $excludeIds))));
        if (!empty($excludeIds)) {
            $qb->andWhere('r.id NOT IN (:excludeIds)')
                ->setParameter('excludeIds', $excludeIds);
        }

        if ($mode === 'popular') {
            $qb->orderBy('r.viewCounts', 'DESC')
                ->addOrderBy('r.id', 'DESC');
        } else {
            $qb->addSelect('COALESCE(r.publishedAt, r.createdAt) AS HIDDEN sortDate')
                ->orderBy('sortDate', 'DESC')
                ->addOrderBy('r.id', 'DESC');
        }

        $idRows = $qb->getQuery()->getArrayResult();
        $ids = array();
        foreach ($idRows as $row) {
            $ids[] = (int) $row['id'];
        }

        if (empty($ids)) {
            return array();
        }

        $hydrated = $repo->createQueryBuilder('r')
            ->leftJoin('r.category', 'c')->addSelect('c')
            ->where('r.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $byId = array();
        foreach ($hydrated as $entity) {
            $byId[$entity->getId()] = $entity;
        }

        $ordered = array();
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        return $ordered;
    }

    private function extractVietnameseTokens($text)
    {
        $text = mb_strtolower((string) $text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);
        $parts = preg_split('/\s+/u', trim((string) $text));
        if (!$parts) {
            return array();
        }

        static $stopWords = array(
            'là' => true, 'của' => true, 'và' => true, 'cho' => true, 'với' => true,
            'tại' => true, 'các' => true, 'những' => true, 'một' => true, 'khi' => true,
            'cần' => true, 'nên' => true, 'để' => true, 'trong' => true, 'về' => true,
            'có' => true, 'không' => true, 'được' => true, 'hay' => true, 'theo' => true,
            'từ' => true, 'bạn' => true, 'như' => true, 'thế' => true, 'nào' => true,
            'tốt' => true, 'nhất' => true, 'mới' => true, 'chi' => true, 'tiết' => true,
            '2022' => true, '2023' => true, '2024' => true, '2025' => true, '2026' => true,
            '2027' => true, 'tp' => true, 'hcm' => true, 'tphcm' => true,
        );

        $tokens = array();
        foreach ($parts as $word) {
            if (mb_strlen($word, 'UTF-8') < 2 || isset($stopWords[$word])) {
                continue;
            }
            $tokens[$word] = $word;
        }

        return array_values($tokens);
    }

    private function resolvePostTimestamp(array $row)
    {
        $dt = isset($row['publishedAt']) && $row['publishedAt'] instanceof \DateTimeInterface
            ? $row['publishedAt']
            : (isset($row['createdAt']) && $row['createdAt'] instanceof \DateTimeInterface ? $row['createdAt'] : null);

        return $dt ? $dt->getTimestamp() : 0;
    }

    private function findApprovedComments(News $post)
    {
        return $this->getDoctrine()
            ->getRepository(Comment::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.parent', 'parentComment')
            ->addSelect('parentComment')
            ->where('c.news = :news')
            ->andWhere('c.approved = :approved')
            ->setParameter('news', $post)
            ->setParameter('approved', true)
            ->orderBy('c.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function findApprovedCommentsByCategory(NewsCategory $category)
    {
        return $this->getDoctrine()
            ->getRepository(Comment::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.parent', 'parentComment')
            ->addSelect('parentComment')
            ->where('c.category = :category')
            ->andWhere('c.approved = :approved')
            ->setParameter('category', $category)
            ->setParameter('approved', true)
            ->orderBy('c.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function getRatingSummary(News $post)
    {
        return $this->getRatingSummaryByTarget((int) $post->getId(), Rating::TARGET_NEWS);
    }

    private function getRatingSummaryByTarget(int $targetId, string $targetType = Rating::TARGET_NEWS): array
    {
        $rating = $this->getDoctrine()->getManager()->createQuery(
            'SELECT AVG(r.rating) as ratingValue, COUNT(r) as ratingCount
            FROM App\Entity\Rating r
            WHERE r.news_id = :target_id AND r.targetType = :target_type'
        )
            ->setParameter('target_id', $targetId)
            ->setParameter('target_type', $targetType)
            ->setMaxResults(1)
            ->getOneOrNullResult();

        $value = !empty($rating['ratingValue']) ? (float) $rating['ratingValue'] : 0;
        $count = !empty($rating['ratingCount']) ? (int) $rating['ratingCount'] : 0;
        $percent = $value > 0 ? number_format(($value * 100) / 5, 2) : '0';

        return array(
            'display' => $value > 0 ? str_replace('.0', '', number_format($value, 1)) : 0,
            'percent' => str_replace('.00', '', $percent),
            'value' => round($value),
            'count' => $count,
        );
    }

    private function getPostImageSize(News $post)
    {
        $imagePath = $this->helper->asset($post, 'imageFile');

        if (!$imagePath) {
            return false;
        }

        $imagePath = ltrim($imagePath, '/');
        $candidates = array(
            $this->get('kernel')->getProjectDir() . '/public/' . $imagePath,
            $imagePath,
        );

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return @getimagesize($candidate);
            }
        }

        return false;
    }

    private function buildCommentThreads(array $comments)
    {
        $threads = array();
        $rootIndexes = array();

        foreach ($comments as $comment) {
            $parent = $comment->getParent();

            if (!$parent) {
                $rootIndexes[$comment->getId()] = count($threads);
                $threads[] = array(
                    'comment' => $comment,
                    'replies' => array(),
                );
            }
        }

        foreach ($comments as $comment) {
            $parent = $comment->getParent();

            if (!$parent) {
                continue;
            }

            $parentId = $parent->getId();

            if (isset($rootIndexes[$parentId])) {
                $threads[$rootIndexes[$parentId]]['replies'][] = $comment;
            }
        }

        return $threads;
    }

    private function strip_tags_content($string)
    {
        // ----- remove HTML TAGs -----
        $string = preg_replace('/<[^>]*>/', ' ', $string);
        // ----- remove control characters ----- 
        $string = str_replace("\r", '', $string);
        $string = str_replace("\n", ' ', $string);
        $string = str_replace("\t", ' ', $string);
        $string = str_replace("10E3 Đường 30, P. Tân Phong, Quận 7, TP.HCM", 'A45 Đường Số 2, KDC Kim Sơn, P. Tân Phong, Quận 7, TP HCM', $string);
        $string = str_replace("A45 Đường Số 2, KDC Kim Sơn, P. Tân Phong, Quận 7, TP HCM", '95/121 Đường Lê Văn Lương, P. Tân Hưng, TP.HCM', $string);
        // ----- remove multiple spaces -----
        $string = trim(preg_replace('/ {2,}/', ' ', $string));

        return $string;
    }

    private function lazyloadContent($post)
    {
        return $this->lazyloadHtmlContent((string) $post->getContents(), (string) $post->getTitle());
    }

    private function lazyloadHtmlContent($content, $fallbackAlt = '')
    {
        // Return early if no content
        if (empty($content)) {
            return '';
        }

        // Protect lone "<" characters that are not part of HTML tags
        // Match "<" followed by a digit, space, or other non-tag characters
        $placeholder = '___LESS_THAN_PLACEHOLDER___';
        $content = preg_replace('/<(?=[0-9\s\-\+\=\.\,])/', $placeholder, $content);

        $dom = new \DOMDocument();

        // set error level
        $internalErrors = libxml_use_internal_errors(true);

        // Wrap content to preserve structure and handle UTF-8 properly
        $wrappedContent = '<div id="lazyload-wrapper">' . $content . '</div>';
        $dom->loadHTML(
            '<?xml encoding="UTF-8">' . $wrappedContent,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        // Remove the XML declaration that was added
        foreach ($dom->childNodes as $item) {
            if ($item->nodeType == XML_PI_NODE) {
                $dom->removeChild($item);
            }
        }

        // Restore error level
        libxml_use_internal_errors($internalErrors);

        $imgs = $dom->getElementsByTagName('img');

        foreach ($imgs as $img) {
            $src = $img->getAttribute('src');
            $alt = $img->getAttribute('alt');
            $width = null;
            $height = null;

            if (preg_match('#^/(?!/)#', $src)) {
                $path = parse_url($src, PHP_URL_PATH) ?: $src;
                $relPath = ltrim((string) $path, '/');
                $diskPath = @file_exists($relPath) ? $relPath : (@file_exists('public/' . $relPath) ? 'public/' . $relPath : $relPath);
                $imageSize = @getimagesize($diskPath);
                $width = $imageSize[0] ?? null;
                $height = $imageSize[1] ?? null;

                $webpSrc = $this->convertImages->webpConvert2($path, '');
                if (!is_bool($webpSrc) && $webpSrc !== '') {
                    $img->setAttribute('src', '/' . ltrim($webpSrc, '/'));
                }
            }

            $img->setAttribute('loading', 'lazy');
            $img->setAttribute('alt', !empty($alt) ? $alt : $fallbackAlt);
            $img->setAttribute('width', !empty($width) ? ($width > 900 ? 900 : $width) : 500);
            $img->setAttribute('height', !empty($height) ? ($width > 900 ? round(($height * 900) / $width) : $height) : 500);
        }

        // Gắn thuộc tính id tĩnh cho các thẻ heading (h2, h3, h4) chưa có id từ Admin
        // giúp Googlebot / AI Crawlers đọc đúng cấu trúc & neo nhảy (#anchor) ngay trên HTML SSR.
        $this->assignHeadingIds($dom, $placeholder);

        // Xuất từng node con của div bọc ngoài bằng saveHTML($node) để giữ nguyên UTF-8,
        // tránh DOMDocument::saveHTML() mã hóa tiếng Việt có dấu thành &oacute; / &#7855;...
        $wrapper = (new \DOMXPath($dom))->query('//div[@id="lazyload-wrapper"]')->item(0);
        $newContent = '';
        if ($wrapper) {
            foreach ($wrapper->childNodes as $child) {
                $newContent .= $dom->saveHTML($child);
            }
        }
        
        // Clean up any remaining DOCTYPE, html, head, body tags
        $newContent = preg_replace('/^<!DOCTYPE[^>]*>/i', '', $newContent);
        $newContent = preg_replace('/<\/?html[^>]*>/i', '', $newContent);
        $newContent = preg_replace('/<\/?head[^>]*>/i', '', $newContent);
        $newContent = preg_replace('/<\/?body[^>]*>/i', '', $newContent);
        
        // Restore the "<" characters
        $newContent = str_replace($placeholder, '<', $newContent);
        
        return trim($newContent);
    }

    /**
     * Gắn id slug không dấu phía server cho các heading (h2, h3, h4) nếu chưa có id.
     * Nếu biên tập viên đã chèn sẵn id trong Admin/CKEditor thì giữ nguyên, bỏ qua.
     */
    private function assignHeadingIds(\DOMDocument $dom, string $ltPlaceholder): void
    {
        $xpath = new \DOMXPath($dom);
        $usedIds = ['lazyload-wrapper' => true];

        foreach ($xpath->query('//*[@id]') as $withId) {
            if ($withId instanceof \DOMElement) {
                $existing = trim($withId->getAttribute('id'));
                if ($existing !== '') {
                    $usedIds[$existing] = true;
                }
            }
        }

        $headings = $xpath->query('//div[@id="lazyload-wrapper"]//*[self::h2 or self::h3 or self::h4]');
        if ($headings === false) {
            return;
        }

        $index = 0;
        foreach ($headings as $heading) {
            if (!$heading instanceof \DOMElement) {
                continue;
            }

            if ($this->isInsideIgnoredHeadingContainer($heading)) {
                continue;
            }

            // Đã có id chèn từ Admin -> bỏ qua, giữ nguyên id gốc
            $existingId = trim($heading->getAttribute('id'));
            if ($existingId !== '') {
                $index++;
                continue;
            }

            $rawText = str_replace($ltPlaceholder, '<', $heading->textContent);
            $text = trim((string) preg_replace('/\s+/u', ' ', $rawText));
            if ($text === '') {
                continue;
            }

            $baseId = $this->slugifyHeading($text, $index);
            $id = $baseId;
            $suffix = 2;
            while (isset($usedIds[$id])) {
                $id = $baseId . '-' . $suffix++;
            }

            $heading->setAttribute('id', $id);
            $usedIds[$id] = true;
            $index++;
        }
    }

    private function isInsideIgnoredHeadingContainer(\DOMElement $element): bool
    {
        $cursor = $element->parentNode;
        while ($cursor instanceof \DOMElement) {
            if ($cursor->getAttribute('id') === 'lazyload-wrapper') {
                return false;
            }
            $classAttr = ' ' . $cursor->getAttribute('class') . ' ';
            if (preg_match('/\s(?:table-of-contents|key-takeaways|post-list-shortcode|cta-box)\s/i', $classAttr) === 1) {
                return true;
            }
            $cursor = $cursor->parentNode;
        }

        return false;
    }

    private function slugifyHeading(string $text, int $index = 0): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $map = [
            '/[àáạảãâầấậẩẫăằắặẳẵ]/u' => 'a',
            '/[èéẹẻẽêềếệểễ]/u' => 'e',
            '/[ìíịỉĩ]/u' => 'i',
            '/[òóọỏõôồốộổỗơờớợởỡ]/u' => 'o',
            '/[ùúụủũưừứựửữ]/u' => 'u',
            '/[ỳýỵỷỹ]/u' => 'y',
            '/đ/u' => 'd',
        ];
        $ascii = preg_replace(array_keys($map), array_values($map), $lower) ?? $lower;
        $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'muc-' . ($index + 1);
    }

    /**
     * AMP đã bỏ: link /amp/{slug}.html cũ chuyển 301 về bài thường (giống rule nginx trên live).
     *
     * @Route("amp/{slug}.html",
     *      name="amp_show",
     *      requirements={
     *          "slug": "[^/\.]++"
     *      })
     */
    public function ampShowAction($slug, Request $request)
    {
        $query = $request->getQueryString();

        return $this->redirect(
            $request->getSchemeAndHttpHost() . "/" . $slug . ".html" . ($query ? "?" . $query : ""),
            301
        );
    }

    /**
     * @Route("/tags/{slug}.html",
     *      defaults={"_format"="html"},
     *      name="tags",
     *      requirements={
     *          "slug": "[^\n]+"
     *      }))
     */
    public function tagAction($slug, Request $request)
    {
        $tag = $this->getDoctrine()
            ->getRepository(Tag::class)
            ->findOneBy(
                array('url' => $slug)
            );

        if (!$tag) {
            throw $this->createNotFoundException("The item does not exist");
        }

        // Get the list post related to tag
        $posts = $this->getDoctrine()
            ->getRepository(News::class)
            ->createQueryBuilder('n')
            ->leftJoin('n.tags', 't')
            ->where('t.id = :tags_id')
            ->andWhere('n.status = :status')
            ->setParameter('tags_id', $tag->getId())
            ->setParameter('status', 'published')
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()->getResult();

        $paginator = $this->get('knp_paginator');
        $pagination = $paginator->paginate(
            $posts,
            !empty($request->query->get('page')) ? $request->query->get('page') : 1,
            40
        );

        $breadcrumbs = $this->get("white_october_breadcrumbs");
        $breadcrumbs->addItem("home", $this->generateUrl("homepage"));
        $breadcrumbs->addItem($tag->getName());

        return $this->render('news/tags.html.twig', [
            'baseUrl' => $this->generateUrl('tags', array('slug' => $slug), UrlGeneratorInterface::ABSOLUTE_URL),
            'tag' => $tag,
            'pagination' => $pagination
        ]);
    }

    /**
     * Render list recent news
     * @return News
     */
    public function recentNewsAction()
    {
        $posts = $this->getDoctrine()
            ->getRepository(News::class)
            ->findBy(
                array('postType' => 'post', 'status' => 'published'),
                array('createdAt' => 'DESC'),
                15
            );

        return $this->render('news/recent.html.twig', [
            'posts' => $posts,
        ]);
    }

    /**
     * Render list hot news
     * @return News
     */
    public function hotNewsAction()
    {
        $posts = $this->getDoctrine()
            ->getRepository(News::class)
            ->findBy(
                array('postType' => 'post', 'status' => 'published'),
                array('viewCounts' => 'DESC'),
                15
            );

        return $this->render('news/hot.html.twig', [
            'posts' => $posts,
        ]);
    }

    /**
     * Render list news by category
     * @return News
     */
    public function listNewsByCategoryAction($categoryId, $description = null)
    {
        $category = $this->getDoctrine()
            ->getRepository(NewsCategory::class)
            ->find($categoryId);

        $listCategoriesIds = array($category->getId());

        $allSubCategories = $this->getDoctrine()
            ->getRepository(NewsCategory::class)
            ->createQueryBuilder('c')
            ->where('c.parentcat = (:parentcat)')
            ->setParameter('parentcat', $category->getId())
            ->getQuery()->getResult();

        foreach ($allSubCategories as $value) {
            $listCategoriesIds[] = $value->getId();
        }

        $posts = $this->getDoctrine()
            ->getRepository(News::class)
            ->createQueryBuilder('n')
            ->leftJoin('n.category', 't')
            ->where('t.id IN (:listCategoriesIds)')
            ->andWhere('n.status = :status')
            ->setParameter('listCategoriesIds', $listCategoriesIds)
            ->setParameter('status', 'published')
            ->setMaxResults(10)
            ->orderBy('n.viewCounts', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('news/listByCategory.html.twig', [
            'posts' => $posts,
            'category' => $category,
            'description' => $description
        ]);
    }

    /**
     * @Route("/rating", name="rating", methods={"POST"})
     *
     * Supports posts, 1_column landing posts, static pages (targetType='news'),
     * and category landing pages (targetType='category').
     *
     * @return Response
     */
    public function ratingAction(Request $request)
    {
        $em = $this->getDoctrine()->getManager();

        $targetType = trim((string) $request->request->get('targetType', Rating::TARGET_NEWS));
        if (!in_array($targetType, array(Rating::TARGET_NEWS, Rating::TARGET_CATEGORY), true)) {
            $targetType = Rating::TARGET_NEWS;
        }

        $targetId = (int) ($request->request->get('targetId') ?: $request->request->get('newsId'));
        $ratingScore = (int) $request->request->get('rating');

        if ($targetId <= 0 || $ratingScore < 1 || $ratingScore > 5) {
            return new Response(
                json_encode(array(
                    'status' => 'error',
                    'message' => 'Thông tin đánh giá không hợp lệ.',
                ), JSON_UNESCAPED_UNICODE),
                422,
                array('Content-Type' => 'application/json')
            );
        }

        $targetExists = $targetType === Rating::TARGET_CATEGORY
            ? (bool) $em->getRepository(NewsCategory::class)->find($targetId)
            : (bool) $em->getRepository(News::class)->find($targetId);

        if (!$targetExists) {
            return new Response(
                json_encode(array(
                    'status' => 'error',
                    'message' => 'Không tìm thấy nội dung cần đánh giá.',
                ), JSON_UNESCAPED_UNICODE),
                404,
                array('Content-Type' => 'application/json')
            );
        }

        $rating = new Rating();
        $rating->setTargetType($targetType);
        $rating->setNewsId($targetId);
        $rating->setRating($ratingScore);

        $em->persist($rating);
        $em->flush();

        $summary = $this->getRatingSummaryByTarget($targetId, $targetType);

        return new Response(
            json_encode(
                array(
                    'status' => 'success',
                    'message' => 'Cảm ơn đánh giá của bạn',
                    'rating' => $summary['display'],
                    'ratingValue' => $summary['value'],
                    'ratingCount' => $summary['count'],
                ),
                JSON_UNESCAPED_UNICODE
            ),
            200,
            array('Content-Type' => 'application/json')
        );
    }

    /**
     * @Route("/search", name="news_search")
     * 
     * @return News
     */
    public function handleSearchFormAction(Request $request)
    {
        $page = !empty($request->query->get('page')) ? $request->query->get('page') : 1;

        $form = $this->createFormBuilder(null, array(
            'csrf_protection' => false,
        ))
            ->setAction($this->generateUrl('news_search'))
            ->setMethod('POST')
            ->add('q', TextType::class)
            ->add('search', ButtonType::class, array('label' => 'Search'))
            ->getForm();

        $form->handleRequest($request);

        $q = $form->isSubmitted() ? ($form->getData()['q'] ?? null) : null;
        if (!empty($q)) {
            return $this->redirectToRoute('news_search', array('q' => $q));
        }

        $paginator = $this->get('knp_paginator');
        $breadcrumbs = $this->get("white_october_breadcrumbs");
        $breadcrumbs->addItem("home", $this->generateUrl("homepage"));
        $breadcrumbs->addItem('search');

        $searchTerm = mb_substr(trim((string) $request->query->get('q', '')), 0, 200);
        if ($searchTerm === '') {
            return $this->render('news/search.html.twig', [
                'baseUrl' => $this->generateUrl('news_search', [], UrlGeneratorInterface::ABSOLUTE_URL),
                'q' => '',
                'pagination' => $paginator->paginate([], 1, 10),
                'highlights' => [],
            ]);
        }

        // % và _ người dùng gõ phải được hiểu là ký tự thường, không phải wildcard.
        $searchPattern = '%' . addcslashes($searchTerm, '%_\\') . '%';

        // Tìm cả trong SEO và nội dung bài. Collation utf8mb4_unicode_ci nên gõ không dấu
        // ("nha pho") vẫn khớp có dấu ("nhà phố").
        $results = $this->getDoctrine()
            ->getRepository(News::class)
            ->createQueryBuilder('p')
            ->where('p.title LIKE :q
                    OR p.description LIKE :q
                    OR p.pageTitle LIKE :q
                    OR p.pageDescription LIKE :q
                    OR p.pageKeyword LIKE :q
                    OR p.contents LIKE :q')
            ->andWhere('p.status = :status')
            ->andWhere('p.postType = :postType')
            ->setParameter('q', $searchPattern)
            ->setParameter('status', 'published')
            ->setParameter('postType', 'post')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $needle = $this->foldText($searchTerm);
        $scored = [];
        $highlights = [];
        foreach ($results as $result) {
            $title = (string) $result->getTitle();
            $description = (string) $result->getDescription();
            $plainContent = $this->plainText((string) $result->getContents());

            $inTitle = str_contains($this->foldText($title . ' ' . $result->getPageTitle()), $needle);
            $inMeta = str_contains($this->foldText($description . ' ' . $result->getPageDescription() . ' ' . $result->getPageKeyword()), $needle);
            $inContent = str_contains($this->foldText($plainContent), $needle);

            // Từ khóa chỉ nằm trong thẻ/thuộc tính HTML (class, src, alt ảnh...) — không phải nội dung người đọc thấy.
            if (!$inTitle && !$inMeta && !$inContent && str_contains($this->foldText((string) $result->getContents()), $needle)) {
                continue;
            }

            $highlights[$result->getId()] = [
                'title' => $this->highlightKeyword($title, $searchTerm),
                // Mô tả không chứa từ khóa thì trích đoạn nội dung quanh từ khóa để người đọc thấy vì sao bài khớp.
                'description' => ($inContent && !str_contains($this->foldText($description), $needle))
                    ? $this->highlightKeyword($this->snippet($plainContent, $searchTerm), $searchTerm)
                    : $this->highlightKeyword($this->snippet($description, $searchTerm), $searchTerm),
            ];

            $scored[] = [$inTitle ? 3 : ($inMeta ? 2 : 1), $result];
        }

        // Trùng tiêu đề lên trước, rồi mô tả/SEO, rồi nội dung; cùng mức giữ thứ tự mới nhất (usort ổn định từ PHP 8).
        usort($scored, static fn (array $a, array $b) => $b[0] <=> $a[0]);

        $pagination = $paginator->paginate(
            array_column($scored, 1),
            $page,
            $this->get('settings_manager')->get('numberRecordOnPage') ?: 10
        );

        $breadcrumbs->addItem($searchTerm);

        return $this->render('news/search.html.twig', [
            'baseUrl' => $this->generateUrl('news_search', array('q' => $searchTerm), UrlGeneratorInterface::ABSOLUTE_URL),
            'q' => $searchTerm,
            'pagination' => $pagination,
            'highlights' => $highlights,
        ]);
    }

    /**
     * Tô <mark> từ khóa trong văn bản (đã escape HTML, chỉ thẻ <mark> được render).
     */
    private function highlightKeyword($text, $keyword): string
    {
        $text = (string) $text;
        $keyword = trim((string) $keyword);
        $escape = static fn (string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($text === '' || $keyword === '') {
            return $escape($text);
        }

        // So khớp trên bản bỏ dấu + chữ thường để "nha pho" tô được "Nhà phố".
        // Bỏ dấu giữ nguyên số ký tự (văn bản NFC) nên vị trí dùng lại được cho chuỗi gốc;
        // nếu không bằng nhau thì quay về so khớp có dấu, không phân biệt hoa thường.
        $folded = $this->foldText($text);
        $needle = $this->foldText($keyword);
        if (mb_strlen($folded) !== mb_strlen($text)) {
            $folded = mb_strtolower($text);
            $needle = mb_strtolower($keyword);
        }

        $out = '';
        $cursor = 0;
        $length = mb_strlen($needle);
        while ($length > 0 && ($pos = mb_strpos($folded, $needle, $cursor)) !== false) {
            $out .= $escape(mb_substr($text, $cursor, $pos - $cursor)) . '<mark>' . $escape(mb_substr($text, $pos, $length)) . '</mark>';
            $cursor = $pos + $length;
        }

        return $out . $escape(mb_substr($text, $cursor));
    }

    /** Chữ thường, bỏ dấu tiếng Việt (giữ đ) — khớp cách MySQL utf8mb4_unicode_ci so sánh. */
    private function foldText(string $text): string
    {
        static $transliterator = null;
        $transliterator ??= class_exists(\Transliterator::class)
            ? (\Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC; Lower()') ?: false)
            : false;

        return $transliterator ? (string) $transliterator->transliterate($text) : mb_strtolower($text);
    }

    /** Chữ người đọc thấy trong HTML bài viết: bỏ thẻ, shortcode, giải mã entity. */
    private function plainText(string $html): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $text = strip_tags(str_replace('<', ' <', $html));
        $text = preg_replace('/\[[a-z_]+(?:\s[^\]]*)?\]/i', ' ', $text) ?? $text;
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /** Đoạn trích ~200 ký tự bắt đầu ngay trước lần xuất hiện đầu tiên của từ khóa. */
    private function snippet(string $text, string $keyword, int $radius = 100): string
    {
        $folded = $this->foldText($text);
        $pos = mb_strlen($folded) === mb_strlen($text) ? mb_strpos($folded, $this->foldText($keyword)) : false;
        if ($pos === false) {
            return mb_strimwidth($text, 0, $radius * 2, '…');
        }

        // Phía trước chỉ lấy ít chữ: card cắt mô tả còn vài dòng, từ khóa phải nằm ở đầu.
        $start = max(0, $pos - 50);
        if ($start > 0 && ($space = mb_strpos($text, ' ', $start)) !== false && $space < $pos) {
            $start = $space + 1; // không cắt giữa chữ
        }
        $piece = mb_substr($text, $start, $radius * 2 + mb_strlen($keyword));
        if ($start + mb_strlen($piece) < mb_strlen($text) && ($space = mb_strrpos($piece, ' ')) !== false && $space > $pos - $start + mb_strlen($keyword)) {
            $piece = mb_substr($piece, 0, $space);
        }

        return ($start > 0 ? '…' : '') . $piece . ($start + mb_strlen($piece) < mb_strlen($text) ? '…' : '');
    }

    /**
     * Render the comment form for a News (post / 1_column landing / page) or NewsCategory (category landing page).
     *
     * @return \Symfony\Component\Form\FormInterface
     **/
    private function renderFormComment(?News $post = null, ?NewsCategory $category = null)
    {
        $comment = new Comment();
        $comment->setIp($this->container->get('request_stack')->getCurrentRequest()->getClientIp());
        if ($post) {
            $comment->setNews($post);
        }
        if ($category) {
            $comment->setCategory($category);
        }

        $form = $this->createFormBuilder($comment, array(
            'csrf_protection' => false,
        ))
            ->setAction($this->generateUrl('handle_comment_form'))
            ->add('content', TextareaType::class, array(
                'required' => true,
                'label' => 'label.content',
                'attr' => array('rows' => '7')
            ))
            ->add('author', TextType::class, array('label' => 'label.author'))
            ->add('phone', TextType::class, array('label' => 'label.phone', 'required' => false))
            ->add('ip', HiddenType::class)
            ->add('news_id', HiddenType::class, array('mapped' => false, 'required' => false, 'data' => $post ? $post->getId() : ''))
            ->add('category_id', HiddenType::class, array('mapped' => false, 'required' => false, 'data' => $category ? $category->getId() : ''))
            ->add('comment_id', HiddenType::class, array('mapped' => false, 'required' => false))
            ->add('send', SubmitType::class, array('label' => 'label.send'))
            ->getForm();

        return $form;
    }

    /**
     * Handle AJAX comment form for posts, pages, 1_column landing posts, and category landing pages.
     *
     * @return Response
     **/
    public function handleCommentFormAction(Request $request, MailerInterface $mailer)
    {
        if (!$request->isXmlHttpRequest()) {
            return new Response(
                json_encode(
                    array(
                        'status' => 'error',
                        'message' => 'You can access this only using Ajax!'
                    )
                )
            );
        } else {
            $comment = new Comment();
            $em = $this->getDoctrine()->getManager();
            $submittedData = (array) ($request->request->all()['form'] ?? array());
            $newsId = isset($submittedData['news_id']) ? (int) $submittedData['news_id'] : 0;
            $categoryId = isset($submittedData['category_id']) ? (int) $submittedData['category_id'] : 0;
            $parentId = isset($submittedData['comment_id']) ? (int) $submittedData['comment_id'] : 0;

            $news = $newsId > 0 ? $em->getRepository(News::class)->find($newsId) : null;
            $category = (!$news && $categoryId > 0) ? $em->getRepository(NewsCategory::class)->find($categoryId) : null;

            if (!$news && !$category) {
                return new Response(
                    json_encode(
                        array(
                            'status' => 'error',
                            'message' => '<div class="alert alert-warning" role="alert">' . $this->get('translator')->trans('comment.have_a_problem_on_your_request') . '</div>'
                        )
                    )
                );
            }

            if ($news) {
                $comment->setNews($news);
            }
            if ($category) {
                $comment->setCategory($category);
            }
            $comment->setIp($request->getClientIp());

            $form = $this->createFormBuilder($comment, array(
                'csrf_protection' => false,
            ))
                ->add('content', TextareaType::class)
                ->add('author', TextType::class)
                ->add('phone', TextType::class, array('required' => false))
                ->add('ip', HiddenType::class)
                ->add('news_id', HiddenType::class, array('mapped' => false, 'required' => false))
                ->add('category_id', HiddenType::class, array('mapped' => false, 'required' => false))
                ->add('comment_id', HiddenType::class, array('mapped' => false, 'required' => false))
                ->getForm();

            $form->handleRequest($request);
            $comment->setNews($news);
            $comment->setCategory($category);
            $comment->setPhone(trim((string) $comment->getPhone()));
            $comment->setIp($request->getClientIp());

            if ($form->isSubmitted()) {
                if ($parentId > 0) {
                    $parent = $em->getRepository(Comment::class)->find($parentId);

                    $sameNews = $news && $parent && $parent->getNewsId() === $news->getId();
                    $sameCategory = $category && $parent && $parent->getCategoryId() === $category->getId();
                    if ($sameNews || $sameCategory) {
                        $comment->setParent($parent);
                    }
                }
            }

            if ($form->isValid()) {
                $em->persist($comment);
                $em->flush();

                if (null !== $comment->getId()) {
                    return new Response(
                        json_encode(
                            array(
                                'status' => 'success',
                                'message' => '<div class="alert alert-success" role="alert">' . $this->get('translator')->trans('comment.thank_for_your_comment') . '</div>'
                            )
                        )
                    );
                } else {
                    return new Response(
                        json_encode(
                            array(
                                'status' => 'error',
                                'message' => '<div class="alert alert-warning" role="alert">' . $this->get('translator')->trans('comment.have_a_problem_on_your_request') . '</div>'
                            )
                        )
                    );
                }
            } else {
                return new Response(
                    json_encode(
                        array(
                            'status' => 'error',
                            'message' => '<div class="alert alert-warning" role="alert">' . $this->get('translator')->trans('comment.have_a_problem_on_your_request') . '</div>'
                        )
                    )
                );
            }
        }
    }

    /**
     * Handle the breadcrumb
     * 
     * @return Breadcrums
     **/
    private function buildBreadcrums($category = null, $post = null, $page = null, $categoryPrimary = null)
    {
        // Init october breadcrum
        $breadcrumbs = $this->get("white_october_breadcrumbs");

        // Add home item into first breadcrum.
        $breadcrumbs->addItem("home", $this->generateUrl("homepage"));

        // Breadcrum for category page
        if (!empty($category)) {
            if ($category->getParentcat() === 'root') {
                $breadcrumbs->addItem($category->getName(), $this->generateUrl("news_category", array('level1' => $category->getUrl())));
            } else {
                $breadcrumbs->addItem($category->getParentcat()->getName(), $this->generateUrl("news_category", array('level1' => $category->getParentcat()->getUrl())));
                $breadcrumbs->addItem($category->getName(), $this->generateUrl("list_category", array('level1' => $category->getParentcat()->getUrl(), 'level2' => $category->getUrl())));
            }
        }

        // Breadcrum for post / page
        if (!empty($post)) {
            if ($post->isPage()) {
                $ancestors = [];
                $visited = $post->getId() ? [$post->getId() => true] : [];
                $cursor = $post->getParent();
                while ($cursor !== null) {
                    $cursorId = $cursor->getId();
                    if ($cursorId && isset($visited[$cursorId])) {
                        break;
                    }
                    if ($cursorId) {
                        $visited[$cursorId] = true;
                    }
                    $ancestors[] = $cursor;
                    $cursor = $cursor->getParent();
                }

                foreach (array_reverse($ancestors) as $ancestor) {
                    $ancestorUrl = $ancestor->getStatus() === News::STATUS_PUBLISHED
                        ? $this->generateUrl('news_show', ['slug' => $ancestor->getUrl()])
                        : null;
                    $breadcrumbs->addItem($ancestor->getTitle(), $ancestorUrl);
                }

                $breadcrumbs->addItem($post->getTitle(), $this->generateUrl('news_show', ['slug' => $post->getUrl()]));

                return $breadcrumbs;
            }

            $category;

            if (!$categoryPrimary) {
                $categoryPrimary = $post->getCategoryPrimary();
                if ($categoryPrimary > 0) {
                    $category = $this->getDoctrine()
                        ->getRepository(NewsCategory::class)
                        ->find($categoryPrimary);
                } else {
                    if (!$post->getCategory()->isEmpty()) {
                        $category = $post->getCategory()[0];
                    }
                }
            } else {
                $category = $this->getDoctrine()
                    ->getRepository(NewsCategory::class)
                    ->find($categoryPrimary);
            }

            if (!empty($category)) {
                if ($category->getParentcat() === 'root') {
                    $breadcrumbs->addItem($category->getName(), $this->generateUrl("news_category", array('level1' => $category->getUrl())));
                    $breadcrumbs->addItem($post->getTitle(), $this->generateUrl('news_show', array('slug' => $post->getUrl())));
                } else {
                    $parentCategory = $category->getParentcat();
                    $breadcrumbs->addItem($parentCategory->getName(), $this->generateUrl("news_category", array('level1' => $parentCategory->getUrl())));
                    $breadcrumbs->addItem($category->getName(), $this->generateUrl("list_category", array('level1' => $parentCategory->getUrl(), 'level2' => $category->getUrl())));
                    $breadcrumbs->addItem($post->getTitle(), $this->generateUrl('news_show', array('slug' => $post->getUrl())));
                }
            } else {
                $breadcrumbs->addItem($post->getTitle(), $this->generateUrl('news_show', array('slug' => $post->getUrl())));
            }
        }

        return $breadcrumbs;
    }

    /**
     * @Route("/chi-phi-xay-dung", name="caculator_cost_construction")
     *
     */
    public function caculatorCostConstructionAction(Request $request, $type = null)
    {
        // Keep lightweight Symfony form (GET) for embedded legacy sidebar/page widgets
        $form = $this->createFormBuilder(null, array(
            'csrf_protection' => false,
        ))
            ->setAction($this->generateUrl('caculator_cost_construction'))
            ->setMethod('GET')
            ->add('type', ChoiceType::class, array(
                'choices' => array(
                    'Nhà phố' => 1,
                    'Biệt thự' => 2,
                    'Nhà cấp 4' => 3,
                ),
                'label' => 'Loại nhà'
            ))
            ->add('method', ChoiceType::class, array(
                'choices' => array(
                    'Xây phần thô' => 1,
                    'Xây trọn gói' => 2,
                ),
                'label' => 'Hình thức xây dựng'
            ))
            ->add('wide', TextType::class, array(
                'label' => 'Chiều rộng (m)',
                'attr' => array(
                    'placeholder' => 'VD: Nhập 4 hoặc 4.5'
                )
            ))
            ->add('long', TextType::class, array(
                'label' => 'Chiều dài (m)',
                'attr' => array(
                    'placeholder' => 'VD: Nhập 12 hoặc 12.3'
                )
            ))
            ->add('floor', ChoiceType::class, array(
                'choices' => array(
                    '1 trệt' => 1,
                    '1 trệt 1 lầu' => 2,
                    '1 trệt 2 lầu' => 3,
                    '1 trệt 3 lầu' => 4,
                    '1 trệt 4 lầu' => 5,
                    '1 trệt 5 lầu' => 6,
                    '1 trệt 6 lầu' => 7,
                ),
                'label' => 'Số tầng'
            ))
            ->add('mong', ChoiceType::class, array(
                'choices' => array(
                    'Móng cọc (Móng đài)' => 2,
                    'Móng băng' => 1,
                    'Móng đơn' => 3,
                ),
                'label' => 'Móng nhà'
            ))
            ->add('mai', ChoiceType::class, array(
                'choices' => array(
                    'Mái BTCT' => 2,
                    'Mái tôn' => 1,
                    'Xà gồ + ngói' => 3,
                    'BTCT + ngói' => 4,
                ),
                'label' => 'Mái nhà'
            ))
            ->add('reset', ResetType::class, array(
                'label' => 'Nhập lại'
            ))
            ->add('caculator', SubmitType::class, array(
                'label' => 'Dự toán chi phí'
            ))
            ->getForm();

        $form->handleRequest($request);

        // Single source of truth for Minh Duy 2026 reference pricing & area coefficients
        $calcConfig = array(
            'unitPrices' => array(
                // loainha => [loaixay (1=phần thô, 2=trọn gói) => [mucdautu (1=Phổ thông, 2=Khá, 3=Cao cấp)]]
                1 => array(
                    1 => array(1 => 3500000, 2 => 3800000, 3 => 4200000),
                    2 => array(1 => 5400000, 2 => 6200000, 3 => 7400000),
                ),
                2 => array(
                    1 => array(1 => 4000000, 2 => 4400000, 3 => 4800000),
                    2 => array(1 => 6200000, 2 => 7200000, 3 => 8500000),
                ),
                3 => array(
                    1 => array(1 => 3300000, 2 => 3500000, 3 => 3700000),
                    2 => array(1 => 4600000, 2 => 5200000, 3 => 5900000),
                ),
            ),
            'houseLabels' => array(1 => 'Nhà phố', 2 => 'Biệt thự', 3 => 'Nhà cấp 4'),
            'serviceLabels' => array(1 => 'Xây nhà phần thô & nhân công hoàn thiện', 2 => 'Xây nhà trọn gói (chìa khóa trao tay)'),
            'tierLabels' => array(1 => 'Phổ thông (Trung bình)', 2 => 'Khá (TB – Khá)', 3 => 'Cao cấp (Khá+)'),
            'facadeExtra' => array(1 => 0, 2 => 150000),
            'alleyExtra' => array(1 => 0, 2 => 100000, 3 => 250000),
            'alleyLabels' => array(1 => 'Hẻm rộng hơn 5m', 2 => 'Hẻm rộng 3m – 5m', 3 => 'Hẻm nhỏ hơn 3m'),
            'foundation' => array(
                1 => array('label' => 'Móng băng', 'coef' => 0.55),
                2 => array('label' => 'Móng cọc (Móng đài)', 'coef' => 0.45),
                3 => array('label' => 'Móng đơn', 'coef' => 0.30),
            ),
            'basement' => array(
                1 => array('label' => 'Không tầng hầm', 'coef' => 0.0),
                2 => array('label' => 'Tầng hầm (độ sâu 1.0 – 1.2m)', 'coef' => 1.5),
                3 => array('label' => 'Tầng hầm (độ sâu 1.2 – 1.5m)', 'coef' => 1.7),
                4 => array('label' => 'Tầng hầm (độ sâu 1.5 – 1.7m)', 'coef' => 1.8),
                5 => array('label' => 'Tầng hầm (độ sâu 1.7 – 2.0m)', 'coef' => 2.0),
                6 => array('label' => 'Tầng hầm (độ sâu 2.0 – 2.5m)', 'coef' => 2.2),
                7 => array('label' => 'Tầng hầm (độ sâu 2.5 – 3.0m)', 'coef' => 2.5),
            ),
            'terrace' => array(
                1 => array('label' => 'Sân thượng (không mái)', 'coef' => 0.45),
                2 => array('label' => 'Sân thượng có mái / giàn lam', 'coef' => 0.65),
            ),
            'roof' => array(
                1 => array('label' => 'Mái tôn', 'coef' => 0.30),
                2 => array('label' => 'Mái bê tông cốt thép (BTCT)', 'coef' => 0.45),
                3 => array('label' => 'Mái xà gồ thép + lợp ngói', 'coef' => 0.70),
                4 => array('label' => 'Mái BTCT + lợp ngói', 'coef' => 1.00),
            ),
            'mezzanineVoidCoef' => 0.50,
            'gardenCoef' => 0.70,
            'balconyDepth' => 1.0,
        );

        // Defaults (short, clean GET parameter names for easy URL sharing)
        $calcInput = array(
            'nha' => 1,
            'goi' => 1,
            'muc' => 1,
            'mt' => 1,
            'r' => 5.0,
            'd' => 20.0,
            'tang' => 3,
            'hem' => 1,
            'lung' => 0.0,
            'tum' => 0.0,
            'st' => 1,
            'bc' => 0,
            'mong' => 2,
            'ham' => 1,
            'mai' => 2,
            'sv' => 0.0,
        );

        // Short GET param => legacy long param alias (100% backward compatible)
        $paramAliases = array(
            'nha' => 'loainha',
            'goi' => 'loaixay',
            'muc' => 'mucdautu',
            'mt' => 'mattien',
            'r' => 'rty',
            'd' => 'dty',
            'tang' => 'tang',
            'hem' => 'hem',
            'lung' => 'lung',
            'tum' => 'tum',
            'st' => 'loaisanthuong',
            'bc' => 'bancong',
            'mong' => 'mong',
            'ham' => 'tangham',
            'mai' => 'mai',
            'sv' => 'sanvuon',
        );

        $readParam = function (string $shortKey, $default) use ($request, $paramAliases) {
            if ($request->query->has($shortKey) && $request->query->get($shortKey) !== '') {
                return $request->query->get($shortKey);
            }
            $alias = $paramAliases[$shortKey] ?? null;
            if ($alias && $request->query->has($alias) && $request->query->get($alias) !== '') {
                return $request->query->get($alias);
            }
            return $default;
        };

        $hasExplicitInput = false;

        // 1. Accept clean GET query parameters (short names + legacy long aliases)
        foreach ($paramAliases as $shortKey => $alias) {
            if (
                ($request->query->has($shortKey) && $request->query->get($shortKey) !== '') ||
                ($request->query->has($alias) && $request->query->get($alias) !== '')
            ) {
                $hasExplicitInput = true;
                break;
            }
        }

        if ($hasExplicitInput) {
            $calcInput['nha'] = max(1, min(3, (int) $readParam('nha', $calcInput['nha'])));
            $calcInput['goi'] = max(1, min(2, (int) $readParam('goi', $calcInput['goi'])));
            $calcInput['muc'] = max(1, min(3, (int) $readParam('muc', $calcInput['muc'])));
            $calcInput['mt'] = max(1, min(2, (int) $readParam('mt', $calcInput['mt'])));
            $calcInput['r'] = max(0.0, min(100.0, (float) $readParam('r', $calcInput['r'])));
            $calcInput['d'] = max(0.0, min(200.0, (float) $readParam('d', $calcInput['d'])));
            $calcInput['tang'] = max(1, min(10, (int) $readParam('tang', $calcInput['tang'])));
            $calcInput['hem'] = max(1, min(3, (int) $readParam('hem', $calcInput['hem'])));
            $calcInput['lung'] = max(0.0, (float) $readParam('lung', $calcInput['lung']));
            $calcInput['tum'] = max(0.0, (float) $readParam('tum', $calcInput['tum']));
            $calcInput['st'] = max(1, min(2, (int) $readParam('st', $calcInput['st'])));
            $calcInput['bc'] = max(0, min(1, (int) $readParam('bc', $calcInput['bc'])));
            $calcInput['mong'] = max(1, min(3, (int) $readParam('mong', $calcInput['mong'])));
            $calcInput['ham'] = max(1, min(7, (int) $readParam('ham', $calcInput['ham'])));
            $calcInput['mai'] = max(1, min(4, (int) $readParam('mai', $calcInput['mai'])));
            $calcInput['sv'] = max(0.0, (float) $readParam('sv', $calcInput['sv']));
        } elseif ($form->isSubmitted() && $form->isValid()) {
            // 2. Map embedded Symfony widget GET submissions cleanly & redirect to clean short GET URL
            $legacyWide = $form->get('wide')->getData();
            $legacyLong = $form->get('long')->getData();
            if (!is_numeric($legacyWide) || !is_numeric($legacyLong) || (float) $legacyWide <= 0 || (float) $legacyLong <= 0) {
                $this->addFlash('error', 'Vui lòng nhập đúng kích thước chiều rộng và chiều dài.');
                return $this->redirectToRoute('caculator_cost_construction');
            }
            return $this->redirectToRoute('caculator_cost_construction', array(
                'nha' => max(1, min(3, (int) $form->get('type')->getData())),
                'goi' => max(1, min(2, (int) $form->get('method')->getData())),
                'r' => (float) $legacyWide,
                'd' => (float) $legacyLong,
                'tang' => max(1, min(10, (int) ($form->get('floor')->getData() ?: 1))),
                'mong' => max(1, min(3, (int) $form->get('mong')->getData())),
                'mai' => max(1, min(4, (int) $form->get('mai')->getData())),
            ));
        }

        $calcResult = $this->computeConstructionEstimate($calcInput, $calcConfig);

        $breadcrumbs = $this->get("white_october_breadcrumbs");
        $breadcrumbs->addItem("home", $this->generateUrl("homepage"));
        $breadcrumbs->addItem('Dự toán chi phí xây dựng');

        $post = $this->getDoctrine()
            ->getRepository(News::class)
            ->findOneBy(
                array('url' => 'chi-phi-xay-dung')
            );

        if (!empty($type) && $type === 'page') {
            return $this->render('form/caculatorcost/page.html.twig', [
                'form' => $form->createView()
            ]);
        } elseif (!empty($type) && $type === 'sidebar') {
            return $this->render('form/caculatorcost/sidebar.html.twig', [
                'form' => $form->createView()
            ]);
        } else {
            return $this->render('form/caculatorcost/caculator.html.twig', [
                'form' => $form->createView(),
                'calcInput' => $calcInput,
                'calcResult' => $calcResult,
                'calcConfig' => $calcConfig,
                'hasExplicitInput' => $hasExplicitInput,
                'post' => $post
            ]);
        }
    }

    private function computeConstructionEstimate(array $in, array $cfg): array
    {
        $loainha = $in['nha'];
        $loaixay = $in['goi'];
        $mucdautu = $in['muc'];
        $mattien = $in['mt'];
        $hem = $in['hem'];
        $rty = $in['r'];
        $dty = $in['d'];
        $tang = $in['tang'];
        $floorArea = round($rty * $dty, 2);

        $baseUnitPrice = $cfg['unitPrices'][$loainha][$loaixay][$mucdautu] ?? 3500000;
        $facadeExtra = $cfg['facadeExtra'][$mattien] ?? 0;
        $alleyExtra = $cfg['alleyExtra'][$hem] ?? 0;
        $unitPrice = $baseUnitPrice + $facadeExtra + $alleyExtra;

        $adjustments = array();
        if ($facadeExtra > 0) {
            $adjustments[] = array('label' => 'Phụ phí công trình 2 mặt tiền', 'amount' => $facadeExtra);
        }
        if ($alleyExtra > 0) {
            $adjustments[] = array('label' => 'Phụ phí thi công ' . mb_strtolower($cfg['alleyLabels'][$hem]), 'amount' => $alleyExtra);
        }

        $items = array();
        $stt = 1;

        if ($floorArea > 0) {
            // 1. Móng
            $mongInfo = $cfg['foundation'][$in['mong']] ?? $cfg['foundation'][2];
            $mongArea = round($floorArea * $mongInfo['coef'], 2);
            $items[] = array(
                'stt' => $stt++,
                'name' => $mongInfo['label'],
                'note' => round($mongInfo['coef'] * 100) . '% diện tích sàn trệt',
                'area' => $mongArea,
                'amount' => round($mongArea * $unitPrice),
            );

            // 2. Tầng hầm (nếu có)
            $hamInfo = $cfg['basement'][$in['ham']] ?? $cfg['basement'][1];
            if ($hamInfo['coef'] > 0) {
                $hamArea = round($floorArea * $hamInfo['coef'], 2);
                $items[] = array(
                    'stt' => $stt++,
                    'name' => $hamInfo['label'],
                    'note' => round($hamInfo['coef'] * 100) . '% diện tích sàn trệt',
                    'area' => $hamArea,
                    'amount' => round($hamArea * $unitPrice),
                );
            }

            // 3. Tầng trệt & các tầng lầu
            for ($f = 0; $f < $tang; $f++) {
                $floorName = $f === 0 ? 'Tầng trệt' : ('Lầu ' . $f . ' (Tầng ' . ($f + 1) . ')');
                $items[] = array(
                    'stt' => $stt++,
                    'name' => $floorName,
                    'note' => '100% diện tích sàn',
                    'area' => $floorArea,
                    'amount' => round($floorArea * $unitPrice),
                );
            }

            // 4. Ban công các tầng lầu (nếu có & từ 2 tầng trở lên)
            if ($in['bc'] === 1 && $tang > 1) {
                $upperFloors = $tang - 1;
                $balconyArea = round($rty * $cfg['balconyDepth'] * $upperFloors, 2);
                if ($balconyArea > 0) {
                    $items[] = array(
                        'stt' => $stt++,
                        'name' => 'Ban công (' . $upperFloors . ' tầng lầu)',
                        'note' => '100% diện tích ban công (vươn 1.0m)',
                        'area' => $balconyArea,
                        'amount' => round($balconyArea * $unitPrice),
                    );
                }
            }

            // 5. Tầng lửng & Ô thông lửng
            if ($in['lung'] > 0) {
                $lungArea = round(min($in['lung'], $floorArea), 2);
                $items[] = array(
                    'stt' => $stt++,
                    'name' => 'Tầng lửng',
                    'note' => '100% diện tích sàn lửng',
                    'area' => $lungArea,
                    'amount' => round($lungArea * $unitPrice),
                );
                $voidRaw = max(0.0, $floorArea - $lungArea);
                if ($voidRaw > 0) {
                    $voidArea = round($voidRaw * $cfg['mezzanineVoidCoef'], 2);
                    $items[] = array(
                        'stt' => $stt++,
                        'name' => 'Ô thông tầng lửng',
                        'note' => round($cfg['mezzanineVoidCoef'] * 100) . '% diện tích khoảng thông tầng',
                        'area' => $voidArea,
                        'amount' => round($voidArea * $unitPrice),
                    );
                }
            }

            // 6. Tum (Tầng thượng) & Sân thượng
            $hasTum = $in['tum'] > 0;
            $tumArea = $hasTum ? round(min($in['tum'], $floorArea), 2) : 0.0;
            if ($hasTum) {
                $items[] = array(
                    'stt' => $stt++,
                    'name' => 'Tum (Tầng thượng)',
                    'note' => '100% diện tích tum',
                    'area' => $tumArea,
                    'amount' => round($tumArea * $unitPrice),
                );
                $terraceRaw = max(0.0, $floorArea - $tumArea);
                if ($terraceRaw > 0) {
                    $terraceInfo = $cfg['terrace'][$in['st']] ?? $cfg['terrace'][1];
                    $terraceArea = round($terraceRaw * $terraceInfo['coef'], 2);
                    $items[] = array(
                        'stt' => $stt++,
                        'name' => $terraceInfo['label'],
                        'note' => round($terraceInfo['coef'] * 100) . '% diện tích sân thượng còn lại',
                        'area' => $terraceArea,
                        'amount' => round($terraceArea * $unitPrice),
                    );
                }
            }

            // 7. Mái (tính theo diện tích tum nếu có tum, ngược lại tính theo diện tích sàn)
            $roofInfo = $cfg['roof'][$in['mai']] ?? $cfg['roof'][2];
            $roofBase = $hasTum ? $tumArea : $floorArea;
            $roofArea = round($roofBase * $roofInfo['coef'], 2);
            $items[] = array(
                'stt' => $stt++,
                'name' => $roofInfo['label'],
                'note' => round($roofInfo['coef'] * 100) . '% diện tích ' . ($hasTum ? 'mái tum' : 'sàn mái'),
                'area' => $roofArea,
                'amount' => round($roofArea * $unitPrice),
            );

            // 8. Sân vườn + móng sân
            if ($in['sv'] > 0) {
                $gardenArea = round($in['sv'] * $cfg['gardenCoef'], 2);
                $items[] = array(
                    'stt' => $stt++,
                    'name' => 'Sân vườn + móng sân & tường rào',
                    'note' => round($cfg['gardenCoef'] * 100) . '% diện tích sân vườn',
                    'area' => $gardenArea,
                    'amount' => round($gardenArea * $unitPrice),
                );
            }
        }

        $totalArea = 0.0;
        $totalCost = 0;
        foreach ($items as $it) {
            $totalArea += $it['area'];
            $totalCost += $it['amount'];
        }
        $totalArea = round($totalArea, 2);

        return array(
            'floorArea' => $floorArea,
            'baseUnitPrice' => $baseUnitPrice,
            'unitPrice' => $unitPrice,
            'adjustments' => $adjustments,
            'houseLabel' => $cfg['houseLabels'][$loainha] ?? 'Nhà phố',
            'serviceLabel' => $cfg['serviceLabels'][$loaixay] ?? 'Xây nhà phần thô',
            'tierLabel' => $cfg['tierLabels'][$mucdautu] ?? 'Phổ thông',
            'items' => $items,
            'totalArea' => $totalArea,
            'totalCost' => $totalCost,
        );
    }
}
