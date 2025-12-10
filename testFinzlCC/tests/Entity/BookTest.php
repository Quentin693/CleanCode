<?php

namespace App\Tests\Entity;

use App\Entity\Book;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class BookTest extends TestCase
{
    public function testBookCreation(): void
    {
        $book = new Book('Clean Code', 'Robert C. Martin', 'Programming');

        $this->assertSame('Clean Code', $book->getTitle());
        $this->assertSame('Robert C. Martin', $book->getAuthor());
        $this->assertSame('Programming', $book->getCategory());
        $this->assertFalse($book->isBorrowed());
        $this->assertNull($book->getBorrowedAt());
    }

    public function testBorrowBook(): void
    {
        $book = new Book('Clean Code', 'Robert C. Martin');
        $user = new User('John Doe', 'john@example.com');

        $book->borrow($user);

        $this->assertTrue($book->isBorrowed());
        $this->assertInstanceOf(\DateTimeInterface::class, $book->getBorrowedAt());
        $this->assertSame($user, $book->getBorrower());
    }

    public function testBorrowAlreadyBorrowedBook(): void
    {
        $book = new Book('Clean Code', 'Robert C. Martin');
        $user1 = new User('John Doe', 'john@example.com');
        $user2 = new User('Jane Smith', 'jane@example.com');

        $book->borrow($user1);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('This book is already borrowed.');
        
        $book->borrow($user2);
    }

    public function testReturnBook(): void
    {
        $book = new Book('Clean Code', 'Robert C. Martin');
        $user = new User('John Doe', 'john@example.com');

        $book->borrow($user);
        $book->returnBook();

        $this->assertFalse($book->isBorrowed());
        $this->assertInstanceOf(\DateTimeInterface::class, $book->getReturnedAt());
        $this->assertNull($book->getBorrower());
    }

    public function testReturnNotBorrowedBook(): void
    {
        $book = new Book('Clean Code', 'Robert C. Martin');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('This book is not currently borrowed.');
        
        $book->returnBook();
    }

    public function testIsOverdue(): void
    {
        $book = new Book('Clean Code', 'Robert C. Martin');
        $user = new User('John Doe', 'john@example.com');

        // Not borrowed, not overdue
        $this->assertFalse($book->isOverdue());

        // Just borrowed, not overdue
        $book->borrow($user);
        $this->assertFalse($book->isOverdue(14));

        // Simulate borrowed 15 days ago
        $reflection = new \ReflectionClass($book);
        $property = $reflection->getProperty('borrowedAt');
        $property->setAccessible(true);
        $property->setValue($book, new \DateTime('-15 days'));

        $this->assertTrue($book->isOverdue(14));
        $this->assertSame(1, $book->getDaysOverdue(14));
    }
}

