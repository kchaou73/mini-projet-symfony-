<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Produit;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;
class ProduitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title')
            ->add('price', NumberType::class, [
                'scale' => 2,
                'attr'  => [
                    'min'  => '0',
                    'step' => '0.01',
                    'placeholder' => '0.00',
                ],
            ])
            ->add('descreption')
            ->add('stock', IntegerType::class, [
                'attr' => ['min' => 0],
            ])
            ->add('image', FileType::class, [
                'label'    => 'Product Image',
                'mapped'   => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize'   => '2M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
                    ])
                ],
            ])
            ->add('category', EntityType::class, [
                'class'        => Category::class,
                'choice_label' => 'name',
                'placeholder'  => 'Select a category',
            ])
            ->add('galleryImages', FileType::class, [
    'label'    => 'Gallery Images',
    'mapped'   => false,
    'required' => false,
    'multiple' => true,
    'attr'     => ['multiple' => 'multiple'],
    'constraints' => [
        new All([
            new File([
                'maxSize'   => '2M',
                'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
            ])
        ])
    ],
])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}