<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Outside /{_locale}/admin, which access_control used to cover alone: admins only, even if those rules change.
#[Route('/admin/report')]
#[IsGranted('ROLE_ADMIN')]
class ReportController extends AbstractController
{


    #[Route('/', name: 'app_report_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {

        $users = $userRepository->getUsers('ROLE_USER',false);

        $all_reports = [];
        foreach ($users as $user) {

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



            foreach ($user_report as $key => $value) {
                if($value > 0){
                    $user_report[$key.'%'] = ($value * 100) / $total;
                }else{
                    $user_report[$key.'%'] = 0;
                }
            }
            $user_report['total'] = $total;


            $all_reports[] = [
                'user' => $user,
                'user_report' => $user_report,
            ];
        }


        return $this->render('report/index.html.twig',[
            'all_reports' => $all_reports,
        ]);
    }
}
