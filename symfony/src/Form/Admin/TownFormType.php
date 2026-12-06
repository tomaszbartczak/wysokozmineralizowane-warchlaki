<?php

namespace App\Form\Admin;

use App\Enum\TownType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Formularz dodawania/edycji miejscowości (SCRUM-27). Nazwa z sufiksem FormType, bo App\Enum\TownType już istnieje. */
class TownFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nazwa',
                'attr' => ['maxlength' => 100, 'autofocus' => true],
            ])
            ->add('type', EnumType::class, [
                'class' => TownType::class,
                'label' => 'Rodzaj',
                'placeholder' => '— wybierz —',
                'choice_label' => fn (TownType $type) => match ($type) {
                    TownType::City => 'miasto',
                    TownType::Village => 'wieś',
                },
                'invalid_message' => 'Wybierz rodzaj z listy.',
            ])
            ->add('voivodeship', ChoiceType::class, [
                'label' => 'Województwo',
                'placeholder' => '— wybierz —',
                'choices' => AdminChoices::voivodeshipChoices(),
                'invalid_message' => 'Wybierz województwo z listy.',
            ])
            ->add('county', TextType::class, [
                'label' => 'Powiat',
                'required' => false,
                'attr' => ['maxlength' => 50],
            ])
            ->add('terytSimc', TextType::class, [
                'label' => 'Kod SIMC (TERYT)',
                'required' => false,
                'help' => '7 cyfr. Po tym kodzie komenda app:towns:import aktualizuje rekordy — miejscowości dodane ręcznie mogą go nie mieć.',
                'attr' => ['maxlength' => 7, 'inputmode' => 'numeric', 'pattern' => '\d{7}'],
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
            ->add('population', IntegerType::class, [
                'label' => 'Liczba mieszkańców',
                'required' => false,
                'help' => 'Opcjonalnie — większe miejscowości są wyżej w podpowiedziach wyszukiwarki.',
                'invalid_message' => 'Podaj liczbę całkowitą.',
                'attr' => ['min' => 0],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TownInput::class,
            'csrf_token_id' => 'admin_town',
            'csrf_message' => 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
        ]);
    }
}
