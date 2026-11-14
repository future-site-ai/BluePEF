<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Category;
use App\Entity\City;
use App\Entity\Company;
use App\Entity\Country;
use App\Entity\Question;
use App\Entity\User;
use App\Entity\UserAnswers;
use App\Services\EmissionFactorTable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Creates the questionnaire (categories and questions) and, with --demo, fictional dive centres with answers.
 * Every name and number is invented; totals use the same formulas as the forms and the open emission factors.
 */
#[AsCommand(name: 'app:seed', description: 'Create the questionnaire and (with --demo) fictional demo data')]
final class SeedCommand extends Command
{
    public const DEMO_PASSWORD = 'demo-password';

    private const CATEGORIES = [
        'TRAVELLING' => ['Travelling', 'How divers travel from home to the diving centre and back.'],
        'EQUIPMENT_AND_GEARS' => ['Equipment & gear', 'Diving equipment provided to customers, by material, and tank filling.'],
        'DIVING_OPERATIONS' => ['Diving operations', 'Fuel used by the boats to reach the dive sites.'],
        'WASTE_MANAGEMENT' => ['Waste management', 'Waste from diving and office activities, its transport, and wastewater.'],
        'WATER_AND_ENERGY_CONSUMPTION' => ['Water & energy', 'Electricity and water used by the centre.'],
        'GREEN_PRACTICES' => ['Green practices', 'Good practices already in place. Answers are text and are not counted in the total.'],
    ];

    private const QUESTIONS = [
        'Q1_TRAVELLING' => ['TRAVELLING', 'Divers from your own country per year, and how they travelled'],
        'Q2_TRAVELLING' => ['TRAVELLING', 'Divers from other countries per year, and how they travelled'],
        'Q1_EQUIPMENT_AND_GEARS' => ['EQUIPMENT_AND_GEARS', 'Diving equipment and gear used per year, by material'],
        'Q2_EQUIPMENT_AND_GEARS' => ['EQUIPMENT_AND_GEARS', 'Tank filling system and number of fills per year'],
        'Q1_DIVING_OPERATIONS' => ['DIVING_OPERATIONS', 'Boat fuel used to reach the dive sites per year'],
        'Q1_WASTE_MANAGEMENT' => ['WASTE_MANAGEMENT', 'Waste from diving operations per year'],
        'Q2_WASTE_MANAGEMENT' => ['WASTE_MANAGEMENT', 'Office and service waste per year'],
        'Q3_WASTE_MANAGEMENT' => ['WASTE_MANAGEMENT', 'Waste transport per year'],
        'Q4_WASTE_MANAGEMENT' => ['WASTE_MANAGEMENT', 'Wastewater per year and how it is treated'],
        'Q1_WATER_AND_ENERGY_CONSUMPTION' => ['WATER_AND_ENERGY_CONSUMPTION', 'Electricity used per year'],
        'Q2_WATER_AND_ENERGY_CONSUMPTION' => ['WATER_AND_ENERGY_CONSUMPTION', 'Water used per year'],
        'Q1_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'Do you tell divers about nearby protected areas or local heritage before each dive?'],
        'Q2_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'Do you brief divers on how to protect the environment during the dive? How?'],
        'Q3_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'What is your policy on single-use plastics?'],
        'Q4_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'Do you use strategies to save fuel or reduce other impacts? Which ones?'],
        'Q5_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'Do you take part in marine habitat restoration or conservation projects?'],
        'Q6_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'Do you offer divers a way to compensate the emissions they cannot avoid?'],
        'Q7_GREEN_PRACTICES' => ['GREEN_PRACTICES', 'Do you inform divers about eco-responsible practices at your centre? How?'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EmissionFactorTable $factors,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('demo', null, InputOption::VALUE_NONE, 'Also create fictional dive centres, users and answers')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Allow --demo in the prod environment');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->seedQuestionnaire();
        $this->em->flush();
        $this->em->clear();
        $io->writeln('Questionnaire ready (6 categories, 18 questions).');

        if (!$input->getOption('demo')) {
            return Command::SUCCESS;
        }
        if ($this->environment === 'prod' && !$input->getOption('force')) {
            $io->error('Refusing to create demo users in prod. Add --force if this is a demo instance.');

            return Command::FAILURE;
        }
        if ($this->em->getRepository(User::class)->findOneBy(['email' => 'admin@example.org']) !== null) {
            $io->writeln('Demo data already present, skipped.');

            return Command::SUCCESS;
        }

        mt_srand(20252);
        $count = $this->seedDemo();
        $io->success(sprintf('Demo data created (%d dive centres). Log in as admin@example.org or user@example.org, password "%s".', $count, self::DEMO_PASSWORD));

        return Command::SUCCESS;
    }

    private function seedQuestionnaire(): void
    {
        $categories = [];
        foreach (self::CATEGORIES as $code => [$name, $description]) {
            $c = $this->em->getRepository(Category::class)->findOneBy(['code' => $code]) ?? (new Category())->setCode($code);
            $c->translate('en')->setTranslatedName($name);
            $c->translate('en')->setTranslatedDescription('<p>' . $description . '</p>');
            $c->mergeNewTranslations();
            $this->em->persist($c);
            $categories[$code] = $c;
        }
        foreach (self::QUESTIONS as $code => [$categoryCode, $text]) {
            $q = $this->em->getRepository(Question::class)->findOneBy(['code' => $code]) ?? (new Question())->setCode($code);
            $q->setCategory($categories[$categoryCode]);
            $q->translate('en')->setTranslatedName($text);
            $q->mergeNewTranslations();
            $this->em->persist($q);
        }
    }

    private function seedDemo(): int
    {
        $now = new \DateTime();
        $admin = (new User())->setEmail('admin@example.org')->setFirstName('Ada')->setLastName('Admin')
            ->setRoles(['ROLE_ADMIN'])->setCreatedAt($now);
        $admin->setPassword($this->hasher->hashPassword($admin, self::DEMO_PASSWORD));
        $this->em->persist($admin);

        $centres = [
            ['user@example.org', 'Coral Lantern Divers (demo)', 'GR'],
            ['user2@example.org', 'Blue Hollow Dive Club (demo)', 'HR'],
            ['user3@example.org', 'Kelp Garden Diving (demo)', 'PT'],
            ['user4@example.org', 'Seastar Bay Divers (demo)', 'MT'],
        ];
        foreach ($centres as [$email, $name, $iso]) {
            $country = $this->em->getRepository(Country::class)->findOneBy(['country_iso2' => $iso])
                ?? throw new \RuntimeException('Import reference data first: php bin/console app:reference:import');
            $city = $this->em->getRepository(City::class)->findOneBy(['country_iso2' => $iso], ['id' => 'ASC']);
            $company = (new Company())->setCompanyName($name)->setCountry($country)->setCity($city)
                ->setAddress('Example harbour')->setCreatedAt($now);
            $user = (new User())->setEmail($email)->setFirstName('Demo')->setLastName('Diver')
                ->setRoles(['ROLE_USER'])->setCompany($company)->setCreatedAt($now);
            $user->setPassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));
            $this->em->persist($company);
            $this->em->persist($user);
            foreach ($this->demoAnswers($iso) as $code => $answer) {
                $this->em->persist((new UserAnswers())
                    ->setUser($user)
                    ->setQuestion($this->em->getRepository(Question::class)->findOneBy(['code' => $code]))
                    ->setAnswer($answer)
                    ->setCreatedAt($now));
            }
        }
        $this->em->flush();

        return \count($centres);
    }

    /**
     * Same formulas as the forms (templates/*), with the open factors.
     *
     * @return array<string, array<string, mixed>>
     */
    private function demoAnswers(string $iso): array
    {
        $f = fn (string $code) => $this->factors->get($code, $iso);
        $r2 = static fn (float $v) => round($v, 2);
        $travel = function (bool $international) use ($f, $r2): array {
            $modes = ['car' => 'TRAVEL_CAR', 'bus' => 'TRAVEL_BUS', 'boat' => 'TRAVEL_BOAT',
                'flight' => $international ? 'TRAVEL_FLIGHT_INTERNATIONAL' : 'TRAVEL_FLIGHT_NATIONAL'];
            $out = ['total' => 0.0];
            foreach ($modes as $mode => $code) {
                $clients = mt_rand(20, 600);
                $distance = (float) ($international ? mt_rand(400, 3000) : mt_rand(30, 500));
                $impact = $r2($clients * $distance * $f($code));
                $out[$mode] = ['clients' => $clients, 'distance' => $distance, 'factor' => $f($code), 'impact' => $impact];
                $out['total'] += $impact;
            }
            $out['total'] = $r2($out['total']);

            return $out;
        };

        $days = mt_rand(90, 220);
        $fuel = ['diesel' => [mt_rand(20, 90), mt_rand(1, 3), 'FUEL_DIESEL'], 'gasoline' => [mt_rand(0, 20), mt_rand(0, 2), 'FUEL_GASOLINE'],
            'biodiesel' => [0, 0, 'FUEL_BIODIESEL'], 'lpg' => [0, 0, 'FUEL_LPG']];
        $entered = ['days' => (string) $days];
        $values = ['total' => 0.0];
        foreach ($fuel as $k => [$qty, $trips, $code]) {
            $entered[$k . '_qty'] = (string) $qty;
            $entered[$k . '_trips'] = (string) $trips;
            $values[$k . '_results'] = number_format($days * $qty * $trips * $f($code), 2, '.', '');
            $values['total'] += $days * $qty * $trips * $f($code);
        }
        $values['total'] = number_format($values['total'], 2, '.', '');

        $kwh = mt_rand(8000, 60000);
        $m3 = mt_rand(200, 3000);
        $wasteEntered = [];
        $wasteTotal = 0.0;
        foreach (['plastic' => 'PLASTIC', 'metal' => 'METAL', 'paper' => 'PAPER', 'glass' => 'GLASS', 'organic' => 'ORGANIC',
            'dangerous-products' => 'DANGEROUS', 'electronic-devices' => 'ELECTRONIC'] as $k => $code) {
            $landfill = mt_rand(10, 400);
            $recycled = mt_rand(10, 400);
            $wasteEntered['waste_' . $k . '_amount'] = (string) $landfill;
            $wasteEntered['recycling_' . $k . '_amount'] = (string) $recycled;
            $wasteTotal += $landfill * $f('WASTE_OFFICE_' . $code . '_LANDFILL') + $recycled * $f('WASTE_OFFICE_' . $code . '_RECYCLING');
        }
        $wastewater = mt_rand(100, 2000);

        $texts = [
            'Q1_GREEN_PRACTICES' => 'Yes, a five-minute briefing on the local marine park rules (demo answer).',
            'Q2_GREEN_PRACTICES' => 'Yes: buoyancy control, no touching, no feeding (demo answer).',
            'Q3_GREEN_PRACTICES' => 'Refillable bottles only; no plastic straws or bags (demo answer).',
            'Q4_GREEN_PRACTICES' => 'Boats run at economy speed and trips are grouped (demo answer).',
            'Q5_GREEN_PRACTICES' => 'Yearly beach and seabed clean-up (demo answer).',
            'Q6_GREEN_PRACTICES' => 'No (demo answer).',
            'Q7_GREEN_PRACTICES' => 'Posters and a short talk on the first day (demo answer).',
        ];

        return [
            'Q1_TRAVELLING' => $travel(false),
            'Q2_TRAVELLING' => $travel(true),
            'Q1_DIVING_OPERATIONS' => ['total' => $values['total'], 'entered_answers' => $entered, 'values' => $values],
            'Q2_WASTE_MANAGEMENT' => ['total' => number_format($wasteTotal, 2, '.', ''), 'entered_answers' => $wasteEntered, 'values' => ['total' => number_format($wasteTotal, 2, '.', '')]],
            'Q4_WASTE_MANAGEMENT' => ['total' => number_format($wastewater * $f('WASTEWATER_COLLECTED_SEWER'), 3, '.', ''),
                'entered_answers' => ['way_value' => (string) $f('WASTEWATER_COLLECTED_SEWER'), 'amount_value' => (string) $wastewater],
                'values' => ['total' => number_format($wastewater * $f('WASTEWATER_COLLECTED_SEWER'), 3, '.', '')]],
            'Q1_WATER_AND_ENERGY_CONSUMPTION' => ['total' => number_format($kwh * $f('ENERGY_GRID'), 2, '.', ''),
                'entered_answers' => ['energy_type' => (string) $f('ENERGY_GRID'), 'energy_amount' => (string) $kwh],
                'values' => ['total' => number_format($kwh * $f('ENERGY_GRID'), 2, '.', '')]],
            'Q2_WATER_AND_ENERGY_CONSUMPTION' => ['total' => number_format($m3 * $f('WATER_MUNICIPAL'), 2, '.', ''),
                'entered_answers' => ['water_type' => (string) $f('WATER_MUNICIPAL'), 'water_amount' => (string) $m3, 'distance' => '0'],
                'values' => ['total' => number_format($m3 * $f('WATER_MUNICIPAL'), 2, '.', '')]],
        ] + array_map(static fn (string $t) => ['text' => $t], $texts);
    }
}
