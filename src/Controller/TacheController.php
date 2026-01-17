<?php

namespace App\Controller;

use App\Entity\Tache;
use App\Form\TacheType;
use App\Repository\TacheRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class TacheController extends AbstractController
{
    #[Route('/taches/new', name: 'taches_new')]
    #[IsGranted('ROLE_USER')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        TacheRepository $repo
    ): Response {
        $created = false;

        $tache = new Tache();
        $form = $this->createForm(TacheType::class, $tache);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($tache);
            $em->flush();

            // reset formulaire
            $tache = new Tache();
            $form = $this->createForm(TacheType::class, $tache);

            $created = true;
        }

        // récupérer les tâches existantes
        $taches = $repo->findBy([], ['id' => 'DESC']);

        return $this->render('tache/index.html.twig', [
            'form' => $form->createView(),
            'created' => $created,
            'taches' => $taches,
        ]);
    }
    #[Route('/taches/{id}/delete', name: 'taches_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        Tache $tache,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $token = $request->request->get('_token');

        if (!$this->isCsrfTokenValid('delete_tache_' . $tache->getId(), $token)) {
            return $this->redirectToRoute('taches_new');
        }

        $em->remove($tache);
        $em->flush();

        return $this->redirectToRoute('taches_new');
    }
}
