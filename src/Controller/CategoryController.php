<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/category')]
final class CategoryController extends AbstractController
{
    #[Route('/',name: 'app_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('category/index.html.twig', [
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->add('name_en', TextType::class, array("mapped" => false, "required" => true))
            ->add('description_en', TextareaType::class, array("mapped" => false, "required" => false));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category->translate('en')->setTranslatedName($form->get('name_en')->getData());
            $category->translate('en')->setTranslatedDescription($form->get('description_en')->getData());
            $category->mergeNewTranslations();
            $entityManager->persist($category);
            $entityManager->flush();

            return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('category/new.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }



    #[Route('/{id}/edit', name: 'app_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $code = $category->getCode();
        $form = $this->createForm(CategoryType::class, $category);
        $form->add('name_en', TextType::class, array("data" => $category->translate('en', false)->getTranslatedName(),"mapped" => false, "required" => true))
            ->add('description_en', TextareaType::class, array("data" => $category->translate('en', false)->getTranslatedDescription(),"mapped" => false, "required" => false));
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $category->setCode($code);
            $category->translate('en')->setTranslatedName($form->get('name_en')->getData());
            $category->translate('en')->setTranslatedDescription($form->get('description_en')->getData());
            $category->mergeNewTranslations();

            $entityManager->flush();

            return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_category_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
    }
}
