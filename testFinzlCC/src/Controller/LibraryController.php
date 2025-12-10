<?php

namespace App\Controller;

use App\Exception\BorrowException;
use App\Service\BookService;
use App\Service\BorrowService;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/library', name: 'api_library_')]
class LibraryController extends AbstractController
{
    public function __construct(
        private readonly BookService $bookService,
        private readonly UserService $userService,
        private readonly BorrowService $borrowService
    ) {
    }

    #[Route('/books', name: 'books_list', methods: ['GET'])]
    public function listBooks(): JsonResponse
    {
        $books = $this->bookService->getAllBooks();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($book) => [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'category' => $book->getCategory(),
                'isBorrowed' => $book->isBorrowed(),
                'borrowedAt' => $book->getBorrowedAt()?->format('Y-m-d H:i:s'),
            ], $books),
        ]);
    }

    #[Route('/books/available', name: 'books_available', methods: ['GET'])]
    public function listAvailableBooks(): JsonResponse
    {
        $books = $this->bookService->getAvailableBooks();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($book) => [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'category' => $book->getCategory(),
            ], $books),
        ]);
    }

    #[Route('/books', name: 'books_add', methods: ['POST'])]
    public function addBook(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['title']) || !isset($data['author'])) {
            return $this->json([
                'success' => false,
                'error' => 'Missing required fields: title and author are required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $book = $this->bookService->createBook(
                $data['title'],
                $data['author'],
                $data['category'] ?? null
            );

            return $this->json([
                'success' => true,
                'message' => 'Book added successfully.',
                'data' => [
                    'id' => $book->getId(),
                    'title' => $book->getTitle(),
                    'author' => $book->getAuthor(),
                    'category' => $book->getCategory(),
                ],
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/books/search', name: 'books_search', methods: ['GET'])]
    public function searchBooks(Request $request): JsonResponse
    {
        $query = $request->query->get('q');
        $category = $request->query->get('category');
        $author = $request->query->get('author');

        if ($category) {
            $books = $this->bookService->getBooksByCategory($category);
        } elseif ($author) {
            $books = $this->bookService->getBooksByAuthor($author);
        } elseif ($query) {
            $books = $this->bookService->searchBooks($query);
        } else {
            return $this->json([
                'success' => false,
                'error' => 'Please provide a search parameter (q, category, or author).',
            ], Response::HTTP_BAD_REQUEST);
        }

        return $this->json([
            'success' => true,
            'data' => array_map(fn($book) => [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'category' => $book->getCategory(),
                'isBorrowed' => $book->isBorrowed(),
            ], $books),
        ]);
    }

    #[Route('/borrow', name: 'borrow', methods: ['POST'])]
    public function borrowBook(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['bookId']) || !isset($data['userId'])) {
            return $this->json([
                'success' => false,
                'error' => 'Missing required fields: bookId and userId are required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $book = $this->bookService->getBookById($data['bookId']);
        $user = $this->userService->getUserById($data['userId']);

        if (!$book) {
            return $this->json([
                'success' => false,
                'error' => 'Book not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'User not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->borrowService->borrowBook($book, $user);

            return $this->json([
                'success' => true,
                'message' => 'Book borrowed successfully.',
                'data' => [
                    'book' => $book->getTitle(),
                    'user' => $user->getName(),
                    'borrowedAt' => $book->getBorrowedAt()->format('Y-m-d H:i:s'),
                    'dueDate' => $book->getBorrowedAt()
                        ->modify('+' . $this->borrowService->getMaxBorrowDays() . ' days')
                        ->format('Y-m-d H:i:s'),
                ],
            ]);
        } catch (BorrowException $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/return', name: 'return', methods: ['POST'])]
    public function returnBook(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['bookId'])) {
            return $this->json([
                'success' => false,
                'error' => 'Missing required field: bookId is required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $book = $this->bookService->getBookById($data['bookId']);

        if (!$book) {
            return $this->json([
                'success' => false,
                'error' => 'Book not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        try {
            $penalty = $this->borrowService->returnBook($book);

            $response = [
                'success' => true,
                'message' => 'Book returned successfully.',
                'data' => [
                    'book' => $book->getTitle(),
                    'returnedAt' => $book->getReturnedAt()->format('Y-m-d H:i:s'),
                ],
            ];

            if ($penalty > 0) {
                $response['data']['penalty'] = $penalty;
                $response['data']['penaltyMessage'] = sprintf('A penalty of %.2f€ has been applied due to late return.', $penalty);
            }

            return $this->json($response);
        } catch (BorrowException $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/users/{id}/borrowed-books', name: 'user_borrowed_books', methods: ['GET'])]
    public function getUserBorrowedBooks(int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'User not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $borrowedBooks = $user->getBorrowedBooks();

        return $this->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                ],
                'borrowedBooks' => array_map(fn($book) => [
                    'id' => $book->getId(),
                    'title' => $book->getTitle(),
                    'author' => $book->getAuthor(),
                    'borrowedAt' => $book->getBorrowedAt()?->format('Y-m-d H:i:s'),
                    'isOverdue' => $book->isOverdue($this->borrowService->getMaxBorrowDays()),
                    'daysOverdue' => $book->getDaysOverdue($this->borrowService->getMaxBorrowDays()),
                ], $borrowedBooks->toArray()),
            ],
        ]);
    }

    #[Route('/overdue', name: 'overdue_books', methods: ['GET'])]
    public function getOverdueBooks(): JsonResponse
    {
        $overdueBorrows = $this->borrowService->getOverdueBorrowsWithPenalties();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($borrow) => [
                'book' => [
                    'id' => $borrow['book']->getId(),
                    'title' => $borrow['book']->getTitle(),
                    'author' => $borrow['book']->getAuthor(),
                ],
                'user' => [
                    'id' => $borrow['user']->getId(),
                    'name' => $borrow['user']->getName(),
                    'email' => $borrow['user']->getEmail(),
                ],
                'borrowedAt' => $borrow['book']->getBorrowedAt()->format('Y-m-d H:i:s'),
                'daysOverdue' => $borrow['daysOverdue'],
                'penalty' => $borrow['penalty'],
            ], $overdueBorrows),
        ]);
    }
}
