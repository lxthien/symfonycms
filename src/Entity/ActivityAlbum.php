<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Table(name="activity_album", indexes={
 *     @ORM\Index(name="idx_activity_album_category", columns={"category"}),
 *     @ORM\Index(name="idx_activity_album_pub_order", columns={"published", "ordering", "createdAt"})
 * })
 * @ORM\Entity(repositoryClass="App\Repository\ActivityAlbumRepository")
 */
class ActivityAlbum
{
    public const CAT_CONTRACT = 'ky-ket-hop-dong';
    public const CAT_STRUCTURE = 'khoi-cong-phan-tho';
    public const CAT_HANDOVER = 'hoan-thien-ban-giao';
    public const CAT_TEAM = 'doi-ngu-hoat-dong';

    public const CATEGORIES = [
        self::CAT_CONTRACT => 'Ký kết hợp đồng',
        self::CAT_STRUCTURE => 'Khởi công & Phần thô',
        self::CAT_HANDOVER => 'Hoàn thiện & Bàn giao',
        self::CAT_TEAM => 'Đội ngũ & Hoạt động',
    ];

    /**
     * @ORM\Column(name="id", type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private $id;

    /**
     * @ORM\Column(name="title", type="string", length=255)
     * @Assert\NotBlank(message="Vui lòng nhập tiêu đề album.")
     * @Assert\Length(max=255)
     */
    private $title;

    /**
     * @ORM\Column(name="slug", type="string", length=255, unique=true)
     */
    private $slug;

    /**
     * @ORM\Column(name="category", type="string", length=64)
     * @Assert\NotBlank()
     */
    private $category = self::CAT_CONTRACT;

    /**
     * @ORM\Column(name="location", type="string", length=255, nullable=true)
     */
    private $location;

    /**
     * @ORM\Column(name="event_date", type="string", length=100, nullable=true)
     */
    private $eventDate;

    /**
     * @ORM\Column(name="description", type="text", nullable=true)
     */
    private $description;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Media")
     * @ORM\JoinColumn(name="cover_media_id", referencedColumnName="id", nullable=true, onDelete="SET NULL")
     */
    private $coverMedia;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\ActivityAlbumMedia", mappedBy="album", cascade={"persist", "remove"}, orphanRemoval=true)
     * @ORM\OrderBy({"ordering" = "ASC", "id" = "ASC"})
     */
    private $mediaItems;

    /**
     * @ORM\Column(name="ordering", type="integer")
     */
    private $ordering = 0;

    /**
     * @ORM\Column(name="published", type="boolean")
     */
    private $published = true;

    /**
     * @Gedmo\Timestampable(on="create")
     * @ORM\Column(name="createdAt", type="datetime")
     */
    private $createdAt;

    /**
     * @Gedmo\Timestampable(on="update")
     * @ORM\Column(name="updatedAt", type="datetime")
     */
    private $updatedAt;

    public function __construct()
    {
        $this->mediaItems = new ArrayCollection();
    }

    public function getId() { return $this->id; }

    public function getTitle() { return $this->title; }
    public function setTitle($title) { $this->title = trim((string) $title); return $this; }

    public function getSlug() { return $this->slug; }
    public function setSlug($slug) { $this->slug = trim((string) $slug); return $this; }

    public function getCategory() { return $this->category; }
    public function setCategory($category)
    {
        $category = (string) $category;
        $this->category = isset(self::CATEGORIES[$category]) ? $category : self::CAT_CONTRACT;
        return $this;
    }

    public function getCategoryLabel()
    {
        return isset(self::CATEGORIES[$this->category]) ? self::CATEGORIES[$this->category] : self::CATEGORIES[self::CAT_CONTRACT];
    }

    public function getLocation() { return $this->location; }
    public function setLocation($location) { $this->location = trim((string) $location) ?: null; return $this; }

    public function getEventDate() { return $this->eventDate; }
    public function setEventDate($eventDate) { $this->eventDate = trim((string) $eventDate) ?: null; return $this; }

    public function getDescription() { return $this->description; }
    public function setDescription($description) { $this->description = trim((string) $description) ?: null; return $this; }

    public function getCoverMedia() { return $this->coverMedia; }
    public function setCoverMedia(?Media $coverMedia = null) { $this->coverMedia = $coverMedia; return $this; }

    /**
     * @return Collection|ActivityAlbumMedia[]
     */
    public function getMediaItems() { return $this->mediaItems; }

    public function addMediaItem(ActivityAlbumMedia $item)
    {
        if (!$this->mediaItems->contains($item)) {
            $this->mediaItems->add($item);
            $item->setAlbum($this);
        }
        return $this;
    }

    public function removeMediaItem(ActivityAlbumMedia $item)
    {
        $this->mediaItems->removeElement($item);
        return $this;
    }

    public function getOrdering() { return $this->ordering; }
    public function setOrdering($ordering) { $this->ordering = (int) $ordering; return $this; }

    public function isPublished() { return (bool) $this->published; }
    public function getPublished() { return (bool) $this->published; }
    public function setPublished($published) { $this->published = (bool) $published; return $this; }

    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }

    public function getEffectiveCoverMedia(): ?Media
    {
        if ($this->coverMedia && $this->coverMedia->isImage()) {
            return $this->coverMedia;
        }

        foreach ($this->mediaItems as $item) {
            if ($item->getMedia() && $item->getMedia()->isImage()) {
                return $item->getMedia();
            }
        }

        return null;
    }

    /**
     * Return up to $limit distinct displayable image Media items for collage/filmstrip previews.
     *
     * @return Media[]
     */
    public function getPreviewMedia(int $limit = 4): array
    {
        $result = [];
        $seen = [];

        if ($this->coverMedia && $this->coverMedia->isImage()) {
            $seen[$this->coverMedia->getId()] = true;
            $result[] = $this->coverMedia;
        }

        foreach ($this->mediaItems as $item) {
            if (count($result) >= $limit) {
                break;
            }
            $media = $item->getMedia();
            if ($media && $media->isImage() && !isset($seen[$media->getId()])) {
                $seen[$media->getId()] = true;
                $result[] = $media;
            }
        }

        return $result;
    }

    /**
     * Total distinct displayable photos in the album (cover + gallery items).
     */
    public function getPhotoCount(): int
    {
        $ids = [];
        foreach ($this->mediaItems as $item) {
            $media = $item->getMedia();
            if ($media && $media->isImage()) {
                $ids[$media->getId()] = true;
            }
        }
        if (empty($ids) && $this->coverMedia && $this->coverMedia->isImage()) {
            $ids[$this->coverMedia->getId()] = true;
        }

        return count($ids);
    }

    public static function getCategoryChoices(): array
    {
        return array_flip(self::CATEGORIES);
    }
}
