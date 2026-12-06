<?php

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
class Checkout {
    use IdTrait;
    use UuidTrait;

    #[ORM\ManyToOne(targetEntity: BookCopy::class, inversedBy: 'checkouts')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private BookCopy $bookCopy;

    #[ORM\ManyToOne(targetEntity: Borrower::class, inversedBy: 'checkouts')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Borrower $borrower = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $start;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $end = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $expectedReturnDate = null;

    public function __construct() {
        $this->uuid = Uuid::v4()->toString();
    }

    public function getBookCopy(): BookCopy {
        return $this->bookCopy;
    }

    public function setBookCopy(BookCopy $bookCopy): Checkout {
        $this->bookCopy = $bookCopy;
        return $this;
    }

    public function getBorrower(): ?Borrower {
        return $this->borrower;
    }

    public function setBorrower(?Borrower $borrower): Checkout {
        $this->borrower = $borrower;
        return $this;
    }

    public function getStart(): DateTimeImmutable {
        return $this->start;
    }

    public function setStart(DateTimeImmutable $start): Checkout {
        $this->start = $start;
        return $this;
    }

    public function getEnd(): ?DateTimeImmutable {
        return $this->end;
    }

    public function setEnd(DateTimeImmutable $end): Checkout {
        $this->end = $end;
        return $this;
    }

    public function getComment(): ?string {
        return $this->comment;
    }

    public function setComment(?string $comment): Checkout {
        $this->comment = $comment;
        return $this;
    }

    public function getExpectedReturnDate(): ?DateTimeImmutable {
        return $this->expectedReturnDate;
    }

    public function setExpectedReturnDate(?DateTimeImmutable $expectedReturnDate): Checkout {
        $this->expectedReturnDate = $expectedReturnDate;
        return $this;
    }

    public function isOverdue(DateTimeImmutable $today): bool {
        if($this->getExpectedReturnDate() === null) {
            return false;
        }

        return $this->getExpectedReturnDate() < $today;
    }
}
