<?php

namespace App\Repository;

use App\Entity\Book;
use App\Entity\BookCopy;
use Doctrine\ORM\Tools\Pagination\Paginator;
use SortDirection;

class BookCopyRepository extends AbstractTransactionalRepository implements BookCopyRepositoryInterface {

    public function findById(int $id): ?BookCopy {
        return $this->em->getRepository(BookCopy::class)->findOneBy(['id' => $id]);
    }

    public function findAll(): array {
        return $this->em->getRepository(BookCopy::class)->findAll();
    }

    public function findByBook(Book $book): array {
        return $this->em->getRepository(BookCopy::class)
            ->findBy(
                [
                    'book' => $book
                ],
                [
                    'createdAt' => SortDirection::Ascending
                ]
            );
    }

    public function findAllByIds(array $ids): array {
        return $this->em->createQueryBuilder()
            ->select('c')
            ->from(BookCopy::class, 'c')
            ->where('c.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    public function findByBookPaginated(Book $book, PaginationQuery $paginationQuery, bool $onlyNotPrinted = false): PaginatedResult {
        $qb = $this->em->createQueryBuilder()
            ->select(['c', 'b'])
            ->from(BookCopy::class, 'c')
            ->leftJoin('c.book', 'b')
            ->orderBy('c.createdAt', SortDirection::Ascending)
            ->addOrderBy('c.id', SortDirection::Ascending)
            ->where('c.book = :book')
            ->setParameter('book', $book);

        if($onlyNotPrinted) {
            $qb->andWhere('c.labelPrintedAt IS NULL');
        }

        return PaginatedResult::fromQueryBuilder($qb, $paginationQuery);
    }

    public function persist(BookCopy $copy): void {
        $this->em->persist($copy);
        $this->flushIfNotInTransaction();
    }

    public function remove(BookCopy $copy): void {
        $this->em->remove($copy);
        $this->flushIfNotInTransaction();
    }

    public function countNotAvailableByBook(Book $book): int {
        return $this->em->createQueryBuilder()
            ->select('COUNT(b)')
            ->from(BookCopy::class, 'b')
            ->where('b.book = :book')
            ->andWhere('b.canCheckout = false')
            ->setParameter('book', $book)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countActivatedByBook(Book $book): int {
        return $this->em->createQueryBuilder()
            ->select('COUNT(b)')
            ->from(BookCopy::class, 'b')
            ->where('b.book = :book')
            ->andWhere('b.isActivated = true')
            ->setParameter('book', $book)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countActivated(): int {
        return $this->em->createQueryBuilder()
            ->select('COUNT(1)')
            ->from(BookCopy::class, 'c')
            ->where('c.isActivated = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countAll(): int {
        return $this->em->createQueryBuilder()
            ->select('COUNT(1)')
            ->from(BookCopy::class, 'c')
            ->getQuery()
            ->getSingleScalarResult();
    }
}