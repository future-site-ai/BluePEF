<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Country;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessControlTest extends WebTestCase
{
    use DatabaseTrait;

    public static function setUpBeforeClass(): void
    {
        self::buildDatabase(self::bootKernel(), demo: true);
        self::ensureKernelShutdown();
    }

    public function testPublicPagesLoad(): void
    {
        $client = self::createClient();
        foreach (['/', '/en/login', '/en/register', '/en/privacy-policy'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testAnonymousIsSentToLoginForAdminAndProfilePages(): void
    {
        $client = self::createClient();
        foreach (['/en/admin/', '/en/admin/user/', '/admin/report/', '/en/profile/', '/en/profile/travelling/'] as $url) {
            $client->request('GET', $url);
            self::assertResponseRedirects('/en/login', null, $url);
        }
    }

    /** Any other locale prefix must not reach the controllers (it used to bypass access_control). */
    public function testUnknownLocalePrefixIsNotFound(): void
    {
        $client = self::createClient();
        foreach (['/nl/admin/user/', '/xx/profile/', '/fr/admin/'] as $url) {
            $client->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }
    }

    public function testUserCannotOpenAdminPages(): void
    {
        $client = self::createClient();
        $client->loginUser(self::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'user@example.org']));
        foreach (['/en/profile/', '/en/profile/travelling/', '/en/profile/water-energy-consumption/'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
        $client->request('GET', '/en/admin/user/');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAnonymousRegistrationCreatesAStrongPasswordAndNoEmail(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/en/register');
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $greece = $em->getRepository(Country::class)->findOneBy(['country_iso2' => 'GR']);
        $city = $em->getRepository(\App\Entity\City::class)->findOneBy(['country_iso2' => 'GR']);

        $form = $crawler->filter('form')->form();
        $values = $form->getPhpValues();
        $values['register_company_user']['country'] = (string) $greece->getId();
        $values['city'] = (string) $city->getId();
        $crawler = $client->request('POST', '/en/register', $values);
        self::assertResponseIsSuccessful();

        $login = $crawler->filter('code')->eq(0)->text();
        $password = $crawler->filter('code')->eq(1)->text();
        self::assertMatchesRegularExpression('/^diver-[0-9a-f]{10}@bluepef\.local$/', $login);
        self::assertGreaterThanOrEqual(16, \strlen($password));
    }
}
