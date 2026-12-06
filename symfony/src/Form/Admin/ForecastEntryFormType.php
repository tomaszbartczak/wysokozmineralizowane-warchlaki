<?php

namespace App\Form\Admin;

use App\Enum\WeatherCondition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Wiersz tabeli edycji wydania — jeden przedział 3h (SCRUM-29). Etykiety są w nagłówku tabeli. */
class ForecastEntryFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $decimal = static fn (string $label, string $step = '0.1'): array => [
            'label' => $label,
            'scale' => 1,
            'html5' => true,
            'invalid_message' => 'Podaj liczbę.',
            'attr' => ['step' => $step, 'class' => 'cell'],
        ];
        $integer = static fn (string $label): array => [
            'label' => $label,
            'invalid_message' => 'Podaj liczbę całkowitą.',
            'attr' => ['class' => 'cell'],
        ];

        $builder
            ->add('temperature', NumberType::class, $decimal('Temperatura °C'))
            ->add('precipitationMm', NumberType::class, $decimal('Opad mm'))
            ->add('precipitationProbability', IntegerType::class, $integer('Szansa opadu %'))
            ->add('windSpeed', NumberType::class, $decimal('Wiatr km/h'))
            ->add('windDirection', IntegerType::class, $integer('Kierunek °'))
            ->add('cloudCover', IntegerType::class, $integer('Zachmurzenie %'))
            ->add('humidity', IntegerType::class, $integer('Wilgotność %'))
            ->add('pressure', IntegerType::class, $integer('Ciśnienie hPa'))
            ->add('condition', EnumType::class, [
                'label' => 'Stan pogody',
                'class' => WeatherCondition::class,
                'choice_label' => static fn (WeatherCondition $c): string => $c->label(),
                'attr' => ['class' => 'cell cell-wide'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ForecastEntryInput::class]);
    }
}
