<?php

namespace App\Controller;

use App\Entity\ActivityAlbum;
use App\Entity\News;
use App\Entity\NewsCategory;
use App\Entity\Tag;
use App\Entity\User;
use App\Controller\LegacyController as AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SitemapController extends AbstractController
{
    /**
     * @Route("/sitemap.xml", name="sitemap", defaults={"_format"="xml"})
     */
    public function indexAction()
    {
        $urls = [];
        $em = $this->getDoctrine()->getManager();

        $latestContentUpdate = $em->getRepository(News::class)->createQueryBuilder('n')
            ->select('MAX(n.updatedAt)')
            ->where('n.status = :status')
            ->andWhere('n.isIndex = :isIndex')
            ->setParameter('status', 'published')
            ->setParameter('isIndex', true)
            ->getQuery()
            ->getSingleScalarResult();

        $latestActivityUpdate = $em->getRepository(ActivityAlbum::class)->createQueryBuilder('a')
            ->select('MAX(a.updatedAt)')
            ->where('a.published = :published')
            ->setParameter('published', true)
            ->getQuery()
            ->getSingleScalarResult();

        $homepageLastmodDate = $latestContentUpdate ? new \DateTime($latestContentUpdate) : new \DateTime();
        if ($latestActivityUpdate) {
            $activityLastmodDate = new \DateTime($latestActivityUpdate);
            if ($activityLastmodDate > $homepageLastmodDate) {
                $homepageLastmodDate = $activityLastmodDate;
            }
        }

        $urls[] = [
            'loc' => $this->generateUrl('homepage', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'lastmod' => $homepageLastmodDate,
            'priority' => '1.0',
            'changefreq' => 'daily',
        ];

        $urls = array_merge($urls, $this->getStaticRouteUrls($latestContentUpdate, $latestActivityUpdate));

        $categories = $em->getRepository(NewsCategory::class)->createQueryBuilder('c')
            ->where('c.enable = :enable')
            ->andWhere('c.isIndex = :isIndex')
            ->setParameter('enable', true)
            ->setParameter('isIndex', true)
            ->orderBy('c.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();

        foreach ($categories as $category) {
            $urls[] = [
                'loc' => $this->getCategoryUrl($category),
                'lastmod' => $category->getUpdatedAt(),
                'priority' => $category->getParentcat() === 'root' ? '0.8' : '0.7',
                'changefreq' => 'weekly',
            ];
        }

        $posts = $em->getRepository(News::class)->createQueryBuilder('n')
            ->where('n.status = :status')
            ->andWhere('n.isIndex = :isIndex')
            ->setParameter('status', 'published')
            ->setParameter('isIndex', true)
            ->orderBy('n.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();

        $staticSlugs = ['lien-he', 'chi-phi-xay-dung', 'xem-tuoi-xay-nha', 'hinh-anh-hoat-dong'];
        foreach ($posts as $post) {
            if (in_array($post->getUrl(), $staticSlugs, true)) {
                continue;
            }
            $urls[] = [
                'loc' => $this->generateUrl('news_show', ['slug' => $post->getUrl()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => $post->getUpdatedAt(),
                'priority' => $post->isPage() ? '0.8' : '0.7',
                'changefreq' => $post->isPage() ? 'monthly' : 'weekly',
            ];
        }

        $urls = array_merge($urls, $this->getTagUrls());
        //$urls = array_merge($urls, $this->getAuthorUrls());

        $response = new Response($this->renderView('sitemap/index.xml.twig', [
            'urls' => $urls,
        ]));
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $response;
    }

    private function getCategoryUrl(NewsCategory $category)
    {
        if ($category->getParentcat() === 'root') {
            return $this->generateUrl('news_category', [
                'level1' => $category->getUrl(),
            ], UrlGeneratorInterface::ABSOLUTE_URL);
        }

        return $this->generateUrl('list_category', [
            'level1' => $category->getParentcat()->getUrl(),
            'level2' => $category->getUrl(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function getStaticRouteUrls($latestContentUpdate, $latestActivityUpdate = null)
    {
        $fallbackLastmod = $latestContentUpdate ? new \DateTime($latestContentUpdate) : new \DateTime();
        $urls = [];
        $contactPage = $this->getPublishedPostByUrl('lien-he');
        $calculatorPage = $this->getPublishedPostByUrl('chi-phi-xay-dung');
        $buildAgePage = $this->getPublishedPostByUrl('xem-tuoi-xay-nha');

        $urls[] = [
            'loc' => $this->generateUrl('activity_gallery', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'lastmod' => $latestActivityUpdate ? new \DateTime($latestActivityUpdate) : $fallbackLastmod,
            'priority' => '0.8',
            'changefreq' => 'weekly',
        ];

        $urls[] = [
            'loc' => $this->generateUrl('contact', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'lastmod' => $contactPage ? $contactPage->getUpdatedAt() : $fallbackLastmod,
            'priority' => '0.8',
            'changefreq' => 'monthly',
        ];

        $urls[] = [
            'loc' => $this->generateUrl('caculator_cost_construction', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'lastmod' => $calculatorPage ? $calculatorPage->getUpdatedAt() : $fallbackLastmod,
            'priority' => '0.8',
            'changefreq' => 'monthly',
        ];

        $urls[] = [
            'loc' => $this->generateUrl('xem_tuoi_xay_nha', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'lastmod' => $buildAgePage ? $buildAgePage->getUpdatedAt() : $fallbackLastmod,
            'priority' => '0.8',
            'changefreq' => 'monthly',
        ];

        $urls[] = [
            'loc' => $this->generateUrl('build_density_calculator', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'lastmod' => $fallbackLastmod,
            'priority' => '0.8',
            'changefreq' => 'monthly',
        ];

        return $urls;
    }

    private function getTagUrls()
    {
        $rows = $this->getDoctrine()->getRepository(Tag::class)->createQueryBuilder('t')
            ->select('t, MAX(n.updatedAt) AS latestUpdatedAt')
            ->innerJoin('t.news', 'n')
            ->where('t.isIndex = :isIndex')
            ->andWhere('n.isIndex = :isIndex')
            ->andWhere('n.status = :status')
            ->andWhere('n.postType = :postType')
            ->setParameter('isIndex', true)
            ->setParameter('status', 'published')
            ->setParameter('postType', 'post')
            ->groupBy('t.id')
            ->orderBy('latestUpdatedAt', 'DESC')
            ->getQuery()
            ->getResult();

        $urls = [];

        foreach ($rows as $row) {
            $tag = $row[0];
            $urls[] = [
                'loc' => $this->generateUrl('tags', ['slug' => $tag->getUrl()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => new \DateTime($row['latestUpdatedAt']),
                'priority' => '0.5',
                'changefreq' => 'weekly',
            ];
        }

        return $urls;
    }

    private function getAuthorUrls()
    {
        $rows = $this->getDoctrine()->getRepository(User::class)->createQueryBuilder('u')
            ->select('u, MAX(n.updatedAt) AS latestUpdatedAt')
            ->innerJoin(News::class, 'n', 'WITH', 'n.author = u.id')
            ->where('n.status = :status')
            ->andWhere('n.isIndex = :isIndex')
            ->andWhere('n.postType = :postType')
            ->setParameter('status', 'published')
            ->setParameter('isIndex', true)
            ->setParameter('postType', 'post')
            ->groupBy('u.id')
            ->orderBy('latestUpdatedAt', 'DESC')
            ->getQuery()
            ->getResult();

        $urls = [];

        foreach ($rows as $row) {
            $user = $row[0];
            $urls[] = [
                'loc' => $this->generateUrl('author', ['slug' => $user->getUsername(), 'page' => 1], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => new \DateTime($row['latestUpdatedAt']),
                'priority' => '0.4',
                'changefreq' => 'weekly',
            ];
        }

        return $urls;
    }

    private function getPublishedPostByUrl($url)
    {
        return $this->getDoctrine()->getRepository(News::class)->createQueryBuilder('n')
            ->where('n.url = :url')
            ->andWhere('n.status = :status')
            ->setParameter('url', $url)
            ->setParameter('status', 'published')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
