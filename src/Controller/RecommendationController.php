<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\BookRepositoryInterface;
use App\Service\RecommendationService;

final class RecommendationController extends BaseController
{
    public function __construct(
        string $viewsDir,
        ?User $currentUser,
        int $unreadNotificationCount,
        private RecommendationService $recommendationService,
        private BookRepositoryInterface $bookRepository
    ) {
        parent::__construct($viewsDir, $currentUser, $unreadNotificationCount);
    }

    public function show(): void
    {
        $this->requireLogin();
        $bookId = (int) ($_GET['book_id'] ?? 1);
        $book = $this->bookRepository->findById($bookId);
        if ($book === null) {
            $this->redirect('catalog', 'error', 'Öneriler için seçilen kitap bulunamadı.');
        }

        if (($_GET['format'] ?? '') === 'json') {
            $recs = $this->recommendationService->recommendDetailedForBook($bookId, 5);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(array_map(static fn(array $r): array => [
                'bookId' => $r['book']->id,
                'title' => $r['book']->title,
                'authors' => $r['authors'],
                'sharedReaderCount' => $r['sharedReaderCount'],
            ], $recs), JSON_UNESCAPED_UNICODE);
            exit;
        }

        header('Location: ?r=books/show&id=' . $bookId);
        exit;
    }
}