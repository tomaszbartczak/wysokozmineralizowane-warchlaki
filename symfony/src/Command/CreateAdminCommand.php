<?php

namespace App\Command;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tworzy konto panelu albo zmienia hasło i rolę istniejącego konta.
 * Hasło jest wpisywane niewidocznie i zapisywane wyłącznie jako skrót.
 */
#[AsCommand(name: 'app:admin:create', description: 'Tworzy konto administratora lub meteorologa (--meteorologist)')]
class CreateAdminCommand extends Command
{
    private const MIN_PASSWORD_LENGTH = 8;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUserRepository $admins,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Adres e-mail (login)');
        $this->addOption('meteorologist', null, InputOption::VALUE_NONE, 'Konto meteorologa zamiast administratora');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = trim((string) $input->getArgument('email'));
        $admin = $this->admins->findOneBy(['email' => $email]);
        $isNew = null === $admin;

        // istniejące konto (np. sprzed logowania e-mailem) można edytować bez sprawdzania formatu
        if ($isNew && (false === filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180)) {
            $io->error('Podaj poprawny adres e-mail.');

            return Command::FAILURE;
        }

        $password = (string) $io->askQuestion((new Question('Hasło'))->setHidden(true));
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error(sprintf('Hasło musi mieć co najmniej %d znaków.', self::MIN_PASSWORD_LENGTH));

            return Command::FAILURE;
        }
        $repeat = (string) $io->askQuestion((new Question('Powtórz hasło'))->setHidden(true));
        if (!hash_equals($password, $repeat)) {
            $io->error('Hasła nie są takie same.');

            return Command::FAILURE;
        }

        $role = $input->getOption('meteorologist') ? 'ROLE_METEOROLOGIST' : 'ROLE_ADMIN';
        $admin ??= new AdminUser($email);
        $admin->setRoles([$role])->setPassword($this->hasher->hashPassword($admin, $password));

        $this->em->persist($admin);
        $this->em->flush();

        $io->success(sprintf('%s konto „%s” (%s).', $isNew ? 'Utworzono' : 'Zaktualizowano', $email, $role));

        return Command::SUCCESS;
    }
}
