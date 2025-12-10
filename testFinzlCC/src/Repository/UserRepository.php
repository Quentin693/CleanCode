<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $user, bool $flush = false): void
    {
        $this->getEntityManager()->persist($user);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(User $user, bool $flush = false): void
    {
        $this->getEntityManager()->remove($user);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.email = :email')
            ->setParameter('email', $email)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find users with overdue books
     * 
     * @return User[]
     */
    public function findUsersWithOverdueBooks(int $maxDaysAllowed = 14): array
    {
        $maxDate = new \DateTime();
        $maxDate->modify('-' . $maxDaysAllowed . ' days');

        return $this->createQueryBuilder('u')
            ->innerJoin('u.borrowedBooks', 'b')
            ->andWhere('b.isBorrowed = :borrowed')
            ->andWhere('b.borrowedAt < :maxDate')
            ->setParameter('borrowed', true)
            ->setParameter('maxDate', $maxDate)
            ->distinct()
            ->getQuery()
            ->getResult();
    }

    /**
     * Find users with borrowed books
     * 
     * @return User[]
     */
    public function findUsersWithBorrowedBooks(): array
    {
        return $this->createQueryBuilder('u')
            ->innerJoin('u.borrowedBooks', 'b')
            ->andWhere('b.isBorrowed = :borrowed')
            ->setParameter('borrowed', true)
            ->distinct()
            ->getQuery()
            ->getResult();
    }
}

