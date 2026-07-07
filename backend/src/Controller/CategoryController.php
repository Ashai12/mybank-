<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CategoryController extends AbstractController
{
    #[Route('/api/categories', name: 'app_category_create', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function createCategory(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): JsonResponse {
        $data = $request->toArray();
        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            // The category title is missing.
            return $this->json(['error' => 'Title is required.'], 400);
        }

        $category = new Category();
        $category->setTitle($title);

        $errors = $validator->validate($category);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }

            // The category data does not satisfy the validation rules.
            return $this->json(['errors' => $messages], 422);
        }

        $entityManager->persist($category);
        $entityManager->flush();

        // The category was created successfully.
        return $this->json([
            'message' => 'Category created successfully.',
            'category' => [
                'id' => $category->getId(),
                'title' => $category->getTitle(),
            ],
        ], 201);
    }

    #[Route('/api/categories/{id}', name: 'app_category_update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function updateCategory(
        int $id,
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): JsonResponse {
        $category = $categoryRepository->find($id);
        if (!$category instanceof Category) {
            return $this->json(['error' => 'Category not found.'], 404);
        }

        $data = $request->toArray();
        if (array_key_exists('title', $data)) {
            $category->setTitle(trim((string) $data['title']));
        }

        $errors = $validator->validate($category);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }

            // The updated category does not satisfy the validation rules.
            return $this->json(['errors' => $messages], 422);
        }

        $entityManager->flush();

        return $this->json([
            'message' => 'Category updated successfully.',
            'category' => [
                'id' => $category->getId(),
                'title' => $category->getTitle(),
            ],
        ]);
    }

    #[Route('/api/categories/{id}', name: 'app_category_delete', methods: ['DELETE'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function deleteCategory(
        int $id,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $category = $categoryRepository->find($id);
        if (!$category instanceof Category) {
            // The requested category does not exist.
            return $this->json(['error' => 'Category not found.'], 404);
        }

        $entityManager->remove($category);
        $entityManager->flush();

        // The category was deleted successfully.
        return new JsonResponse(null, 204);
    }
}
