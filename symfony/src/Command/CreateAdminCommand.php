<?php

namespace App\Command;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tworzy konto administratora panelu albo zmienia hasło istniejącego konta.
 * Hasło jest wpisywane niewidocznie i zapisywane wyłącznie jako skrót.
 */
#[AsCommand(name: 'app:admin:create', description: 'Tworzy konto administratora (lub zmienia hasło istniejącego)')]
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
        $this->addArgument('username', InputArgument::REQUIRED, 'Login administratora');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = trim((string) $input->getArgument('username'));

        if ($username === '' || mb_strlen($username) > 180) {
            $io->error('Login musi mieć od 1 do 180 znaków.');

            return Command::FAILURE;
        }

        $question = (new Question('Hasło'))->setHidden(true);
        $password = (string) $io->askQuestion($question);
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error(sprintf('Hasło musi mieć co najmniej %d znaków.', self::MIN_PASSWORD_LENGTH));

            return Command::FAILURE;
        }
        $repeat = (string) $io->askQuestion((new Question('Powtórz hasło'))->setHidden(true));
        if (!hash_equals($password, $repeat)) {
            $io->error('Hasła nie są takie same.');

            return Command::FAILURE;
        }

        $admin = $this->admins->findOneBy(['username' => $username]);
        $isNew = $admin === null;
        $admin ??= new AdminUser($username);
        $admin->setPassword($this->hasher->hashPassword($admin, $password));

        $this->em->persist($admin);
        $this->em->flush();

        $io->success($isNew ? "Utworzono konto administratora „{$username}”." : "Zmieniono hasło administratora „{$username}”.");

        return Command::SUCCESS;
    }
}
