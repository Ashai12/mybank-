<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Operation;
use App\Entity\User;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UserController extends AbstractController
{
    #[Route('/api/operations', name: 'api_operations_list', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function listOperations(OperationRepository $operationRepository): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            // No authenticated user was found for this request.
            return $this->json(['error' => 'Authentication required.'], 401);
        }

        $operations = $operationRepository->findBy(['user' => $user], ['date' => 'DESC']);

        return $this->json(array_map(
            fn (Operation $operation) => $this->serializeOperation($operation),
            $operations
        ));
    }

    #[Route('/api/operations', name: 'api_operation_create', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function createOperation(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            // No authenticated user was found for this request.
            return $this->json(['error' => 'Authentication required.'], 401);
        }

        $data = $request->toArray();
        $label = trim((string) ($data['label'] ?? ''));
        $amount = (float) ($data['amount'] ?? 0);
        $dateString = $data['date'] ?? null;
        $category = $this->resolveCategory($entityManager, $data);

        if ($label === '' || !$category) {
            // The operation is missing required data.
            return $this->json(['error' => 'Label and category are required.'], 400);
        }

        try {
            $date = new \DateTimeImmutable((string) $dateString);
        } catch (\Exception) {
            // The provided date could not be parsed.
            return $this->json(['error' => 'Invalid date.'], 400);
        }

        $operation = new Operation();
        $operation->setLabel($label);
        $operation->setAmount($amount);
        $operation->setDate($date);
        $operation->setUser($user);
        $operation->setCategory($category);

        $errors = $validator->validate($operation);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }

            return $this->json(['errors' => $messages], 422);
        }

        $entityManager->persist($operation);
        $entityManager->flush();

        // The operation was created successfully.
        return $this->json($this->serializeOperation($operation), 201);
    }

    #[Route('/api/operations/{id}', name: 'api_operation_show', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function showOperation(int $id, OperationRepository $operationRepository): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Authentication required.'], 401);
        }

        $operation = $operationRepository->find($id);
        if (!$operation || $operation->getUser()?->getId() !== $user->getId()) {
            // The requested operation does not belong to the authenticated user.
            return $this->json(['error' => 'Operation not found.'], 404);
        }

        // The operation was found and returned successfully.
        return $this->json($this->serializeOperation($operation));
    }

    #[Route('/api/operations/{id}', name: 'api_operation_update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function updateOperation(
        int $id,
        Request $request,
        OperationRepository $operationRepository,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            // No authenticated user was found for this request.
            return $this->json(['error' => 'Authentication required.'], 401);
        }

        $operation = $operationRepository->find($id);
        if (!$operation || $operation->getUser()?->getId() !== $user->getId()) {
            // The requested operation does not belong to the authenticated user.
            return $this->json(['error' => 'Operation not found.'], 404);
        }

        $data = $request->toArray();
        if (array_key_exists('label', $data)) {
            $operation->setLabel(trim((string) $data['label']));
        }
        if (array_key_exists('amount', $data)) {
            $operation->setAmount((float) $data['amount']);
        }
        if (array_key_exists('date', $data)) {
            try {
                $operation->setDate(new \DateTimeImmutable((string) $data['date']));
            } catch (\Exception) {
                // The provided date could not be parsed.
                return $this->json(['error' => 'Invalid date.'], 400);
            }
        }
        if (array_key_exists('category', $data) || array_key_exists('categoryId', $data)) {
            $category = $this->resolveCategory($entityManager, $data);
            if (!$category) {
                // The category referenced in the request does not exist.
                return $this->json(['error' => 'Category not found.'], 404);
            }
            $operation->setCategory($category);
        }

        $errors = $validator->validate($operation);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }

            // The updated operation does not satisfy the validation rules.
            return $this->json(['errors' => $messages], 422);
        }

        $entityManager->flush();

        // The operation was updated successfully.
        return $this->json($this->serializeOperation($operation));
    }

    #[Route('/api/operations/{id}', name: 'api_operation_delete', methods: ['DELETE'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function deleteOperation(
        int $id,
        OperationRepository $operationRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Authentication required.'], 401);
        }

        $operation = $operationRepository->find($id);
        if (!$operation || $operation->getUser()?->getId() !== $user->getId()) {
            // The requested operation does not belong to the authenticated user.
            return $this->json(['error' => 'Operation not found.'], 404);
        }

        $entityManager->remove($operation);
        $entityManager->flush();

        // The operation was deleted successfully.
        return new JsonResponse(null, 204);
    }

    private function resolveCategory(EntityManagerInterface $entityManager, array $data): ?Category
    {
        if (!empty($data['categoryId'])) {
            return $entityManager->getRepository(Category::class)->find((int) $data['categoryId']);
        }

        if (!empty($data['category'])) {
            return $entityManager->getRepository(Category::class)->findOneBy(['title' => (string) $data['category']]);
        }

        return null;
    }

    private function serializeOperation(Operation $operation): array
    {
        return [
            'id' => $operation->getId(),
            'label' => $operation->getLabel(),
            'amount' => $operation->getAmount(),
            'date' => $operation->getDate()?->format('Y-m-d'),
            'category' => $operation->getCategory()?->getTitle(),
        ];
    }
}
