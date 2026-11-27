<?php

namespace App\Controller\Admin;

use App\Controller\LegacyController as AbstractController;
use App\Entity\ActivityAlbum;
use App\Entity\ActivityAlbumMedia;
use App\Entity\Media;
use App\Form\ActivityAlbumType;
use App\Utils\Slugger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/admin/activity-album")
 */
class ActivityAlbumController extends AbstractController
{
    /**
     * @Route("/", name="admin_activity_album_index", methods={"GET"})
     */
    public function indexAction(Request $request)
    {
        $this->denyAccessUnlessGranted('CMS_MEDIA_MANAGE');

        $filters = [
            'q' => trim((string) $request->query->get('q', '')),
            'category' => trim((string) $request->query->get('category', '')),
            'published' => (string) $request->query->get('published', ''),
        ];

        $qb = $this->getDoctrine()
            ->getRepository(ActivityAlbum::class)
            ->createAdminFilteredQueryBuilder($filters);

        $pagination = $this->get('knp_paginator')->paginate(
            $qb->getQuery(),
            $request->query->getInt('page', 1),
            20
        );

        return $this->render('admin/activity_album/index.html.twig', [
            'pagination' => $pagination,
            'filters' => $filters,
            'categories' => ActivityAlbum::CATEGORIES,
        ]);
    }

    /**
     * @Route("/new", name="admin_activity_album_new", methods={"GET", "POST"})
     */
    public function newAction(Request $request, Slugger $slugger)
    {
        $this->denyAccessUnlessGranted('CMS_MEDIA_MANAGE');

        $album = new ActivityAlbum();
        $form = $this->createForm(ActivityAlbumType::class, $album);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->getDoctrine()->getManager();
            $album->setSlug($this->resolveUniqueSlug($album, $slugger));
            $this->syncCoverAndMediaItems(
                $album,
                $form->get('coverMediaId')->getData(),
                $form->get('albumItems')->getData()
            );

            $em->persist($album);
            $em->flush();

            $this->addFlash('success', 'Đã tạo album hình ảnh hoạt động.');

            return $this->redirectToRoute('admin_activity_album_edit', ['id' => $album->getId()]);
        }

        return $this->render('admin/activity_album/new.html.twig', [
            'album' => $album,
            'form' => $form->createView(),
            'album_json' => '[]',
        ]);
    }

    /**
     * @Route("/{id}/edit", requirements={"id": "\d+"}, name="admin_activity_album_edit", methods={"GET", "POST"})
     */
    public function editAction(Request $request, $id, Slugger $slugger)
    {
        $this->denyAccessUnlessGranted('CMS_MEDIA_MANAGE');

        $album = $this->findAlbum($id);
        $form = $this->createForm(ActivityAlbumType::class, $album);
        if (!$request->isMethod('POST')) {
            $form->get('coverMediaId')->setData($album->getCoverMedia() ? $album->getCoverMedia()->getId() : '');
            $form->get('albumItems')->setData($this->serializeAlbumItems($album));
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->getDoctrine()->getManager();
            $album->setSlug($this->resolveUniqueSlug($album, $slugger));
            $this->syncCoverAndMediaItems(
                $album,
                $form->get('coverMediaId')->getData(),
                $form->get('albumItems')->getData()
            );

            $em->flush();

            $this->addFlash('success', 'Đã cập nhật album hình ảnh hoạt động.');

            return $this->redirectToRoute('admin_activity_album_edit', ['id' => $album->getId()]);
        }

        return $this->render('admin/activity_album/edit.html.twig', [
            'album' => $album,
            'form' => $form->createView(),
            'album_json' => $this->serializeAlbumItems($album),
        ]);
    }

    /**
     * @Route("/{id}/toggle", requirements={"id": "\d+"}, name="admin_activity_album_toggle", methods={"POST"})
     */
    public function toggleAction(Request $request, $id)
    {
        $this->denyAccessUnlessGranted('CMS_MEDIA_MANAGE');

        $album = $this->findAlbum($id);
        if ($this->isCsrfTokenValid('toggle_activity_album_' . $album->getId(), $request->request->get('token'))) {
            $album->setPublished(!$album->isPublished());
            $this->getDoctrine()->getManager()->flush();
            $this->addFlash('success', $album->isPublished() ? 'Đã bật hiển thị album.' : 'Đã ẩn album.');
        }

        return $this->redirectToRoute('admin_activity_album_index');
    }

    /**
     * @Route("/{id}/delete", requirements={"id": "\d+"}, name="admin_activity_album_delete", methods={"POST"})
     */
    public function deleteAction(Request $request, $id)
    {
        $this->denyAccessUnlessGranted('CMS_MEDIA_MANAGE');

        $album = $this->findAlbum($id);
        if ($this->isCsrfTokenValid('delete_activity_album_' . $album->getId(), $request->request->get('token'))) {
            $em = $this->getDoctrine()->getManager();
            $em->remove($album);
            $em->flush();
            $this->addFlash('success', 'Đã xóa album hình ảnh hoạt động.');
        }

        return $this->redirectToRoute('admin_activity_album_index');
    }

    private function findAlbum($id): ActivityAlbum
    {
        $album = $this->getDoctrine()->getRepository(ActivityAlbum::class)->find($id);
        if (!$album) {
            throw $this->createNotFoundException('Album hình ảnh hoạt động không tồn tại.');
        }

        return $album;
    }

    private function resolveUniqueSlug(ActivityAlbum $album, Slugger $slugger): string
    {
        $raw = trim((string) $album->getSlug());
        $base = $slugger->slugifyVn($raw !== '' ? $raw : (string) $album->getTitle());
        $base = preg_replace('/[^a-z0-9-]+/', '-', strtolower($base));
        $base = trim((string) preg_replace('/-+/', '-', $base), '-');

        if ($base === '') {
            $base = 'album-' . date('YmdHis');
        }

        $repo = $this->getDoctrine()->getRepository(ActivityAlbum::class);
        $candidate = $base;
        $suffix = 2;

        while (true) {
            $existing = $repo->findOneBy(['slug' => $candidate]);
            if (!$existing || ($album->getId() && $existing->getId() === $album->getId())) {
                return $candidate;
            }
            $candidate = $base . '-' . $suffix++;
        }
    }

    private function syncCoverAndMediaItems(ActivityAlbum $album, $coverMediaId, $albumItemsJson): void
    {
        $em = $this->getDoctrine()->getManager();
        $mediaRepo = $em->getRepository(Media::class);

        $coverId = (int) $coverMediaId;
        if ($coverId > 0) {
            $cover = $mediaRepo->find($coverId);
            $album->setCoverMedia($cover && $cover->isImage() ? $cover : null);
        } else {
            $album->setCoverMedia(null);
        }

        $items = json_decode((string) $albumItemsJson, true);
        if (!is_array($items)) {
            $items = [];
        }

        $existingByMediaId = [];
        foreach ($album->getMediaItems() as $existingItem) {
            if ($existingItem->getMedia()) {
                $existingByMediaId[$existingItem->getMedia()->getId()] = $existingItem;
            }
        }

        $keptMediaIds = [];
        $ordering = 0;

        foreach ($items as $item) {
            $mediaId = isset($item['id']) ? (int) $item['id'] : 0;
            if ($mediaId <= 0 || in_array($mediaId, $keptMediaIds, true)) {
                continue;
            }

            $media = $mediaRepo->find($mediaId);
            if (!$media || !$media->isImage()) {
                continue;
            }

            $albumMedia = isset($existingByMediaId[$mediaId]) ? $existingByMediaId[$mediaId] : new ActivityAlbumMedia();
            $albumMedia
                ->setAlbum($album)
                ->setMedia($media)
                ->setOrdering($ordering++)
                ->setAltOverride(isset($item['alt']) ? $item['alt'] : null)
                ->setCaptionOverride(isset($item['caption']) ? $item['caption'] : null);

            if (!isset($existingByMediaId[$mediaId])) {
                $album->addMediaItem($albumMedia);
            }

            $keptMediaIds[] = $mediaId;
        }

        foreach ($existingByMediaId as $mediaId => $existingItem) {
            if (!in_array($mediaId, $keptMediaIds, true)) {
                $album->removeMediaItem($existingItem);
                $em->remove($existingItem);
            }
        }

        // Auto-assign first album photo as cover if no explicit cover selected
        if (!$album->getCoverMedia() && !$album->getMediaItems()->isEmpty()) {
            $first = $album->getMediaItems()->first();
            if ($first && $first->getMedia()) {
                $album->setCoverMedia($first->getMedia());
            }
        }
    }

    private function serializeAlbumItems(ActivityAlbum $album): string
    {
        $items = [];

        foreach ($album->getMediaItems() as $albumMedia) {
            $media = $albumMedia->getMedia();
            if (!$media) {
                continue;
            }

            $items[] = [
                'id' => $media->getId(),
                'name' => $media->getOriginalName(),
                'thumb' => '/' . ltrim((string) ($media->getThumbnailPath() ?: $media->getPath()), '/'),
                'url' => '/' . ltrim((string) $media->getPath(), '/'),
                'alt' => $albumMedia->getAltOverride() ?: ($media->getAlt() ?: $media->getOriginalName()),
                'caption' => $albumMedia->getCaptionOverride() ?: ($media->getCaption() ?: ''),
            ];
        }

        return json_encode($items);
    }
}
