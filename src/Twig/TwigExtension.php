<?php

namespace App\Twig;

use App\Repository\CategoryRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\Extension\GlobalsInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Services\EmissionFactorTable;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\TwigFunction;

class TwigExtension extends AbstractExtension implements GlobalsInterface
{
    private EntityManagerInterface $entityManager;
    private RequestStack $requestStack;
    private CategoryRepository $categoryRepository;
    public function __construct(
        EntityManagerInterface $entityManager,
        RequestStack $requestStack,
        CategoryRepository $categoryRepository,
        private readonly EmissionFactorTable $factors,
        private readonly Security $security,
        #[Autowire('%env(APP_NAME)%')]
        private readonly string $appName,
        #[Autowire('%env(APP_URL)%')]
        private readonly string $appUrl,
        #[Autowire('%env(bool:REGISTRATION_ENABLED)%')]
        private readonly bool $registrationEnabled,
    ) {
        $this->entityManager = $entityManager;
        $this->requestStack = $requestStack;
        $this->categoryRepository = $categoryRepository;

    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('factor', [$this, 'factor']),
        ];
    }

    /**
     * Emission factor value (kg CO2 eq per unit) from data/emission-factors, e.g. {{ factor('TRAVEL_CAR') }}.
     * Without a country, the logged-in user's company country is used (e.g. its electricity grid).
     */
    public function factor(string $code, ?string $countryIso2 = null): float
    {
        if ($countryIso2 === null) {
            $user = $this->security->getUser();
            $countryIso2 = $user instanceof User ? $user->getCompany()?->getCountry()?->getCountryIso2() : null;
        }

        return $this->factors->get($code, $countryIso2);
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('humanize_date', [$this, 'humanizeDate']),
        ];
    }

    public function humanizeDate(\DateTime $dateTime): string
    {
        $now = new \DateTime();
        $interval = $dateTime->diff($now);

        $req = $this->requestStack->getCurrentRequest();
        $locale = $req?->getLocale()?: null;
        if($locale == 'en'){
            if ($interval->y > 0) {
                if ($interval->y == 1) {
                    return $interval->format('%y year ago');
                }
                return $interval->format('%y years ago');
            }
            elseif ($interval->m > 0) {
                if ($interval->m == 1) {
                    return $interval->format('%m month ago');
                }
                return $interval->format('%m months ago');
            }
            elseif ($interval->d > 0) {
                if ($interval->d == 1) {
                    return $interval->format('%d day ago');
                }
                return $interval->format('%d days ago');
            }
            elseif ($interval->h > 0) {
                if ($interval->h == 1) {
                    return $interval->format('%h hour ago');
                }
                return $interval->format('%h hours ago');
            }
            elseif ($interval->i > 0) {
                if ($interval->i == 1) {
                    return $interval->format('%i minute ago');
                }
                return $interval->format('%i minutes ago');
            }
            else {
                return 'now';
            }
        }else{
            // helper to handle singular, dual, few (3–10) and many (11+)
            $form = function(int $n, string $singular, string $dual, string $few, string $many): string {
                if ($n === 1) {
                    return "منذ {$singular}";
                }
                if ($n === 2) {
                    return "منذ {$dual}";
                }
                if ($n >= 3 && $n <= 10) {
                    return "منذ {$n} {$few}";
                }
                // 0 or >=11
                return "منذ {$n} {$many}";
            };

            if ($interval->y > 0) {
                // سنة، سنتين، 3–10 سنوات، 11+ عاماً
                return $form(
                    $interval->y,
                    'سنة واحدة',
                    'سنتين',
                    'سنوات',
                    'عاماً'
                );
            }

            if ($interval->m > 0) {
                // شهر، شهرين، 3–10 أشهر، 11+ شهراً
                return $form(
                    $interval->m,
                    'شهر واحد',
                    'شهرين',
                    'أشهر',
                    'شهراً'
                );
            }

            if ($interval->d > 0) {
                // يوم، يومين، 3–10 أيام، 11+ يوماً
                return $form(
                    $interval->d,
                    'يوم واحد',
                    'يومين',
                    'أيام',
                    'يوماً'
                );
            }

            if ($interval->h > 0) {
                // ساعة، ساعتين، 3–10 ساعات، 11+ ساعة
                return $form(
                    $interval->h,
                    'ساعة واحدة',
                    'ساعتين',
                    'ساعات',
                    'ساعة'
                );
            }

            if ($interval->i > 0) {
                // دقيقة، دقيقتين، 3–10 دقائق، 11+ دقيقة
                return $form(
                    $interval->i,
                    'دقيقة واحدة',
                    'دقيقتين',
                    'دقائق',
                    'دقيقة'
                );
            }

            // أقل من دقيقة
            return 'الآن';
        }


    }

    public function getGlobals(): array
    {
        // Fetch the value from the database here
        $categories = $this->categoryRepository->findAll();

        $categorisRoutes = [
            "WATER_AND_ENERGY_CONSUMPTION" => "water_energy_consumption",
            "TRAVELLING" => "travelling",
            "EQUIPMENT_AND_GEARS" => "equipment_and_gears",
            "DIVING_OPERATIONS" => "diving_operations",
            "WASTE_MANAGEMENT" => "waste_management",
            "GREEN_PRACTICES" => "green_practices",
        ];
        $categorisRoutesAdmin = [
            "WATER_AND_ENERGY_CONSUMPTION" => "water_energy_consumption_admin",
            "TRAVELLING" => "travelling_admin",
            "EQUIPMENT_AND_GEARS" => "equipment_and_gears_admin",
            "DIVING_OPERATIONS" => "diving_operations_admin",
            "WASTE_MANAGEMENT" => "waste_management_admin",
            "GREEN_PRACTICES" => "green_practices_admin",
        ];

        return [
            'app_name' => $this->appName,
            'app_url' => rtrim($this->appUrl, '/') . '/',
            'registration_enabled' => $this->registrationEnabled,
            'categories' => $categories,
            'categorisRoutes' => $categorisRoutes,
            'categorisRoutesAdmin' => $categorisRoutesAdmin,
        ];
    }
}