<?php

namespace App\Form;

use App\Category\NewsCategoryTreeBuilder;
use App\Entity\NewsCategory;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\Type\DateTimePickerType;
use App\Form\Type\TagsInputType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Vich\UploaderBundle\Form\Type\VichFileType;

class NewsCategoryType extends AbstractType
{
    private $treeBuilder;
    private $em;

    public function __construct(NewsCategoryTreeBuilder $treeBuilder, EntityManagerInterface $em)
    {
        $this->treeBuilder = $treeBuilder;
        $this->em = $em;
    }

    /**
     * {@inheritdoc}
     */
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        list($parentChoices, $parentDepths) = $this->buildParentChoices($builder->getData());

        $builder
            ->add('parentcat', EntityType::class, [
                'class' => NewsCategory::class,
                'property_path' => 'parentCategory',
                'choices' => $parentChoices,
                'choice_label' => function (NewsCategory $category) use ($parentDepths) {
                    $depth = $parentDepths[$category->getId()] ?? 0;

                    if ($depth === 0) {
                        return $category->getName();
                    }

                    // Khoảng trắng không ngắt để trình duyệt không gộp phần thụt lề trong <option>.
                    return str_repeat("\u{00A0}\u{00A0}\u{00A0}\u{00A0}", $depth - 1) . "\u{00A0}\u{00A0}└\u{00A0}" . $category->getName();
                },
                'required' => false,
                'placeholder' => '— Không có (danh mục gốc) —',
                'label' => 'label.parentcat',
            ])
            ->add('name', TextType::class, [
                'attr' => ['class' => 'sluggable', 'autofocus' => true],
                'label' => 'label.name',
            ])
            ->add('titleLandingPage', TextType::class, [
                'required' => false,
                'label' => 'Tiêu đề trang Landing',
            ])
            ->add('url', TextType::class, [
                'attr' => ['class' => 'url slug-field'],
                'label' => 'label.url',
            ])
            ->add('imageFile', VichFileType::class, [
                'required' => false,
                'allow_delete' => true,
            ])
            ->add('mediaImageId', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'attr' => ['class' => 'txt-ckeditor', 'data-height' => '300'],
                'label' => 'label.description',
            ])
            ->add('content', TextareaType::class, [
                'attr' => ['class' => 'txt-ckeditor', 'data-height' => '600'],
                'label' => 'Nội dung',
            ])
            ->add('enable', CheckboxType::class, [
                'required' => false,
                'label' => 'label.enable',
            ])
            ->add('sortBy', ChoiceType::class, [
                'required' => false,
                'label' => 'label.sortBy',
                'choices' => ['label.default' => '{"createdAt":"desc"}', 'label.ordering' => '{"ordering":"asc"}'],
                'placeholder' => false,
                'empty_data' => '{"createdAt":"desc"}'
            ])
            ->add('pageTitle', TextType::class, [
                'required' => false,
                'label' => 'label.pageTitle',
            ])
            ->add('pageDescription', TextareaType::class, [
                'required' => false,
                'label' => 'label.pageDescription',
            ])
            ->add('pageKeyword', TextType::class, [
                'required' => false,
                'label' => 'label.pageKeyword',
            ])
            ->add('isIndex', CheckboxType::class, [
                'required' => false,
                'label' => 'Index',
            ])
            ->add('isFollow', CheckboxType::class, [
                'required' => false,
                'label' => 'Follow',
            ])
            ->add('schemaMarkup', TextareaType::class, [
                'attr' => [
                    'rows' => '12',
                    'placeholder' => '{"@context":"https://schema.org","@type":"CollectionPage",...}',
                ],
                'required' => false,
                'label' => 'Schema JSON-LD override',
            ])
        ;
    }

    /**
     * Danh mục cha theo thứ tự cây (cha trước, con thụt lề phía sau).
     * Khi sửa: bỏ chính danh mục đó và nhánh con của nó để không tạo vòng lặp,
     * nhưng luôn giữ lại danh mục cha đang được gán (kể cả dữ liệu cũ bị lỗi).
     */
    private function buildParentChoices($current)
    {
        $categories = $this->em->getRepository(NewsCategory::class)
            ->createQueryBuilder('c')
            ->leftJoin('c.parentcat', 'parent')
            ->addSelect('parent')
            ->getQuery()
            ->getResult();

        $currentId = $current instanceof NewsCategory ? $current->getId() : null;
        $currentParent = $current instanceof NewsCategory ? $current->getParentCategory() : null;
        $currentParentId = $currentParent ? $currentParent->getId() : null;

        $choices = [];
        $depths = [];
        $skipBelowDepth = null;

        foreach ($this->treeBuilder->flatten($categories) as $item) {
            $category = $item['category'];
            $depth = (int) $item['depth'];

            if ($skipBelowDepth !== null && $depth > $skipBelowDepth) {
                if ($category->getId() !== $currentParentId) {
                    continue;
                }
            } else {
                $skipBelowDepth = null;
            }

            if ($currentId !== null && $category->getId() === $currentId) {
                $skipBelowDepth = $depth;
                continue;
            }

            $choices[] = $category;
            $depths[$category->getId()] = $depth;
        }

        return [$choices, $depths];
    }

    /**
     * {@inheritdoc}
     */
    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => NewsCategory::class,
        ]);
    }
}
