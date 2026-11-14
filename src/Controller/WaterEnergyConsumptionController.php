<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\QuestionRepository;
use App\Repository\UserAnswersRepository;
use App\Services\WaterService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/profile/water-energy-consumption')]
class WaterEnergyConsumptionController extends AbstractController
{
    private WaterService $waterService ;
    private EntityManagerInterface $entityManager;
    private FormFactoryInterface $formFactory;

    public function __construct( EntityManagerInterface $entityManager, FormFactoryInterface $formFactory, WaterService $waterService )
    {
        $this->waterService = $waterService;
        $this->entityManager = $entityManager;
        $this->formFactory = $formFactory;
    }

    /**
     * @throws NonUniqueResultException
     */
    #[Route('/', name: 'water_energy_consumption')]
    public function index(Security $security   , CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'WATER_AND_ENERGY_CONSUMPTION']);
        $questions = $questionRepository->findBy(['category' => $category]);
        $user = $security->getUser();



        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }

        return $this->render('water_energy_consumption/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'answers' => $answers,


        ]);
    }
}
