<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testUserCreation(): void
    {
        $user = new User('John Doe', 'john@example.com');

        $this->assertSame('John Doe', $user->getName());
        $this->assertSame('john@example.com', $user->getEmail());
        $this->assertSame(0, $user->getBorrowedBooksCount());
    }

    public function testCanBorrowMoreBooks(): void
    {
        $user = new User('John Doe', 'john@example.com');
        
        // Initially, user can borrow books
        $this->assertTrue($user->canBorrowMoreBooks());
        
        // After borrowing max books (we would need to add books to test this fully)
        // This is a simple unit test, more complex scenarios would be in integration tests
    }

    public function testSetName(): void
    {
        $user = new User('John Doe', 'john@example.com');
        $user->setName('Jane Doe');

        $this->assertSame('Jane Doe', $user->getName());
    }

    public function testSetEmail(): void
    {
        $user = new User('John Doe', 'john@example.com');
        $user->setEmail('newemail@example.com');

        $this->assertSame('newemail@example.com', $user->getEmail());
    }

    public function testGetMaxBorrowedBooks(): void
    {
        $this->assertSame(3, User::getMaxBorrowedBooks());
    }
}

