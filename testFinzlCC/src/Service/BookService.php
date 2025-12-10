<?php

namespace App\Service;

use App\Entity\Book;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;

class BookService
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function createBook(string $title, string $author, ?string $category = null): Book
    {
        $book = new Book($title, $author, $category);
        
        $this->bookRepository->save($book, true);
        
        return $book;
    }

    public function getAllBooks(): array
    {
        return $this->bookRepository->findAll();
    }

    public function getAvailableBooks(): array
    {
        return $this->bookRepository->findAvailableBooks();
    }

    public function getBorrowedBooks(): array
    {
        return $this->bookRepository->findBorrowedBooks();
    }

    public function getBookById(int $id): ?Book
    {
        return $this->bookRepository->find($id);
    }

    public function getBookByTitle(string $title): ?Book
    {
        return $this->bookRepository->findOneBy(['title' => $title]);
    }

    public function searchBooks(string $query): array
    {
        return $this->bookRepository->search($query);
    }

    public function getBooksByCategory(string $category): array
    {
        return $this->bookRepository->findByCategory($category);
    }

    public function getBooksByAuthor(string $author): array
    {
        return $this->bookRepository->findByAuthor($author);
    }

    public function getOverdueBooks(int $maxDaysAllowed = 14): array
    {
        return $this->bookRepository->findOverdueBooks($maxDaysAllowed);
    }

    public function updateBook(Book $book): void
    {
        $this->entityManager->flush();
    }

    public function deleteBook(Book $book): void
    {
        if ($book->isBorrowed()) {
            throw new \RuntimeException('Cannot delete a borrowed book.');
        }

        $this->bookRepository->remove($book, true);
    }
}

