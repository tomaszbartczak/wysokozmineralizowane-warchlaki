<?php

namespace App\Form\Admin;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Tabela edycji wydania prognozy: wszystkie przedziały 3h naraz (SCRUM-29). */
class ForecastIssueFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Liczba przedziałów jest stała — nie dodajemy ani nie usuwamy wierszy z poziomu formularza.
        $builder->add('entries', CollectionType::class, [
            'entry_type' => ForecastEntryFormType::class,
            'allow_add' => false,
            'allow_delete' => false,
            'label' => false,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ForecastIssueInput::class,
            'csrf_token_id' => 'admin_forecast_issue',
            'csrf_message' => 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.',
        ]);
    }
}
