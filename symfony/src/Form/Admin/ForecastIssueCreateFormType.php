<?php

namespace App\Form\Admin;

use App\Entity\Station;
use App\Forecast\AdminForecastFactory;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Formularz ręcznego dodania wydania prognozy (SCRUM-29). */
class ForecastIssueCreateFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('station', EntityType::class, [
                'label' => 'Stacja',
                'class' => Station::class,
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('s')->orderBy('s.isActive', 'DESC')->addOrderBy('s.code', 'ASC'),
                'choice_label' => static fn (Station $s): string => sprintf('%s — %s (%s)%s', $s->getCode(), $s->getName(), $s->getMeteorologistName(), $s->isActive() ? '' : ' — nieaktywna'),
                'placeholder' => '— wybierz stację —',
            ])
            ->add('issueDate', DateType::class, [
                'label' => 'Dzień wydania',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'help' => 'Wydanie obejmuje ten dzień i 5 kolejnych (48 przedziałów 3h).',
                'invalid_message' => 'Podaj poprawną datę.',
            ])
            ->add('prefill', ChoiceType::class, [
                'label' => 'Wartości startowe',
                'expanded' => true,
                'choices' => [
                    'Skopiuj z poprzedniego wydania stacji (brakujące przedziały z generatora)' => AdminForecastFactory::PREFILL_PREVIOUS,
                    'Wygeneruj modelem pogody (jak app:forecast:generate)' => AdminForecastFactory::PREFILL_GENERATOR,
                ],
                'help' => 'Po utworzeniu poprawisz wartości w tabeli wydania.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ForecastIssueCreateInput::class,
            'csrf_token_id' => 'admin_forecast_new',
            'csrf_message' => 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
        ]);
    }
}
