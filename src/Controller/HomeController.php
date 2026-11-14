<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\Country;
use App\Entity\User;
use App\Repository\CityRepository;
use App\Repository\CountryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Random\RandomException;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class HomeController extends AbstractController
{
    private  LocaleSwitcher $localeSwitcher;
    public function __construct(LocaleSwitcher $localeSwitcher)
    {
        $this->localeSwitcher = $localeSwitcher;
    }

    #[Route('/', name: 'home_page', methods: ['GET','POST'])]
    public function index(Request $request ): Response
    {
        $user = $this->getUser();
        if($user){
            return $this->redirectToRoute('home');
        }
        return $this->render('home/index.html.twig', [

        ]);

    }



    #[Route('/{_locale}', name: 'home')]
    public function index_home(Request $request, string $_locale): Response
    {
        $request->setLocale($_locale);
        $request->getSession()->set('_locale', $_locale);

        if($this->getUser() != null) {
            if (in_array('ROLE_ADMIN', $this->getUser()->getRoles(), true)) {
                return $this->redirectToRoute("admin_dashboard",['_locale'=>$_locale]);
            }
            if (in_array('ROLE_USER', $this->getUser()->getRoles(), true)) {
                return $this->redirectToRoute("user_profile",['_locale'=>$_locale]);
            }
        }
        return $this->redirectToRoute('home_page',[]);
    }


    /**
     * @throws RandomException
     */
    #[Route('/{_locale}/register', name: 'register')]
    public function register(Request $request,UserPasswordHasherInterface $hasher, string $_locale,FormFactoryInterface $formFactory, EntityManagerInterface $entityManager, CityRepository $cityRepository, #[Autowire('%env(bool:REGISTRATION_ENABLED)%')] bool $registrationEnabled): Response
    {
        if (!$registrationEnabled) {
            throw $this->createNotFoundException('Registration is disabled on this instance.');
        }
        $email = null;
        $password = null;
        $form = $formFactory->createNamedBuilder('register_company_user')->getForm()
        ->add('country', EntityType::class, [
            'class' => Country::class,
            'mapped' => true,
            'required'=> true,
            'placeholder' => 'Select one',
            'choice_label' => 'name',
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()){

            if ((int) $request->request->get('city') > 0) {
                $country = $form->get('country')->getData();
                $city = $cityRepository->find((int) $request->request->get('city'));

                // Anonymous account: random login and a strong random password (shown once)
                $email = 'diver-' . bin2hex(random_bytes(5)) . '@bluepef.local';
                $password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Kx'), '=');


                if (!$city) {
                    $this->addFlash('error','Invalid City');
                    return $this->redirectToRoute('register', ['_locale' => $_locale]);
                }

                $company = new Company();
                $company->setCreatedAt(new \DateTime('now'));
                $company->setCompanyName($email);
                $company->setCountry($country);
                $company->setCity($city);
                $company->setCreatedAt(new \DateTime());
                $company->setAddress($city->getCity());



                $new_user = new User();
                $new_user->setEmail($email);
                $new_user->setPassword($hasher->hashPassword($new_user, $password));
                $new_user->setCreatedAt(new \DateTime('now'));
                $new_user->setRoles(['ROLE_USER']);
                $new_user->setCompany($company);
                $new_user->setFirstName(" ");
                $new_user->setLastName(" ");


                $entityManager->persist($new_user);
                $entityManager->persist($company);
                $entityManager->flush();
            }else{
                $this->addFlash('error','Please Select City');
            }


        }

        return $this->render('security/register.html.twig', [
            'form'=>$form,
            'email'=>$email,
            'password'=>$password,
        ]);
    }

    #[Route('/change/{_locale}', name: 'app_change_language', methods: ['GET', 'POST'])]
    public function changeLanguage(Request $request,string $_locale, RouterInterface $router): RedirectResponse
    {



        // Optionally validate the locale
        if (!in_array($_locale, ['en'], true)) {
            $_locale = 'en';
        }

        $this->localeSwitcher->setLocale($_locale);
        // Store the new locale in the session
        $request->getSession()->set('_locale', $_locale);

        $referrerUrl = $request->headers->get('referer');
        $referrerPath = parse_url($referrerUrl, PHP_URL_PATH);

        try {
            // Match the referrer path to get the route parameters
            $routeParams = $router->match($referrerPath);
            $routeName = $routeParams['_route'];

            // Update the _locale parameter with the new locale
            $routeParams['_locale'] = $_locale;

            // Remove keys not needed for URL generation
            unset($routeParams['_controller'], $routeParams['_route']);

            // Generate a new URL for the matched route with the updated locale
            $newUrl = $router->generate($routeName, $routeParams);
        } catch (\Exception $e) {
            // Fallback if matching fails (for example, if the URL is external)
            $newUrl = $router->generate('home', ['_locale' => $_locale]);
        }

        return $this->redirect($newUrl);
    }

    #[Route('/get/city', name: 'app_get_cities_public', methods: ['GET','POST'])]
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

}
