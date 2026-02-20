<?php

namespace App\Form;

use App\Dto\ConnectionConfig;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConnectionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('driver', ChoiceType::class, [
                'choices' => [
                    'MySQL/MariaDB' => 'pdo_mysql',
                    'PostgreSQL' => 'pdo_pgsql',
                    'SQLite' => 'pdo_sqlite',
                ],
                'attr' => ['class' => 'form-select']
            ])
            ->add('host', TextType::class, [
                'attr' => ['class' => 'form-control', 'placeholder' => '127.0.0.1']
            ])
            ->add('port', IntegerType::class, [
                'attr' => ['class' => 'form-control']
            ])
            ->add('dbname', TextType::class, [
                'label' => 'Database Name',
                'attr' => ['class' => 'form-control']
            ])
            ->add('user', TextType::class, [
                'attr' => ['class' => 'form-control']
            ])
            ->add('password', PasswordType::class, [
                'required' => false,
                'always_empty' => false,
                'attr' => ['class' => 'form-control']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ConnectionConfig::class,
        ]);
    }
}
