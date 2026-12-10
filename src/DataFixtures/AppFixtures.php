<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Materiel;
use App\Entity\Pret;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $users = [];
        $comptes = [
            ['admin@gestmat.fr', ['ROLE_ADMIN']],
            ['gestion@gestmat.fr', ['ROLE_GESTIONNAIRE']],
            ['eleve@gestmat.fr', []],
            ['eleve2@gestmat.fr', []],
        ];
        foreach ($comptes as [$email, $roles]) {
            $user = new User();
            $user->setEmail($email);
            $user->setRoles($roles);
            $user->setPassword($this->hasher->hashPassword($user, 'motdepasse'));
            $manager->persist($user);
            $users[$email] = $user;
        }

        $categories = [];
        foreach (['Ordinateurs', 'Vidéoprojecteurs', 'Caméras', 'Arduino'] as $nom) {
            $categorie = new Categorie();
            $categorie->setNom($nom);
            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        // [nom, catégorie, description, date d'achat]
        $donnees = [
            ['Portable Dell Latitude', 'Ordinateurs', 'Portable 15 pouces, 16 Go de RAM.', '2024-09-15'],
            ['Portable HP ProBook', 'Ordinateurs', null, '2023-03-10'],
            ['MacBook Air', 'Ordinateurs', 'Pour le montage vidéo.', null],
            ['Vidéoprojecteur Epson', 'Vidéoprojecteurs', 'Full HD, HDMI et VGA.', '2022-11-02'],
            ['Vidéoprojecteur BenQ', 'Vidéoprojecteurs', null, null],
            ['Vidéoprojecteur Optoma', 'Vidéoprojecteurs', 'Ultra courte focale.', '2025-01-20'],
            ['Caméra Canon', 'Caméras', 'Caméra 4K avec trépied.', '2024-05-06'],
            ['Caméra GoPro', 'Caméras', null, '2023-12-01'],
            ['Kit Arduino Uno', 'Arduino', 'Carte, câbles, LED et capteurs.', '2024-02-14'],
            ['Kit Arduino Mega', 'Arduino', null, null],
            ['Kit Raspberry Pi', 'Arduino', 'Pi 4 avec alimentation.', '2025-03-08'],
        ];

        $materiels = [];
        foreach ($donnees as $i => [$nom, $nomCategorie, $description, $date]) {
            $materiel = new Materiel();
            $materiel->setNom($nom);
            $materiel->setReference(sprintf('MAT-%04d', $i + 1));
            $materiel->setCategorie($categories[$nomCategorie]);
            $materiel->setDescription($description);
            $materiel->setDateAchat($date !== null ? new \DateTimeImmutable($date) : null);
            $manager->persist($materiel);
            $materiels[] = $materiel;
        }

        // Un prêt rendu
        $pret = new Pret();
        $pret->setMateriel($materiels[0]);
        $pret->setEmprunteur($users['eleve@gestmat.fr']);
        $pret->setDateDebut(new \DateTimeImmutable('-30 days'));
        $pret->setDateRetourPrevue(new \DateTimeImmutable('-23 days'));
        $pret->setDateRetour(new \DateTimeImmutable('-24 days'));
        $manager->persist($pret);

        // Un prêt en cours
        $pret = new Pret();
        $pret->setMateriel($materiels[1]);
        $pret->setEmprunteur($users['eleve2@gestmat.fr']);
        $pret->setDateDebut(new \DateTimeImmutable('-2 days'));
        $pret->setDateRetourPrevue(new \DateTimeImmutable('+5 days'));
        $manager->persist($pret);

        // Un prêt en retard (retour prévu dépassé, pas rendu)
        $pret = new Pret();
        $pret->setMateriel($materiels[3]);
        $pret->setEmprunteur($users['eleve@gestmat.fr']);
        $pret->setDateDebut(new \DateTimeImmutable('-20 days'));
        $pret->setDateRetourPrevue(new \DateTimeImmutable('-6 days'));
        $manager->persist($pret);

        $manager->flush();
    }
}