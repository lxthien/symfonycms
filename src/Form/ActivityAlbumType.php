<?php

namespace App\Form;

use App\Entity\ActivityAlbum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ActivityAlbumType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Tiêu đề album',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'VD: Ký kết hợp đồng xây nhà phố 3 tầng — Anh Hùng, Quận 7',
                ],
            ])
            ->add('slug', TextType::class, [
                'label' => 'Định danh ngắn (slug — dùng cho link chia sẻ #album-...)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Để trống sẽ tự tạo từ tiêu đề',
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Nhóm hoạt động',
                'choices' => ActivityAlbum::getCategoryChoices(),
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('location', TextType::class, [
                'label' => 'Địa điểm',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'VD: Quận 7, TP.HCM',
                ],
            ])
            ->add('eventDate', TextType::class, [
                'label' => 'Thời gian thực hiện',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'VD: Tháng 11/2026',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Mô tả ngắn (hiển thị trên thẻ album & lightbox)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Mô tả ngắn gọn 1–2 câu về cột mốc thi công hoặc buổi ký kết...',
                ],
            ])
            ->add('ordering', IntegerType::class, [
                'label' => 'Thứ tự ưu tiên (số nhỏ hiện trước)',
                'required' => false,
                'empty_data' => '0',
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('published', CheckboxType::class, [
                'label' => 'Hiển thị công khai trên website',
                'required' => false,
            ])
            ->add('coverMediaId', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ])
            ->add('albumItems', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ActivityAlbum::class,
        ]);
    }
}
