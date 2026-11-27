<?php

namespace App\Controller;

use App\Controller\LegacyController as AbstractController;
use App\Entity\ActivityAlbum;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ActivityController extends AbstractController
{
    /**
     * @Route("/hinh-anh-hoat-dong", name="activity_gallery", methods={"GET"})
     */
    public function indexAction(Request $request)
    {
        $em = $this->getDoctrine()->getManager();
        /** @var ActivityAlbum[] $albums */
        $albums = $em->getRepository(ActivityAlbum::class)->findPublishedOrdered();

        $categories = ActivityAlbum::CATEGORIES;
        $categoryCounts = [];
        foreach (array_keys($categories) as $catKey) {
            $categoryCounts[$catKey] = 0;
        }

        $albumsView = [];
        $albumsPayload = [];
        $totalPhotos = 0;
        $galleryUrl = $this->generateUrl('activity_gallery', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $siteUrl = rtrim($this->generateUrl('homepage', [], UrlGeneratorInterface::ABSOLUTE_URL), '/');
        $imageObjects = [];

        foreach ($albums as $album) {
            $catKey = $album->getCategory();
            if (isset($categoryCounts[$catKey])) {
                $categoryCounts[$catKey]++;
            }

            $photos = [];
            $seenIds = [];

            foreach ($album->getMediaItems() as $item) {
                $media = $item->getMedia();
                if (!$media || !$media->isImage() || isset($seenIds[$media->getId()])) {
                    continue;
                }
                $seenIds[$media->getId()] = true;

                $fullPath = '/' . ltrim((string) ($media->getWebpPath() ?: $media->getPath()), '/');
                $thumbPath = '/' . ltrim((string) ($media->getThumbnailPath() ?: $media->getWebpPath() ?: $media->getPath()), '/');
                $photos[] = [
                    'id' => $media->getId(),
                    'src' => $fullPath,
                    'thumb' => $thumbPath,
                    'alt' => $item->getEffectiveAlt() ?: $album->getTitle(),
                    'caption' => $item->getEffectiveCaption() ?: '',
                    'width' => $media->getWidth() ?: 1200,
                    'height' => $media->getHeight() ?: 800,
                ];
            }

            $coverMedia = $album->getEffectiveCoverMedia();
            if (empty($photos) && $coverMedia) {
                $fullPath = '/' . ltrim((string) ($coverMedia->getWebpPath() ?: $coverMedia->getPath()), '/');
                $thumbPath = '/' . ltrim((string) ($coverMedia->getThumbnailPath() ?: $coverMedia->getWebpPath() ?: $coverMedia->getPath()), '/');
                $photos[] = [
                    'id' => $coverMedia->getId(),
                    'src' => $fullPath,
                    'thumb' => $thumbPath,
                    'alt' => $coverMedia->getAlt() ?: $album->getTitle(),
                    'caption' => $coverMedia->getCaption() ?: ($album->getDescription() ?: ''),
                    'width' => $coverMedia->getWidth() ?: 1200,
                    'height' => $coverMedia->getHeight() ?: 800,
                ];
            }

            $coverSrc = $coverMedia
                ? '/' . ltrim((string) ($coverMedia->getWebpPath() ?: $coverMedia->getPath()), '/')
                : null;
            $coverThumb = $coverMedia
                ? '/' . ltrim((string) ($coverMedia->getThumbnailPath() ?: $coverMedia->getWebpPath() ?: $coverMedia->getPath()), '/')
                : null;

            $photoCount = count($photos);
            $totalPhotos += $photoCount;

            $previewPhotos = [];
            foreach ($photos as $idx => $p) {
                if (count($previewPhotos) >= 4) {
                    break;
                }
                $previewPhotos[] = [
                    'thumb' => $p['thumb'],
                    'src' => $p['src'],
                    'alt' => $p['alt'],
                    'index' => $idx,
                ];
            }

            $albumsView[] = [
                'entity' => $album,
                'slug' => $album->getSlug(),
                'title' => $album->getTitle(),
                'category' => $catKey,
                'categoryLabel' => $album->getCategoryLabel(),
                'location' => $album->getLocation(),
                'eventDate' => $album->getEventDate(),
                'description' => $album->getDescription(),
                'coverThumb' => $coverThumb,
                'coverSrc' => $coverSrc,
                'coverAlt' => $coverMedia ? ($coverMedia->getAlt() ?: $album->getTitle()) : $album->getTitle(),
                'photoCount' => $photoCount,
                'previewPhotos' => $previewPhotos,
            ];

            $albumsPayload[$album->getSlug()] = [
                'slug' => $album->getSlug(),
                'title' => $album->getTitle(),
                'category' => $catKey,
                'categoryLabel' => $album->getCategoryLabel(),
                'location' => $album->getLocation() ?: '',
                'eventDate' => $album->getEventDate() ?: '',
                'description' => $album->getDescription() ?: '',
                'photos' => $photos,
            ];

            if ($coverSrc && count($imageObjects) < 24) {
                $imageObj = [
                    '@type' => 'ImageObject',
                    'contentUrl' => $siteUrl . $coverSrc,
                    'url' => $galleryUrl . '#album-' . $album->getSlug(),
                    'name' => $album->getTitle(),
                    'caption' => $album->getDescription() ?: $album->getTitle(),
                ];
                if ($coverMedia && $coverMedia->getWidth() && $coverMedia->getHeight()) {
                    $imageObj['width'] = $coverMedia->getWidth();
                    $imageObj['height'] = $coverMedia->getHeight();
                }
                $imageObjects[] = $imageObj;
            }
        }

        $schemaGraph = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => ['CollectionPage', 'ImageGallery'],
                    '@id' => $galleryUrl . '#webpage',
                    'url' => $galleryUrl,
                    'name' => 'Hình Ảnh Hoạt Động Xây Dựng Minh Duy',
                    'description' => 'Thư viện hình ảnh hoạt động thực tế của Xây Dựng Minh Duy: ký kết hợp đồng, khởi công thi công phần thô, hoàn thiện bàn giao công trình và đội ngũ kỹ sư tại TP.HCM.',
                    'inLanguage' => 'vi-VN',
                    'isPartOf' => ['@id' => $siteUrl . '/#website'],
                    'about' => ['@id' => $siteUrl . '/#organization'],
                    'publisher' => ['@id' => $siteUrl . '/#organization'],
                    'associatedMedia' => $imageObjects,
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $galleryUrl . '#breadcrumb',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Trang chủ',
                            'item' => $siteUrl . '/',
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => 'Hình ảnh hoạt động',
                            'item' => $galleryUrl,
                        ],
                    ],
                ],
            ],
        ];

        $ogImage = null;
        if (!empty($albumsView) && !empty($albumsView[0]['coverSrc'])) {
            $ogImage = $siteUrl . $albumsView[0]['coverSrc'];
        }

        return $this->render('activity/index.html.twig', [
            'albums' => $albumsView,
            'albumsPayloadJson' => json_encode(
                $albumsPayload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ),
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'totalPhotos' => $totalPhotos,
            'schemaJson' => json_encode(
                $schemaGraph,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
            ),
            'ogImage' => $ogImage,
        ]);
    }
}
