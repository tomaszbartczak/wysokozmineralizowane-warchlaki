<?php

namespace App\Entity;

use App\Repository\AdminUserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Konto panelu: administrator (ROLE_ADMIN) albo meteorolog (ROLE_METEOROLOGIST).
 * Tworzone w panelu (Konta) albo komendą app:admin:create, bez rejestracji przez stronę.
 */
#[ORM\Entity(repositoryClass: AdminUserRepository::class)]
#[ORM\Table(name: 'admin_user')]
#[ORM\UniqueConstraint(name: 'uniq_admin_email', columns: ['email'])]
#[UniqueEntity('email')]
class AdminUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
    private string $email;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    /** Skrót hasła (nigdy hasło wprost). */
    #[ORM\Column]
    private string $password = '';

    /** Hasło wpisane w formularzu — nie jest zapisywane w bazie. */
    #[Assert\Length(min: 8, max: 4096)]
    private ?string $plainPassword = null;

    public function __construct(string $email = '')
    {
        $this->email = $email;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = trim((string) $email);

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return $this->roles;
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /** Panel pozwala wybrać jedną rolę. */
    public function getRole(): ?string
    {
        return $this->roles[0] ?? null;
    }

    public function setRole(string $role): static
    {
        $this->roles = [$role];

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /** Wymagane przez interfejs w Symfony 7.x; od 7.3 oznaczone jako przestarzałe. */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
