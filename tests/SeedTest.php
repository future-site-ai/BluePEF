<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use App\Entity\UserAnswers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SeedTest extends KernelTestCase
{
    use DatabaseTrait;

    public static function setUpBeforeClass(): void
    {
        self::buildDatabase(self::bootKernel(), demo: true);
        self::ensureKernelShutdown();
    }

    public function testDemoDataIsFictionalAndComplete(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $users = $em->getRepository(User::class)->findAll();
        self::assertCount(5, $users);
        foreach ($users as $u) {
            self::assertStringEndsWith('@example.org', $u->getEmail());
        }
        $answers = $em->getRepository(UserAnswers::class)->findAll();
        self::assertCount(4 * 14, $answers, '4 dive centres x 14 answered questions');
    }

    public function testTravelTotalsUseTheOpenFactors(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        foreach ($em->getRepository(UserAnswers::class)->findAll() as $a) {
            if ($a->getQuestion()->getCode() !== 'Q1_TRAVELLING') {
                continue;
            }
            $answer = $a->getAnswer();
            self::assertEqualsWithDelta(0.16725, $answer['car']['factor'], 1e-6);
            $sum = 0.0;
            foreach (['car', 'bus', 'boat', 'flight'] as $mode) {
                self::assertEqualsWithDelta($answer[$mode]['clients'] * $answer[$mode]['distance'] * $answer[$mode]['factor'], $answer[$mode]['impact'], 0.01);
                $sum += $answer[$mode]['impact'];
            }
            self::assertEqualsWithDelta($sum, $answer['total'], 0.05);
        }
    }
}
