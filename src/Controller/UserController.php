<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\CategoryRepository;
use App\Repository\CityRepository;
use App\Repository\CompanyRepository;
use App\Repository\QuestionRepository;
use App\Repository\UserAnswersRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/{_locale}/admin/user')]
class UserController extends AbstractController
{
    #[Route('/', name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('user/index.html.twig', [
            'users' => $userRepository->getUsers('ROLE_USER',false),
        ]);
    }

    #[Route('/new/{company_id}', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request,int $company_id, CompanyRepository $companyRepository,  EntityManagerInterface $entityManager, FormFactoryInterface $formFactory,UserPasswordHasherInterface $hasher): Response
    {
        $user = new User();
        $form = $formFactory->create(UserType::class, $user);
        $form->handleRequest($request);
        $company = $companyRepository->findOneBy(['id'=>$company_id]);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRoles(['ROLE_USER']);
            $user->setCompany($company);

            if($form->get('password')->getData() != null && $form->get('password')->getData() != ""){

                $password = $hasher->hashPassword($user, $form->get('password')->getData());
                $user->setPassword($password);
            }


            $user->setCreatedAt(new \DateTime('now'));

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/new.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }



    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager, FormFactoryInterface $formFactory,UserPasswordHasherInterface $hasher ): Response
    {
        $form = $formFactory->create(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            if($form->get('password')->getData() != null && $form->get('password')->getData() != ""){
                $password = $hasher->hashPassword($user, $form->get('password')->getData());
                $user->setPassword($password);
            }
            $entityManager->flush();

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }


    #[Route('/{id}/results', name: 'app_user_results', methods: ['GET','POST'])]
    public function resutls( User $user):Response{
        $answers = $user->getUserAnswers();

        $user_report = [
            'TRAVELLING' => 0,
            'EQUIPMENT_AND_GEARS' => 0,
            'DIVING_OPERATIONS' => 0,
            'WASTE_MANAGEMENT' => 0,
            'WATER_AND_ENERGY_CONSUMPTION' => 0,
        ];

        $total = 0;
        foreach ($answers as $answer) {
            $question = $answer->getQuestion();
            $category_code = $question->getCategory()->getCode();
            if($category_code != 'GREEN_PRACTICES'){
                $answer_data = $answer->getAnswer();
                $user_report[$category_code] += $answer_data['total'];
                $total += $answer_data['total'];
            }


        }

        $user_report['total'] = $total;

        return $this->render('user_report/index.html.twig',[
            'user_report'=>$user_report,
            'user'=>$user,
        ]);
    }


    /**
     */
    #[Route('/{id}/results/travelling', name: 'travelling_admin')]
    public function travelling(Security $security,User $user , CityRepository $cityRepository     ,CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'TRAVELLING']);
        $questions = $questionRepository->findBy(['category' => $category]);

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
            'user' => $user,


        ]);
    }


    /**
     */
    #[Route('/{id}/results/equipment-and-gears', name: 'equipment_and_gears_admin')]
    public function equipment_and_gears(Security $security,User $user   , CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'EQUIPMENT_AND_GEARS']);
        $questions = $questionRepository->findBy(['category' => $category]);


        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }


        return $this->render('equipment_gears/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'answers' => $answers,
            'user' => $user,


        ]);
    }

    /**
     */
    #[Route('/{id}/results/diving-operations', name: 'diving_operations_admin')]
    public function diving_operations(Security $security,User $user   , CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'DIVING_OPERATIONS']);
        $questions = $questionRepository->findBy(['category' => $category]);


        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }


        return $this->render('diving_operation/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'answers' => $answers,
            'user' => $user,


        ]);
    }


    /**
     *
     */
    #[Route('/{id}/results/waste_management', name: 'waste_management_admin')]
    public function waste_management(Security $security ,User $user  , CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'WASTE_MANAGEMENT']);
        $questions = $questionRepository->findBy(['category' => $category]);


        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }


        return $this->render('waste_management/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'answers' => $answers,
            'user' => $user,


        ]);
    }

    #[Route('/{id}/results/water-energy-consumption', name: 'water_energy_consumption_admin')]
    public function water_energy_consumption(Security $security, User $user   , CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'WATER_AND_ENERGY_CONSUMPTION']);
        $questions = $questionRepository->findBy(['category' => $category]);




        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }

        return $this->render('water_energy_consumption/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'answers' => $answers,
            'user' => $user,


        ]);
    }


    #[Route('/{id}/results/green-practices', name: 'green_practices_admin')]
    public function green_practices(Security $security, User $user   , CategoryRepository $categoryRepository , QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository): Response
    {
        $category = $categoryRepository->findOneBy(['code' => 'GREEN_PRACTICES']);
        $questions = $questionRepository->findBy(['category' => $category]);

        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->getId()] = $userAnswersRepository->findOneBy(['user'=>$user,'question' => $question]);
        }


        return $this->render('green_practices/index.html.twig',[
            'questions' => $questions,
            'questions_map' => [],
            'category' => $category,
            'answers' => $answers,
            'user' => $user,


        ]);
    }

    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {

            $user_answers = $user->getUserAnswers();
            foreach ($user_answers as $user_answer) {
                $entityManager->remove($user_answer);
            }


            $entityManager->remove($user);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }


}
