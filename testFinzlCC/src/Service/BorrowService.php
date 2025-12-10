<?php

namespace App\Service;

use App\Entity\Book;
use App\Entity\User;
use App\Exception\BorrowException;
use Doctrine\ORM\EntityManagerInterface;

class BorrowService
{
    private const MAX_BORROW_DAYS = 14;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PenaltyService $penaltyService
    ) {
    }

    /**
     * Borrow a book for a user
     * 
     * @throws BorrowException
     */
    public function borrowBook(Book $book, User $user): void
    {
        $this->validateBorrowRequest($book, $user);

        $book->borrow($user);
        $this->entityManager->flush();
    }

    /**
     * Return a borrowed book
     * 
     * @throws BorrowException
     */
    public function returnBook(Book $book): float
    {
        if (!$book->isBorrowed()) {
            throw new BorrowException('This book is not currently borrowed.');
        }

        $penalty = 0.0;
        
        // Calculate penalty if overdue
        if ($book->isOverdue(self::MAX_BORROW_DAYS)) {
            $penalty = $this->penaltyService->calculatePenalty(
                $book->getDaysOverdue(self::MAX_BORROW_DAYS)
            );
        }

        $book->returnBook();
        $this->entityManager->flush();

        return $penalty;
    }

    /**
     * Validate if a user can borrow a book
     * 
     * @throws BorrowException
     */
    private function validateBorrowRequest(Book $book, User $user): void
    {
        if ($book->isBorrowed()) {
            throw new BorrowException('This book is already borrowed.');
        }

        if (!$user->canBorrowMoreBooks()) {
            throw new BorrowException(
                sprintf(
                    'You have reached the maximum limit of %d borrowed books.',
                    User::getMaxBorrowedBooks()
                )
            );
        }

        if ($user->hasOverdueBooks(self::MAX_BORROW_DAYS)) {
            throw new BorrowException('You have overdue books. Please return them before borrowing new ones.');
        }
    }

    /**
     * Get all overdue borrows with penalties
     * 
     * @return array<array{book: Book, user: User, daysOverdue: int, penalty: float}>
     */
    public function getOverdueBorrowsWithPenalties(): array
    {
        $overdueBooks = $this->entityManager
            ->getRepository(Book::class)
            ->findOverdueBooks(self::MAX_BORROW_DAYS);

        $result = [];
        foreach ($overdueBooks as $book) {
            $daysOverdue = $book->getDaysOverdue(self::MAX_BORROW_DAYS);
            $result[] = [
                'book' => $book,
                'user' => $book->getBorrower(),
                'daysOverdue' => $daysOverdue,
                'penalty' => $this->penaltyService->calculatePenalty($daysOverdue),
            ];
        }

        return $result;
    }

    public function getMaxBorrowDays(): int
    {
        return self::MAX_BORROW_DAYS;
    }
}

