<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    public function save(Book $book, bool $flush = false): void
    {
        $this->getEntityManager()->persist($book);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Book $book, bool $flush = false): void
    {
        $this->getEntityManager()->remove($book);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find all available books (not borrowed)
     * 
     * @return Book[]
     */
    public function findAvailableBooks(): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.isBorrowed = :borrowed')
            ->setParameter('borrowed', false)
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all borrowed books
     * 
     * @return Book[]
     */
    public function findBorrowedBooks(): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.isBorrowed = :borrowed')
            ->setParameter('borrowed', true)
            ->orderBy('b.borrowedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find books by category
     * 
     * @return Book[]
     */
    public function findByCategory(string $category): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.category = :category')
            ->setParameter('category', $category)
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find books by author
     * 
     * @return Book[]
     */
    public function findByAuthor(string $author): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.author LIKE :author')
            ->setParameter('author', '%' . $author . '%')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search books by title or author
     * 
     * @return Book[]
     */
    public function search(string $query): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.title LIKE :query OR b.author LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find overdue books
     * 
     * @return Book[]
     */
    public function findOverdueBooks(int $maxDaysAllowed = 14): array
    {
        $maxDate = new \DateTime();
        $maxDate->modify('-' . $maxDaysAllowed . ' days');

        return $this->createQueryBuilder('b')
            ->andWhere('b.isBorrowed = :borrowed')
            ->andWhere('b.borrowedAt < :maxDate')
            ->setParameter('borrowed', true)
            ->setParameter('maxDate', $maxDate)
            ->orderBy('b.borrowedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

