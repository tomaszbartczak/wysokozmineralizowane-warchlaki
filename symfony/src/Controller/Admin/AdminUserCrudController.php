<?php

namespace App\Controller\Admin;

use App\Entity\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\NotBlank;

/** Konta panelu (WF-12). Tylko dla administratora. */
#[IsGranted('ROLE_ADMIN')]
class AdminUserCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return AdminUser::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Konto')
            ->setEntityLabelInPlural('Konta')
            ->setPageTitle(Crud::PAGE_NEW, 'Nowe konto');
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'E-mail');
        yield ChoiceField::new('role', 'Rola')->setChoices(['Administrator' => 'ROLE_ADMIN', 'Meteorolog' => 'ROLE_METEOROLOGIST']);

        $password = TextField::new('plainPassword', 'Hasło')->setFormType(PasswordType::class)->onlyOnForms();
        yield Crud::PAGE_NEW === $pageName
            ? $password->setRequired(true)->setFormTypeOption('constraints', [new NotBlank()])
            : $password->setRequired(false)->setHelp('Zostaw puste, żeby nie zmieniać hasła.');
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        // administrator nie może sam sobie odebrać uprawnień
        if ($entityInstance === $this->getUser()) {
            $entityInstance->setRole('ROLE_ADMIN');
        }
        $this->hashPassword($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance === $this->getUser()) {
            $this->addFlash('danger', 'Nie można usunąć własnego konta.');

            return;
        }
        parent::deleteEntity($entityManager, $entityInstance);
    }

    private function hashPassword(AdminUser $user): void
    {
        if ($user->getPlainPassword()) {
            $user->setPassword($this->hasher->hashPassword($user, $user->getPlainPassword()));
            $user->setPlainPassword(null);
        }
    }
}
