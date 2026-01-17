<?php

namespace App\Tests;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TacheTest extends WebTestCase
{
    private function createUser(EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Utilisateur
    {
        $user = new Utilisateur();
        $user->setEmail('test'.uniqid().'@example.com');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($hasher->hashPassword($user, 'password'));

        $em->persist($user);
        $em->flush();

        return $user;
    }

    public function testAnonymousIsRedirectedFromNewTache(): void
    {
        $client = static::createClient();
        $client->request('GET', '/taches/new');

        $this->assertResponseRedirects('/login');
    }

    public function testLoggedUserCanCreateTache(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $em = $container->get(EntityManagerInterface::class);
        $hasher = $container->get(UserPasswordHasherInterface::class);

        $user = $this->createUser($em, $hasher);
        $client->loginUser($user);

        $crawler = $client->request('GET', '/taches/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Créer')->form([
            'tache[titre]' => 'Ma tâche test',
            'tache[description]' => 'Description test',
        ]);

        $client->submit($form);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Ma tâche test');
    }
}
