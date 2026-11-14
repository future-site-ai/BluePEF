<?php

namespace App\Controller;


use App\Entity\UserAnswers;
use App\Repository\CityRepository;
use App\Repository\CountryRepository;
use App\Repository\QuestionRepository;
use App\Repository\UserAnswersRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/ajax')]
class AjaxController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/get/city', name: 'app_get_cities', methods: ['GET','POST'])]
    public function get_models(Request $request,CountryRepository $countryRepository, CityRepository $cityRepository):Response
    {
        if ($request->isXmlHttpRequest()) {
            $country_id = $request->query->get('country');
            $cities = [];
            if ($country_id) {
                $country = $countryRepository->findOneBy(['id' => $country_id]);
                if($country){
                    $cities = $cityRepository->findBy(['country_iso2' => $country->getCountryIso2()]);
                }
            }



            return $this->render('/company/_city_list.html.twig', [

                'cities' => $cities
            ]);
        }

        return $this->render('/company/_city_list.html.twig', [

            'cities'=>[]
        ]);

    }


    #[Route('/get/distance', name: 'app_get_distance', methods: ['GET','POST'])]
    public function get_distance(Request $request):JsonResponse
    {
        $allowedFilters = ['obj'];
        $filter_data = array_filter(
            $request->request->all(),
            fn($key) => in_array($key, $allowedFilters),
            ARRAY_FILTER_USE_KEY
        );

        $distance = [];
        $status = false;
        if(isset($filter_data['obj'])){
            $data = json_decode($filter_data['obj'], true);

            $center = $data['center'];
            foreach ($data as $key => $value){
                if($key != 'center'){
                    if (
                        !empty($center['latitude']) &&
                        !empty($center['longitude']) &&
                        !empty($value['latitude']) &&
                        !empty($value['longitude'])
                    ) {
                        // All not zero and not empty

                        $distance[$key."_distance"] = $this->haversineDistance($center['latitude'],$center['longitude'],$value['latitude'],$value['longitude']);
                        $status = true;
                    }

                }
            }
        }

        return new JsonResponse([
            'response' => [
                'data' => $distance
            ],
            'status' => $status,

        ]);
    }


    #[Route('/submit/answer', name: 'app_submit_answer', methods: ['GET','POST'])]
    public function submit_answer(Security $security,Request $request, QuestionRepository $questionRepository, UserAnswersRepository $userAnswersRepository, EntityManagerInterface $entityManager):JsonResponse
    {
        $user = $security->getUser();
        $status = false;
        $response = [];



        if($user){
            $allowedFilters = ['obj'];

            $filter_data = array_filter(
                $request->request->all(),
                fn($key) => in_array($key, $allowedFilters),
                ARRAY_FILTER_USE_KEY
            );
            $response['message'] = 'Answer was not submitted successfully';
            if(isset($filter_data['obj'])){
                $data = json_decode($filter_data['obj'], true);
                if(isset($data['question_id']) && isset($data['answer'])){
                    $question_id = $data['question_id'];
                    $answer = $data['answer'];
                    $question = $questionRepository->findOneBy(['id' => $question_id]);

                    $userQuestionAnswer = $userAnswersRepository->findOneBy(['user' => $user, 'question' => $question]);
                    $this->userAnswerSaveAndUpdate($user, $question,$userQuestionAnswer,$answer);

                    $response['message'] = 'Answer submitted successfully';

                    $status = true;
                }
            }
        }




        return new JsonResponse([
            'response' => [
                'data' => $response
            ],
            'status' => $status,

        ]);
    }


    private function haversineDistance($lat1, $lon1, $lat2, $lon2): float|int
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);

        $a = sin($dLat / 2)**2 + cos($lat1) * cos($lat2) * sin($dLon / 2)**2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c,2);
    }

    private function userAnswerSaveAndUpdate($user, $question, $user_answer, $answer):void
    {

        if(!$user_answer){
            $user_answer = new UserAnswers();
            $user_answer->setCreatedAt(new \DateTime('now'));
            $user_answer->setUser($user);
            $user_answer->setQuestion($question);
        }
        $user_answer->setAnswer($answer);
        $user_answer->setModifiedAt(new \DateTime('now'));

        $this->entityManager->persist($user_answer);
        $this->entityManager->flush();

    }

}