<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AuthorRepositoryInterface;
use App\Repository\BookRepositoryInterface;
use App\Repository\CategoryRepositoryInterface;
use App\Repository\CopyRepositoryInterface;
use App\Repository\FineRepositoryInterface;
use App\Repository\LoanRepositoryInterface;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\PaymentRepositoryInterface;
use App\Repository\ReservationRepositoryInterface;
use App\Repository\SettingsRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use DateTimeImmutable;
use DomainException;

final class BackupService
{
    public function __construct(
        private string $backupDir,
        private UserRepositoryInterface $userRepository,
        private CategoryRepositoryInterface $categoryRepository,
        private AuthorRepositoryInterface $authorRepository,
        private BookRepositoryInterface $bookRepository,
        private CopyRepositoryInterface $copyRepository,
        private LoanRepositoryInterface $loanRepository,
        private ReservationRepositoryInterface $reservationRepository,
        private FineRepositoryInterface $fineRepository,
        private PaymentRepositoryInterface $paymentRepository,
        private NotificationRepositoryInterface $notificationRepository,
        private SettingsRepositoryInterface $settingsRepository
    ) {}

    public function createSnapshot(string $actorName): string
    {
        if (!is_dir($this->backupDir) && !@mkdir($this->backupDir, 0775, true) && !is_dir($this->backupDir)) {
            throw new DomainException('Yedekleme klasörü oluşturulamadı.');
        }

        $notifications = [];
        foreach ($this->userRepository->findAll() as $user) {
            foreach ($this->notificationRepository->findByUser($user->id) as $n) {
                $notifications[] = $n->toArray();
            }
        }

        $snapshot = [
            'backedUpAt' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'backedUpBy' => $actorName,
            'settings' => $this->settingsRepository->getAll(),
            'data' => [
                'users' => array_map(static fn($u): array => $u->toArray(), $this->userRepository->findAll()),
                'categories' => array_map(static fn($c): array => $c->toArray(), $this->categoryRepository->findAll()),
                'authors' => array_map(static fn($a): array => $a->toArray(), $this->authorRepository->findAll()),
                'books' => array_map(static fn($b): array => $b->toArray(), $this->bookRepository->findAll()),
                'copies' => array_map(static fn($c): array => $c->toArray(), $this->copyRepository->findAll()),
                'loans' => array_map(static fn($l): array => $l->toArray(), $this->loanRepository->findAll()),
                'reservations' => array_map(static fn($r): array => $r->toArray(), $this->reservationRepository->findAll()),
                'fines' => array_map(static fn($f): array => $f->toArray(), $this->fineRepository->findAll()),
                'payments' => array_map(static fn($p): array => $p->toArray(), $this->paymentRepository->findAll()),
                'notifications' => $notifications,
            ],
        ];

        $fileName = 'backup_' . (new DateTimeImmutable())->format('Ymd_His') . '.json';
        $filePath = rtrim($this->backupDir, '/') . '/' . $fileName;
        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($json === false || file_put_contents($filePath, $json, LOCK_EX) === false) {
            throw new DomainException('Veri yedekleme işlemi sırasında bir hata oluştu.');
        }

        return $fileName;
    }

    /**
     * @return string[]
     */
    public function listBackups(): array
    {
        if (!is_dir($this->backupDir)) {
            return [];
        }
        $backups = [];
        foreach (scandir($this->backupDir) ?: [] as $f) {
            if (str_ends_with($f, '.json')) {
                $backups[] = $f;
            }
        }
        rsort($backups);
        return $backups;
    }
}
