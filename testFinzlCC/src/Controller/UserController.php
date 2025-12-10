<?php

namespace App\Controller;

use App\Exception\UserException;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/users', name: 'api_users_')]
class UserController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function listUsers(): JsonResponse
    {
        $users = $this->userService->getAllUsers();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($user) => [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'borrowedBooksCount' => $user->getBorrowedBooksCount(),
            ], $users),
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function createUser(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['name']) || !isset($data['email'])) {
            return $this->json([
                'success' => false,
                'error' => 'Missing required fields: name and email are required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $user = $this->userService->createUser($data['name'], $data['email']);

            return $this->json([
                'success' => true,
                'message' => 'User created successfully.',
                'data' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                ],
            ], Response::HTTP_CREATED);
        } catch (UserException $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function getUserDetails(int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'User not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'data' => [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'borrowedBooksCount' => $user->getBorrowedBooksCount(),
                'canBorrowMoreBooks' => $user->canBorrowMoreBooks(),
                'hasOverdueBooks' => $user->hasOverdueBooks(),
            ],
        ]);
    }
}

