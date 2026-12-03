<?php

namespace App\Controller;

    use App\Repository\MaterielRepository;

    #[Route('/', name: 'app_home')]
    public function index(MaterielRepository $repo): Response
    {
        return $this->render('home/index.html.twig', [
            'total' => $repo->count([]),
        ]);
    }
}
