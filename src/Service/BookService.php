<?php

declare(strict_types=1);

namespace App\Service;

use App\Database\NoopTransactionManager;
use App\Database\TransactionManagerInterface;
use App\Model\Author;
use App\Model\Book;
use App\Model\Category;
use App\Model\Copy;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\AuthorRepositoryInterface;
use App\Repository\BookRepositoryInterface;
use App\Repository\CategoryRepositoryInterface;
use App\Repository\CopyRepositoryInterface;
use App\Repository\LoanRepositoryInterface;
use App\Repository\ReservationRepositoryInterface;
use DomainException;

final class BookService
{
    public function __construct(
        private BookRepositoryInterface $bookRepository,
        private AuthorRepositoryInterface $authorRepository,
        private CategoryRepositoryInterface $categoryRepository,
        private CopyRepositoryInterface $copyRepository,
        private ?LoanRepositoryInterface $loanRepository = null,
        private ?ReservationRepositoryInterface $reservationRepository = null,
        private ?AuthorizationService $authorizationService = null,
        private ?AuditLogRepositoryInterface $auditLogRepository = null,
        private TransactionManagerInterface $transactionManager = new NoopTransactionManager()
    ) {}

    /**
     * Katalog araması, kategori filtreleme ve sayfalama.
     *
     * @return array{
     *   items: array<int, array{book: Book, authors: string, category: string, availableCount: int, totalCopies: int}>,
     *   total: int,
     *   page: int,
     *   perPage: int,
     *   totalPages: int
     * }
     */
    public function searchCatalog(string $query = '', int $categoryId = 0, int $page = 1, int $perPage = 6): array
    {
        $query = mb_strtolower(trim($query));
        $books = $this->bookRepository->findAll();

        $authorMap = [];
        foreach ($this->authorRepository->findAll() as $author) {
            $authorMap[$author->id] = $author->name;
        }

        $categoryMap = [];
        foreach ($this->categoryRepository->findAll() as $category) {
            $categoryMap[$category->id] = $category->name;
        }

        $copiesByBook = [];
        $availableByBook = [];
        foreach ($this->copyRepository->findAll() as $copy) {
            $copiesByBook[$copy->bookId] = ($copiesByBook[$copy->bookId] ?? 0) + 1;
            if ($copy->status === Copy::STATUS_AVAILABLE) {
                $availableByBook[$copy->bookId] = ($availableByBook[$copy->bookId] ?? 0) + 1;
            }
        }

        $enriched = [];

        foreach ($books as $book) {
            if ($categoryId > 0 && $book->categoryId !== $categoryId) {
                continue;
            }

            $authorList = [];
            foreach ($book->authorIds as $aId) {
                if (isset($authorMap[$aId])) {
                    $authorList[] = $authorMap[$aId];
                }
            }
            $authorNames = implode(', ', $authorList);
            $categoryName = $categoryMap[$book->categoryId] ?? 'Genel';

            if ($query !== '') {
                $haystack = mb_strtolower($book->title . ' ' . $authorNames . ' ' . $book->isbn);
                if (!str_contains($haystack, $query)) {
                    continue;
                }
            }

            $enriched[] = [
                'book' => $book,
                'authors' => $authorNames !== '' ? $authorNames : 'Bilinmeyen Yazar',
                'category' => $categoryName,
                'availableCount' => $availableByBook[$book->id] ?? 0,
                'totalCopies' => $copiesByBook[$book->id] ?? 0,
            ];
        }

        $total = count($enriched);
        $totalPages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        return [
            'items' => array_slice($enriched, $offset, $perPage),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * @return array{
     *   book: Book,
     *   authors: string,
     *   category: string,
     *   copies: Copy[],
     *   availableCopies: Copy[],
     *   availableCount: int
     * }
     */
    public function getBookDetails(int $bookId): array
    {
        $book = $this->bookRepository->findById($bookId);
        if ($book === null) {
            throw new DomainException('Kitap kaydı bulunamadı.');
        }

        $authors = $this->authorRepository->findByIds($book->authorIds);
        $authorNames = implode(', ', array_map(static fn(Author $a): string => $a->name, $authors));
        $category = $this->categoryRepository->findById($book->categoryId);
        $copies = $this->copyRepository->findByBookId($book->id);
        $availableCopies = $this->copyRepository->findAvailableByBookId($book->id);

        return [
            'book' => $book,
            'authors' => $authorNames !== '' ? $authorNames : 'Bilinmeyen Yazar',
            'category' => $category !== null ? $category->name : 'Genel',
            'copies' => $copies,
            'availableCopies' => $availableCopies,
            'availableCount' => count($availableCopies),
        ];
    }

    /**
     * @return Category[]
     */
    public function listCategories(): array
    {
        return $this->categoryRepository->findAll();
    }

    public function createBook(
        int $actorId,
        string $title,
        string $authorName,
        string $isbn,
        int $categoryId,
        int $initialCopies = 1
    ): Book {
        $actor = $this->authorizationService?->requireRole($actorId, ['librarian', 'admin']);

        $title = trim($title);
        $authorName = trim($authorName);
        $isbn = trim($isbn);

        if ($title === '' || $authorName === '' || $isbn === '') {
            throw new DomainException('Kitap adı, yazar adı ve ISBN alanları zorunludur.');
        }

        return $this->transactionManager->transactional(function () use ($actorId, $actor, $title, $authorName, $isbn, $categoryId, $initialCopies): Book {
            if ($this->bookRepository->findByIsbn($isbn) !== null) {
                throw new DomainException('Bu ISBN numarası ile kayıtlı bir kitap zaten mevcut.');
            }

            $author = $this->authorRepository->findByName($authorName);
            if ($author === null) {
                $author = $this->authorRepository->save(new Author(0, $authorName));
            }

            $book = new Book(
                id: 0,
                title: $title,
                isbn: $isbn,
                categoryId: $categoryId > 0 ? $categoryId : 1,
                coverPath: 'default-book.jpg',
                authorIds: [$author->id]
            );

            $savedBook = $this->bookRepository->save($book);

            $copyCount = max(1, min(10, $initialCopies));
            $allCopies = $this->copyRepository->findAll();
            $nextNum = count($allCopies) + 1;

            for ($i = 0; $i < $copyCount; $i++) {
                $code = sprintf('K-%03d', $nextNum + $i);
                while ($this->copyRepository->findByInventoryCode($code) !== null) {
                    $nextNum++;
                    $code = sprintf('K-%03d', $nextNum + $i);
                }
                $this->copyRepository->save(new Copy(
                    id: 0,
                    bookId: $savedBook->id,
                    inventoryCode: $code,
                    status: Copy::STATUS_AVAILABLE
                ));
            }

            $this->auditLogRepository?->log(
                $actorId,
                $actor !== null ? $actor->name : 'Görevli',
                'BOOK_CREATE',
                "Yeni kitap eklendi: {$savedBook->title} ({$copyCount} kopya)."
            );

            return $savedBook;
        });
    }

    public function addCopy(int $actorId, int $bookId, string $inventoryCode): Copy
    {
        $actor = $this->authorizationService?->requireRole($actorId, ['librarian', 'admin']);
        $book = $this->bookRepository->findById($bookId);
        if ($book === null) {
            throw new DomainException('Kitap bulunamadı.');
        }

        $inventoryCode = strtoupper(trim($inventoryCode));
        if ($inventoryCode === '') {
            throw new DomainException('Envanter kodu boş bırakılamaz.');
        }

        if ($this->copyRepository->findByInventoryCode($inventoryCode) !== null) {
            throw new DomainException("'{$inventoryCode}' envanter kodlu kopya zaten mevcut.");
        }

        $copy = new Copy(0, $bookId, $inventoryCode, Copy::STATUS_AVAILABLE);
        $this->copyRepository->save($copy);

        $this->auditLogRepository?->log(
            $actorId,
            $actor !== null ? $actor->name : 'Görevli',
            'COPY_ADD',
            "{$book->title} kitabına yeni kopya eklendi: {$inventoryCode}."
        );

        return $copy;
    }

    public function removeBook(int $actorId, int $bookId): void
    {
        $actor = $this->authorizationService?->requireRole($actorId, ['librarian', 'admin']);

        $this->transactionManager->transactional(function () use ($actorId, $actor, $bookId): void {
            $book = $this->bookRepository->findById($bookId);
            if ($book === null) {
                throw new DomainException('Silinmek istenen kitap kaydı sistemde bulunamadı.');
            }

            $copies = $this->copyRepository->findByBookId($bookId);
            foreach ($copies as $copy) {
                if ($copy->status !== Copy::STATUS_AVAILABLE) {
                    throw new DomainException('Ödünçte veya rezervasyona ayrılmış kopyası bulunan kitap silinemez.');
                }
            }

            if ($this->loanRepository !== null && $this->loanRepository->hasAnyByBookId($bookId)) {
                throw new DomainException('Geçmiş ödünç kayıtlarıyla ilişkili kitap referans bütünlüğü nedeniyle silinemez.');
            }

            if ($this->reservationRepository !== null && $this->reservationRepository->findByBook($bookId) !== []) {
                throw new DomainException('Rezervasyon geçmişi bulunan kitap referans bütünlüğü nedeniyle silinemez.');
            }

            $this->copyRepository->deleteByBookId($bookId);
            $this->bookRepository->delete($bookId);

            $this->auditLogRepository?->log(
                $actorId,
                $actor !== null ? $actor->name : 'Görevli',
                'BOOK_DELETE',
                "Kitap katalogdan kaldırıldı: {$book->title} (#{$bookId})."
            );
        });
    }
}
