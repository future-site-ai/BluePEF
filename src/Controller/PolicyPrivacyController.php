<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}')]
class PolicyPrivacyController extends AbstractController
{
    #[Route('/privacy-policy', name: 'user_privacy_policy')]
    public function policy(): Response
    {
        return $this->render('page/privacy.html.twig');
    }
}
