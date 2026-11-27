<?php

namespace App\Repository;

use App\Entity\ActivityAlbum;
use Doctrine\ORM\EntityRepository;

class ActivityAlbumRepository extends EntityRepository
{
    /**
     * @return ActivityAlbum[]
     */
    public function findPublishedOrdered()
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.coverMedia', 'cm')->addSelect('cm')
            ->leftJoin('a.mediaItems', 'mi')->addSelect('mi')
            ->leftJoin('mi.media', 'm')->addSelect('m')
            ->where('a.published = :published')
            ->setParameter('published', true)
            ->orderBy('a.ordering', 'ASC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->addOrderBy('mi.ordering', 'ASC')
            ->addOrderBy('mi.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return ActivityAlbum[]
     */
    public function findLatestPublished($limit = 4)
    {
        $ids = $this->createQueryBuilder('a')
            ->select('a.id')
            ->where('a.published = :published')
            ->setParameter('published', true)
            ->orderBy('a.ordering', 'ASC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->setMaxResults((int) $limit)
            ->getQuery()
            ->getSingleColumnResult();

        if (empty($ids)) {
            return [];
        }

        $albums = $this->createQueryBuilder('a')
            ->leftJoin('a.coverMedia', 'cm')->addSelect('cm')
            ->leftJoin('a.mediaItems', 'mi')->addSelect('mi')
            ->leftJoin('mi.media', 'm')->addSelect('m')
            ->where('a.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('a.ordering', 'ASC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->addOrderBy('mi.ordering', 'ASC')
            ->addOrderBy('mi.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $albums;
    }

    public function createAdminFilteredQueryBuilder(array $filters = [])
    {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.coverMedia', 'cm')->addSelect('cm')
            ->leftJoin('a.mediaItems', 'mi')->addSelect('mi')
            ->leftJoin('mi.media', 'm')->addSelect('m')
            ->orderBy('a.ordering', 'ASC')
            ->addOrderBy('a.createdAt', 'DESC');

        $q = trim((string) (isset($filters['q']) ? $filters['q'] : ''));
        if ($q !== '') {
            $qb->andWhere('a.title LIKE :q OR a.location LIKE :q OR a.description LIKE :q OR a.slug LIKE :q')
                ->setParameter('q', '%' . $q . '%');
        }

        $category = trim((string) (isset($filters['category']) ? $filters['category'] : ''));
        if ($category !== '' && isset(ActivityAlbum::CATEGORIES[$category])) {
            $qb->andWhere('a.category = :category')
                ->setParameter('category', $category);
        }

        $published = isset($filters['published']) ? (string) $filters['published'] : '';
        if ($published === '1' || $published === '0') {
            $qb->andWhere('a.published = :published')
                ->setParameter('published', $published === '1');
        }

        return $qb;
    }
}
