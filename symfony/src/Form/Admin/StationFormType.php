<?php

namespace App\Form\Admin;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Formularz dodawania/edycji stacji meteo (SCRUM-28). */
class StationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('code', TextType::class, [
                'label' => 'Kod stacji',
                'help' => 'Unikalny, np. LOD-01. Wielkie litery, cyfry i myślniki.',
                'attr' => ['maxlength' => 20, 'autofocus' => true, 'style' => 'text-transform:uppercase'],
            ])
            ->add('name', TextType::class, [
                'label' => 'Nazwa',
                'attr' => ['maxlength' => 100, 'placeholder' => 'np. Stacja Łódź'],
            ])
            ->add('meteorologistName', TextType::class, [
                'label' => 'Meteorolog',
                'help' => 'Osoba prowadząca stację (widoczna w rankingu).',
                'attr' => ['maxlength' => 100],
            ])
            ->add('latitude', NumberType::class, [
                'label' => 'Szerokość geograficzna',
                'scale' => 6,
                'html5' => true,
                'help' => 'Stopnie dziesiętne WGS84, np. 51.759445',
                'invalid_message' => 'Podaj liczbę, np. 51.759445.',
                'attr' => ['step' => 'any', 'min' => AdminChoices::MIN_LATITUDE, 'max' => AdminChoices::MAX_LATITUDE],
            ])
            ->add('longitude', NumberType::class, [
                'label' => 'Długość geograficzna',
                'scale' => 6,
                'html5' => true,
                'help' => 'Stopnie dziesiętne WGS84, np. 19.457216',
                'invalid_message' => 'Podaj liczbę, np. 19.457216.',
                'attr' => ['step' => 'any', 'min' => AdminChoices::MIN_LONGITUDE, 'max' => AdminChoices::MAX_LONGITUDE],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Stacja aktywna (bierze udział w prognozach)',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => StationInput::class,
            'csrf_token_id' => 'admin_station',
            'csrf_message' => 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
        ]);
    }
}
