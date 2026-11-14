<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\CityRepository;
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

#[Route('/{_locale}/profile/travelling')]
class TravellingController extends AbstractController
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
    #[Route('/', name: 'travelling')]
    public function index(Security $security, CityRepository $cityRepository     ,CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'TRAVELLING']);
        $questions = $questionRepository->findBy(['category' => $category]);
        $user = $security->getUser();
        $company  = $user->getCompany();
        $city = $company->getCity();
        $country = $company->getCountry();
        $local_cites = [];
        if($country){
            $local_cites = $cityRepository->findBy(['country_iso2' => $country->getCountryIso2()]);
        }

        $travelling_data = [
            'company' => $company,
            'city' => $city,
            'country' => $country,
            'local_cites' => $local_cites,
        ];

        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }





        return $this->render('travelling/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'travelling_data' => $travelling_data,
            'answers' => $answers,


        ]);
    }

}
