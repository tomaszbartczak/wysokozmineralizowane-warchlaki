<?php

namespace App\Form\Admin;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** Formularz importu prognoz meteorologów z pliku (SCRUM-24). */
class ForecastImportFormType extends AbstractType
{
    public const MAX_FILE_SIZE = '5M';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('file', FileType::class, [
                'label' => 'Plik z prognozami (.csv lub .json)',
                'help' => 'UTF-8, maks. '.self::MAX_FILE_SIZE.'B. Format opisany poniżej — możesz pobrać gotowy szablon.',
                'attr' => ['accept' => '.csv,.json,.txt,text/csv,application/json'],
                'constraints' => [
                    new Assert\NotNull(message: 'Wybierz plik.'),
                    new Assert\File(maxSize: self::MAX_FILE_SIZE, maxSizeMessage: 'Plik jest za duży ({{ size }} {{ suffix }}), maksymalnie {{ limit }} {{ suffix }}.'),
                ],
            ])
            ->add('overwrite', CheckboxType::class, [
                'label' => 'Zastąp istniejące wydania (ta sama stacja i dzień wydania)',
                'required' => false,
            ])
            ->add('dryRun', CheckboxType::class, [
                'label' => 'Tylko sprawdź plik — nic nie zapisuj',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_token_id' => 'admin_forecast_import',
            'csrf_message' => 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
        ]);
    }
}
