<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Operation;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class OperationController extends AbstractController
{
    #[Route('/api/operation/{id}/category', name: 'app_operation_assign_category', methods: ['POST', 'PATCH'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function assignCategory(
        int $id,
        Request $request,
        OperationRepository $operationRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $operation = $operationRepository->find($id);
        if (!$operation instanceof Operation) {
            // The requested operation does not exist.
            return $this->json(['error' => 'Operation not found.'], 404);
        }

        $data = $request->toArray();
        $categoryId = $data['categoryId'] ?? null;

        if ($categoryId === null) {
            // The category identifier is missing from the request.
            return $this->json(['error' => 'categoryId is required.'], 400);
        }

        $category = $entityManager->getRepository(Category::class)->find((int) $categoryId);
        if (!$category instanceof Category) {
            // The referenced category does not exist.
            return $this->json(['error' => 'Category not found.'], 404);
        }

        $operation->setCategory($category);
        $entityManager->flush();

        // The operation was classified successfully.
        return $this->json([
            'message' => 'Operation classified successfully.',
            'operation' => [
                'id' => $operation->getId(),
                'label' => $operation->getLabel(),
                'category' => $category->getTitle(),
            ],
        ]);
    }
}
