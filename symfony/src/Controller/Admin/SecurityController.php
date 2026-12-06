<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Logowanie do panelu administratora (SCRUM-26).
 * Samo sprawdzenie loginu i hasła (oraz tokenu CSRF i limitu prób) wykonuje firewall „admin” z security.yaml.
 */
class SecurityController extends AbstractController
{
    #[Route('/admin/login', name: 'admin_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Zalogowany administrator nie musi widzieć formularza ponownie.
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->render('admin/security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/admin/logout', name: 'admin_logout', methods: ['GET'])]
    public function logout(): never
    {
        // Ten kod nigdy się nie wykona — wylogowanie przechwytuje firewall (sekcja logout w security.yaml).
        throw new \LogicException('Wylogowanie obsługuje firewall.');
    }
}
