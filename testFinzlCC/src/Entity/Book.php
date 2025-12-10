<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Table(name: 'books')]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $title;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $author;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isBorrowed = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $borrowedAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $returnedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'borrowedBooks')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $borrower = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    private ?string $category = null;

    public function __construct(string $title, string $author, ?string $category = null)
    {
        $this->title = $title;
        $this->author = $author;
        $this->category = $category;
    }

    // Getters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function isBorrowed(): bool
    {
        return $this->isBorrowed;
    }

    public function getBorrowedAt(): ?\DateTimeInterface
    {
        return $this->borrowedAt;
    }

    public function getReturnedAt(): ?\DateTimeInterface
    {
        return $this->returnedAt;
    }

    public function getBorrower(): ?User
    {
        return $this->borrower;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    // Setters
    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function setAuthor(string $author): self
    {
        $this->author = $author;
        return $this;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;
        return $this;
    }

    // Business methods
    public function borrow(User $user): void
    {
        if ($this->isBorrowed) {
            throw new \RuntimeException('This book is already borrowed.');
        }

        $this->isBorrowed = true;
        $this->borrowedAt = new \DateTime();
        $this->borrower = $user;
        $this->returnedAt = null;
    }

    public function returnBook(): void
    {
        if (!$this->isBorrowed) {
            throw new \RuntimeException('This book is not currently borrowed.');
        }

        $this->isBorrowed = false;
        $this->returnedAt = new \DateTime();
        $this->borrower = null;
    }

    public function isOverdue(int $maxDaysAllowed = 14): bool
    {
        if (!$this->isBorrowed || !$this->borrowedAt) {
            return false;
        }

        $now = new \DateTime();
        $daysBorrowed = $now->diff($this->borrowedAt)->days;
        
        return $daysBorrowed > $maxDaysAllowed;
    }

    public function getDaysOverdue(int $maxDaysAllowed = 14): int
    {
        if (!$this->isOverdue($maxDaysAllowed)) {
            return 0;
        }

        $now = new \DateTime();
        $daysBorrowed = $now->diff($this->borrowedAt)->days;
        
        return $daysBorrowed - $maxDaysAllowed;
    }
}
