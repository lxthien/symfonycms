<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

use Gedmo\Mapping\Annotation as Gedmo;

/**
 * @ORM\Entity
 * @ORM\Table(
 *     name="rating",
 *     indexes={@ORM\Index(name="idx_rating_target", columns={"target_type", "news_id"})}
 * )
 */

class Rating
{
    public const TARGET_NEWS = 'news';
    public const TARGET_CATEGORY = 'category';

    /**
     * @var int
     *
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * Target entity type: 'news' (covers post, 1_column landing post, and page) or 'category' (category landing page).
     *
     * @var string
     *
     * @ORM\Column(name="target_type", type="string", length=32, nullable=false, options={"default": "news"})
     */
    private $targetType = self::TARGET_NEWS;

    /**
     * @var int
     *
     * @ORM\Column(name="news_id", type="integer", nullable=false)
     * @Assert\NotBlank(message="news.blank")
     */
    private $news_id;

    /**
     * @var int
     *
     * @ORM\Column(name="rating", type="integer", nullable=false)
     * @Assert\NotBlank(message="rating.blank")
     */
    private $rating;

    /**
     * @var \DateTime
     *
     * @Gedmo\Timestampable(on="create")
     * @ORM\Column(name="createdAt", type="datetime") 
     */
    private $createdAt;

    /**
     * @var \DateTime
     *
     * @Gedmo\Timestampable(on="update")
     * @ORM\Column(name="updatedAt", type="datetime")
     */
    private $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    /**
     * Get rating ID
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set news ID
     *
     * @param int $newsId
     * @return Rating
     */
    public function setNewsId($newsId)
    {
        $this->news_id = $newsId;

        return $this;
    }

    /**
     * Get news ID (or category ID when targetType = 'category')
     *
     * @return int
     */
    public function getNewsId()
    {
        return $this->news_id;
    }

    /**
     * Set target type ('news' or 'category')
     *
     * @param string $targetType
     * @return Rating
     */
    public function setTargetType(string $targetType)
    {
        $this->targetType = $targetType;

        return $this;
    }

    /**
     * Get target type ('news' or 'category')
     *
     * @return string
     */
    public function getTargetType(): string
    {
        return $this->targetType ?: self::TARGET_NEWS;
    }

    /**
     * Set rating
     *
     * @param int $rating
     * @return Rating
     */
    public function setRating($rating)
    {
        $this->rating = $rating;

        return $this;
    }

    /**
     * Get rating
     *
     * @return int
     */
    public function getRating()
    {
        return $this->rating;
    }

    /**
     * Set createdAt
     *
     * @param \DateTime $createdAt
     * @return Rating
     */
    public function setCreatedAt($createdAt)
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * Get createdAt
     *
     * @return \DateTime
     */
    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    /**
     * Set updatedAt
     *
     * @param \DateTime $updatedAt
     * @return Rating
     */
    public function setUpdatedAt($updatedAt)
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Get updatedAt
     *
     * @return \DateTime
     */
    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }
}