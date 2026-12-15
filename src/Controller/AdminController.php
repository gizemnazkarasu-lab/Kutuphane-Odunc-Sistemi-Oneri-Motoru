<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\BookRepositoryInterface;
use App\Repository\CopyRepositoryInterface;
use App\Repository\FineRepositoryInterface;
use App\Repository\LoanRepositoryInterface;
use App\Repository\PaymentRepositoryInterface;
use App\Repository\ReservationRepositoryInterface;
use App\Repository\SettingsRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\AdminService;
use App\Service\BackupService;
use Closure;
use DateTimeImmutable;
use DomainException;

final class AdminController extends BaseController
{
    public function __construct(
        string $viewsDir,
        ?User $currentUser,
        int $unreadNotificationCount,
        private AdminService $adminService,
        private UserRepositoryInterface $userRepository,
        private SettingsRepositoryInterface $settingsRepository,
        private AuditLogRepositoryInterface $auditLogRepository,
        private BackupService $backupService,
        private Closure $resetDemoHandler,
        private ?BookRepositoryInterface $bookRepository = null,
        private ?CopyRepositoryInterface $copyRepository = null,
        private ?LoanRepositoryInterface $loanRepository = null,
        private ?ReservationRepositoryInterface $reservationRepository = null,
        private ?FineRepositoryInterface $fineRepository = null,
        private ?PaymentRepositoryInterface $paymentRepository = null
    ) {
        parent::__construct($viewsDir, $currentUser, $unreadNotificationCount);
    }

    public function index(): void
    {
        $this->requireRoles(['librarian', 'admin']);
        $users = $this->userRepository->findAll();
        $settings = $this->settingsRepository->getAll();
        $auditLogs = $this->auditLogRepository->findRecent(25);
        $backups = $this->backupService->listBackups();

        $now = new DateTimeImmutable();
        $booksCount = $this->bookRepository !== null ? count($this->bookRepository->findAll()) : 0;
        $copies = $this->copyRepository !== null ? $this->copyRepository->findAll() : [];
        $loans = $this->loanRepository !== null ? $this->loanRepository->findAll() : [];
        $reservations = $this->reservationRepository !== null ? $this->reservationRepository->findAll() : [];
        $fines = $this->fineRepository !== null ? $this->fineRepository->findAll() : [];

        $activeLoans = 0;
        $overdueLoans = 0;
        foreach ($loans as $loan) {
            if ($loan->returnedAt === null) {
                $activeLoans++;
                if ($loan->dueAt < $now) {
                    $overdueLoans++;
                }
            }
        }

        $activeReservations = 0;
        foreach ($reservations as $res) {
            if (in_array($res->status, ['waiting', 'allocated'], true)) {
                $activeReservations++;
            }
        }

        $unpaidFinesInKurus = 0;
        foreach ($fines as $fine) {
            $paid = $this->paymentRepository !== null ? $this->paymentRepository->totalPaidForFine($fine->id) : 0;
            $unpaidFinesInKurus += max(0, $fine->amountInKurus - $paid);
        }

        $activeUsers = count(array_filter($users, static fn(User $u): bool => $u->active));

        $this->render('admin', [
            'pageTitle' => 'Sistem Yöneticisi Paneli',
            'users' => $users,
            'settings' => $settings,
            'auditLogs' => $auditLogs,
            'backups' => $backups,
            'overview' => [
                'books' => $booksCount,
                'copies' => count($copies),
                'activeUsers' => $activeUsers,
                'totalUsers' => count($users),
                'activeLoans' => $activeLoans,
                'overdueLoans' => $overdueLoans,
                'activeReservations' => $activeReservations,
                'unpaidFinesInKurus' => $unpaidFinesInKurus,
            ],
        ]);
    }

    public function updateUser(): void
    {
        $actor = $this->requireRoles(['librarian', 'admin']);
        try {
            $targetId = (int) ($_POST['target_user_id'] ?? 0);
            $role = (string) ($_POST['role'] ?? '');
            $active = isset($_POST['active']) && $_POST['active'] === '1';

            $updated = $this->adminService->updateUserRoleAndStatus($actor->id, $targetId, $role, $active);
            $this->redirect('admin', "Kullanıcı '{$updated->name}' rol ve yetkileri başarıyla güncellendi.");
        } catch (DomainException $e) {
            $this->redirect('admin', null, $e->getMessage());
        }
    }

    public function createUser(): void
    {
        $actor = $this->requireRoles(['admin']);
        try {
            $name = (string) ($_POST['name'] ?? '');
            $email = (string) ($_POST['email'] ?? '');
            $password = (string) ($_POST['password'] ?? '');
            $role = (string) ($_POST['role'] ?? 'member');
            $loginAsNew = isset($_POST['login_as_new']) && $_POST['login_as_new'] === '1';

            $created = $this->adminService->createUser($actor->id, $name, $email, $password, $role);
            if ($loginAsNew) {
                $this->setActiveUserSession($created->id);
                $this->redirect('catalog', "Yeni kullanıcı oluşturuldu ve '{$created->name}' ({$created->memberNumber}) hesabıyla giriş yapıldı!");
            }
            $this->redirect('admin', "Yeni kullanıcı hesabı oluşturuldu: {$created->name} ({$created->memberNumber}). Üst çubuktan veya giriş ekranından bu hesaba geçebilirsiniz.");
        } catch (DomainException $e) {
            $this->redirect('admin', null, $e->getMessage());
        }
    }

    public function updateSettings(): void
    {
        $actor = $this->requireRoles(['admin']);
        try {
            $loanDays = (int) ($_POST['loan_duration_days'] ?? 14);
            $dailyFineTl = (float) str_replace(',', '.', (string) ($_POST['daily_fine_tl'] ?? '5'));
            $maxFineTl = (float) str_replace(',', '.', (string) ($_POST['max_fine_tl'] ?? '100'));
            $policy = (string) ($_POST['fine_policy'] ?? 'calendar');

            $this->adminService->updateSettings(
                $actor->id,
                $loanDays,
                (int) round($dailyFineTl * 100),
                (int) round($maxFineTl * 100),
                $policy
            );
            $this->redirect('admin', 'Sistem kuralları (ödünç süresi, gecikme cezası ve hafta sonu politikası) başarıyla güncellendi.');
        } catch (DomainException $e) {
            $this->redirect('admin', null, $e->getMessage());
        }
    }

    public function backup(): void
    {
        $actor = $this->requireRoles(['admin']);
        try {
            $fileName = $this->adminService->createBackup($actor->id);
            $this->redirect('admin', "Veri yedekleme işlemi başarıyla tamamlandı! Yedek dosyası: storage/backups/{$fileName}");
        } catch (DomainException $e) {
            $this->redirect('admin', null, $e->getMessage());
        }
    }

    public function resetDemo(): void
    {
        if (!self::$demoMode) {
            $this->requireRoles(['admin']);
        }
        ($this->resetDemoHandler)();
        $this->setActiveUserSession(1);
        $this->redirect('catalog', 'Tüm veritabanı verileri ilk sunum/demo başlangıç durumuna başarıyla sıfırlandı!');
    }
}
