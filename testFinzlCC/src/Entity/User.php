<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
class User
{
    private const MAX_BORROWED_BOOKS = 3;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    private string $email;

    #[ORM\OneToMany(mappedBy: 'borrower', targetEntity: Book::class)]
    private Collection $borrowedBooks;

    public function __construct(string $name, string $email)
    {
        $this->name = $name;
        $this->email = $email;
        $this->borrowedBooks = new ArrayCollection();
    }

    // Getters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @return Collection<int, Book>
     */
    public function getBorrowedBooks(): Collection
    {
        return $this->borrowedBooks;
    }

    public function getBorrowedBooksCount(): int
    {
        return $this->borrowedBooks->count();
    }

    // Setters
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    // Business methods
    public function canBorrowMoreBooks(): bool
    {
        return $this->getBorrowedBooksCount() < self::MAX_BORROWED_BOOKS;
    }

    public function hasOverdueBooks(int $maxDaysAllowed = 14): bool
    {
        foreach ($this->borrowedBooks as $book) {
            if ($book->isOverdue($maxDaysAllowed)) {
                return true;
            }
        }
        
        return false;
    }

    public function getOverdueBooks(int $maxDaysAllowed = 14): array
    {
        $overdueBooks = [];
        
        foreach ($this->borrowedBooks as $book) {
            if ($book->isOverdue($maxDaysAllowed)) {
                $overdueBooks[] = $book;
            }
        }
        
        return $overdueBooks;
    }

    public static function getMaxBorrowedBooks(): int
    {
        return self::MAX_BORROWED_BOOKS;
    }
}
