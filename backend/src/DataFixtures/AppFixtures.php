<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $usersData = [
            ['email' => 'alice@example.com', 'plainPassword' => 'Alice123!'],
            ['email' => 'bob@example.com', 'plainPassword' => 'Bob123!'],
            ['email' => 'carol@example.com', 'plainPassword' => 'Carol123!'],
        ];

        foreach ($usersData as $userData) {
            $user = new User();
            $user->setEmail($userData['email']);
            $user->setPlainPassword($userData['plainPassword']);
            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $userData['plainPassword'])
            );

            $manager->persist($user);
        }

        $manager->flush();
    }
}
