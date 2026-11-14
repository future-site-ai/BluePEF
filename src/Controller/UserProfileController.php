<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/profile')]
class UserProfileController extends AbstractController
{

    #[Route('/', name: 'user_profile')]
    public function index(): Response
    {
        $user = $this->getUser();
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

        return $this->render('user_profile/index.html.twig',[
            'user_report'=>$user_report,
        ]);
    }
}
