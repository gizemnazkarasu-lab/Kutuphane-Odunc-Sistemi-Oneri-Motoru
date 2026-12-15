<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);
$sessionDir = $rootDir . '/storage/sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0775, true);
}
if (session_status() === PHP_SESSION_NONE) {
    if (is_dir($sessionDir) && is_writable($sessionDir)) {
        session_save_path($sessionDir);
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$autoloadPath = $rootDir . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    spl_autoload_register(static function (string $class) use ($rootDir): void {
        $prefix = 'App\\';
        if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
            return;
        }
        $relative = substr($class, strlen($prefix));
        $file = $rootDir . '/src/' . str_replace('\\', '/', $relative) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
}

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\BaseController;
use App\Controller\BookController;
use App\Controller\FineController;
use App\Controller\LoanController;
use App\Controller\NotificationController;
use App\Controller\RecommendationController;
use App\Controller\ReportController;
use App\Controller\ReservationController;
use App\Database\Connection;
use App\Database\DatabaseSeeder;
use App\Database\NoopTransactionManager;
use App\Database\PdoTransactionManager;
use App\Repository\JsonAuditLogRepository;
use App\Repository\JsonAuthorRepository;
use App\Repository\JsonBookRepository;
use App\Repository\JsonCategoryRepository;
use App\Repository\JsonCopyRepository;
use App\Repository\JsonFineRepository;
use App\Repository\JsonLoanRepository;
use App\Repository\JsonNotificationRepository;
use App\Repository\JsonPaymentRepository;
use App\Repository\JsonReservationRepository;
use App\Repository\JsonSettingsRepository;
use App\Repository\JsonStorage;
use App\Repository\JsonUserRepository;
use App\Repository\MySqlAuditLogRepository;
use App\Repository\MySqlAuthorRepository;
use App\Repository\MySqlBookRepository;
use App\Repository\MySqlCategoryRepository;
use App\Repository\MySqlCopyRepository;
use App\Repository\MySqlFineRepository;
use App\Repository\MySqlLoanRepository;
use App\Repository\MySqlNotificationRepository;
use App\Repository\MySqlPaymentRepository;
use App\Repository\MySqlReservationRepository;
use App\Repository\MySqlSettingsRepository;
use App\Repository\MySqlUserRepository;
use App\Router;
use App\Security\Csrf;
use App\Service\AdminService;
use App\Service\AuthorizationService;
use App\Service\AuthService;
use App\Service\BackupService;
use App\Service\BookService;
use App\Service\CalendarDayFinePolicy;
use App\Service\EventDispatcher;
use App\Service\FineService;
use App\Service\LoanService;
use App\Service\NotificationService;
use App\Service\RecommendationService;
use App\Service\ReportService;
use App\Service\ReservationNotificationListener;
use App\Service\ReservationService;
use App\Service\ReservationStateFactory;
use App\Service\WeekdayFinePolicy;

$configLoader = require $rootDir . '/config/database.php';
$dbConfig = $configLoader($rootDir, false);
$driver = strtolower((string) ($dbConfig['driver'] ?? 'mysql'));
$demoMode = (bool) ($dbConfig['demoMode'] ?? true);

$storageDir = $rootDir . '/storage';
$viewsDir = $rootDir . '/views';

if ($driver === 'json') {
    $storage = new JsonStorage($storageDir);
    $storage->seedDefaults(false);

    $transactionManager = new NoopTransactionManager();
    $userRepo = new JsonUserRepository($storage);
    $categoryRepo = new JsonCategoryRepository($storage);
    $authorRepo = new JsonAuthorRepository($storage);
    $bookRepo = new JsonBookRepository($storage);
    $copyRepo = new JsonCopyRepository($storage);
    $loanRepo = new JsonLoanRepository($storage);
    $reservationRepo = new JsonReservationRepository($storage);
    $fineRepo = new JsonFineRepository($storage);
    $paymentRepo = new JsonPaymentRepository($storage);
    $notificationRepo = new JsonNotificationRepository($storage);
    $settingsRepo = new JsonSettingsRepository($storage);
    $auditLogRepo = new JsonAuditLogRepository($storage);

    $resetDemoHandler = static function () use ($storage): void {
        $storage->seedDefaults(true);
    };
} else {
    try {
        $pdo = Connection::fromConfig($dbConfig, true);
    } catch (\Throwable $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Veritabanı Bağlantı Hatası</title></head><body style="font-family:sans-serif;max-width:680px;margin:40px auto;padding:24px;border:1px solid #ccc;background:#faf6ee;color:#4a0e17;">';
        echo '<h1>Veritabanı Bağlantısı Kurulamadı</h1>';
        echo '<p>MySQL/MariaDB sunucusuna bağlanılamadı. Lütfen MySQL servisinin açık olduğundan, <code>.env</code> ayarlarınızın doğru olduğundan ve kurulum adımlarının tamamlandığından emin olunuz.</p>';
        echo '<p style="font-size:0.9rem;color:#666;"><strong>Teknik ayrıntı:</strong> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<pre style="background:#eee;padding:12px;overflow:auto;">cp .env.example .env' . "\n" . 'php bin/migrate.php' . "\n" . 'php bin/seed.php</pre>';
        echo '</body></html>';
        exit;
    }

    $transactionManager = new PdoTransactionManager($pdo);
    $userRepo = new MySqlUserRepository($pdo);
    $categoryRepo = new MySqlCategoryRepository($pdo);
    $authorRepo = new MySqlAuthorRepository($pdo);
    $bookRepo = new MySqlBookRepository($pdo);
    $copyRepo = new MySqlCopyRepository($pdo);
    $loanRepo = new MySqlLoanRepository($pdo);
    $reservationRepo = new MySqlReservationRepository($pdo);
    $fineRepo = new MySqlFineRepository($pdo);
    $paymentRepo = new MySqlPaymentRepository($pdo);
    $notificationRepo = new MySqlNotificationRepository($pdo);
    $settingsRepo = new MySqlSettingsRepository($pdo);
    $auditLogRepo = new MySqlAuditLogRepository($pdo);

    $resetDemoHandler = static function () use ($pdo, $rootDir): void {
        $seeder = new DatabaseSeeder($pdo, $rootDir . '/database/seed.sql');
        $seeder->seed(true);
    };
}

$settings = $settingsRepo->getAll();

$notificationService = new NotificationService($notificationRepo, $copyRepo, $bookRepo);
$eventDispatcher = new EventDispatcher();
$eventDispatcher->subscribe(new ReservationNotificationListener($notificationService));

$finePolicy = ($settings['finePolicy'] ?? 'calendar') === 'weekday'
    ? new WeekdayFinePolicy()
    : new CalendarDayFinePolicy();

$fineService = new FineService(
    policy: $finePolicy,
    dailyRateInKurus: (int) ($settings['dailyFineRateInKurus'] ?? 500),
    maximumFineInKurus: (int) ($settings['maximumFineInKurus'] ?? 10000),
    fineRepository: $fineRepo,
    paymentRepository: $paymentRepo,
    transactionManager: $transactionManager
);

$authorizationService = new AuthorizationService($userRepo);
$authService = new AuthService($userRepo, $auditLogRepo);

$reservationService = new ReservationService(
    reservationRepository: $reservationRepo,
    copyRepository: $copyRepo,
    bookRepository: $bookRepo,
    stateFactory: new ReservationStateFactory(),
    loanRepository: $loanRepo,
    eventDispatcher: $eventDispatcher,
    holdDays: (int) ($settings['reservationHoldDays'] ?? 3),
    transactionManager: $transactionManager,
    authorizationService: $authorizationService
);

$loanService = new LoanService(
    loanRepository: $loanRepo,
    copyRepository: $copyRepo,
    reservationRepository: $reservationRepo,
    reservationService: $reservationService,
    fineService: $fineService,
    fineRepository: $fineRepo,
    eventDispatcher: $eventDispatcher,
    userRepository: $userRepo,
    authorizationService: $authorizationService,
    auditLogRepository: $auditLogRepo,
    maxActiveLoans: (int) ($settings['maxActiveLoans'] ?? 5),
    loanDurationDays: (int) ($settings['loanDurationDays'] ?? 14),
    maxRenewals: (int) ($settings['maxRenewals'] ?? 1),
    transactionManager: $transactionManager
);

$bookService = new BookService(
    bookRepository: $bookRepo,
    authorRepository: $authorRepo,
    categoryRepository: $categoryRepo,
    copyRepository: $copyRepo,
    loanRepository: $loanRepo,
    reservationRepository: $reservationRepo,
    authorizationService: $authorizationService,
    auditLogRepository: $auditLogRepo,
    transactionManager: $transactionManager
);

$recommendationService = new RecommendationService($loanRepo, $bookRepo, $authorRepo);
$reportService = new ReportService($loanRepo, $bookRepo, $copyRepo, $userRepo);
$backupService = new BackupService(
    backupDir: $storageDir . '/backups',
    userRepository: $userRepo,
    categoryRepository: $categoryRepo,
    authorRepository: $authorRepo,
    bookRepository: $bookRepo,
    copyRepository: $copyRepo,
    loanRepository: $loanRepo,
    reservationRepository: $reservationRepo,
    fineRepository: $fineRepo,
    paymentRepository: $paymentRepo,
    notificationRepository: $notificationRepo,
    settingsRepository: $settingsRepo
);
$adminService = new AdminService($userRepo, $authorizationService, $settingsRepo, $auditLogRepo, $backupService);

BaseController::$demoMode = $demoMode;
if ($demoMode) {
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['kutuphane_uid']) && (int) $_COOKIE['kutuphane_uid'] > 0) {
        $_SESSION['user_id'] = (int) $_COOKIE['kutuphane_uid'];
    }
    if (!isset($_SESSION['user_id']) && empty($_SESSION['logged_out']) && !isset($_COOKIE['kutuphane_uid'])) {
        $_SESSION['user_id'] = 1;
    }
}

$currentUser = null;
if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0) {
    $currentUser = $userRepo->findById((int) $_SESSION['user_id']);
    if ($currentUser === null || !$currentUser->active) {
        unset($_SESSION['user_id']);
        $currentUser = null;
    }
}

BaseController::$allUsersForBar = $demoMode ? $userRepo->findAll() : [];

// Her oturum için CSRF token hazırla
Csrf::token();

$unreadCount = 0;
if ($currentUser !== null) {
    foreach ($notificationService->listForUser($currentUser->id) as $n) {
        if ($n->readAt === null) {
            $unreadCount++;
        }
    }
}

$authController = new AuthController($viewsDir, $currentUser, $unreadCount, $authService, $userRepo, $auditLogRepo);
$bookController = new BookController($viewsDir, $currentUser, $unreadCount, $bookService, $recommendationService, $reservationService, $reservationRepo, $userRepo);
$loanController = new LoanController($viewsDir, $currentUser, $unreadCount, $loanService, $loanRepo, $copyRepo, $bookRepo, $userRepo, $fineRepo, $reservationRepo);
$reservationController = new ReservationController($viewsDir, $currentUser, $unreadCount, $reservationService, $reservationRepo, $bookRepo, $copyRepo, $userRepo);
$fineController = new FineController($viewsDir, $currentUser, $unreadCount, $fineService, $fineRepo, $paymentRepo, $loanRepo, $copyRepo, $bookRepo, $userRepo);
$notificationController = new NotificationController($viewsDir, $currentUser, $unreadCount, $notificationService);
$recommendationController = new RecommendationController($viewsDir, $currentUser, $unreadCount, $recommendationService, $bookRepo);
$reportController = new ReportController($viewsDir, $currentUser, $unreadCount, $reportService, $userRepo, $loanRepo, $reservationRepo);
$adminController = new AdminController(
    $viewsDir,
    $currentUser,
    $unreadCount,
    $adminService,
    $userRepo,
    $settingsRepo,
    $auditLogRepo,
    $backupService,
    $resetDemoHandler,
    $bookRepo,
    $copyRepo,
    $loanRepo,
    $reservationRepo,
    $fineRepo,
    $paymentRepo
);

$router = new Router();

$router->get('/', static function () use ($currentUser, $bookController, $loanController, $adminController, $authController): void {
    if ($currentUser === null) {
        $authController->showLogin();
        return;
    }
    if ($currentUser->role === 'admin') {
        $adminController->index();
        return;
    }
    if ($currentUser->role === 'librarian') {
        $loanController->manage();
        return;
    }
    $bookController->index();
});
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->post('/auth/quick-switch', [$authController, 'quickSwitch']);
$router->get('/auth/quick-switch', [$authController, 'quickSwitch']);
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);
$router->get('/logout', [$authController, 'logout']);

$router->get('/catalog', [$bookController, 'index']);
$router->get('/books/show', [$bookController, 'show']);
$router->get('/my-loans', [$loanController, 'myLoans']);
$router->get('/my-reservations', [$reservationController, 'index']);
$router->get('/my-fines', [$fineController, 'myFines']);
$router->post('/fines/pay', [$fineController, 'payMyFine']);
$router->get('/notifications', [$notificationController, 'index']);
$router->post('/notifications/read', [$notificationController, 'markAsRead']);
$router->get('/recommendations', [$recommendationController, 'show']);

$router->post('/loans/borrow', [$loanController, 'borrow']);
$router->post('/loans/return', [$loanController, 'returnCopy']);
$router->post('/loans/renew', [$loanController, 'renew']);
$router->post('/reservations/create', [$reservationController, 'create']);
$router->post('/reservations/cancel', [$reservationController, 'cancel']);

$router->get('/librarian/loans', [$loanController, 'manage']);
$router->get('/librarian/reservations', [$reservationController, 'queue']);
$router->post('/librarian/reservations/expire', [$reservationController, 'expireCheck']);
$router->get('/librarian/books', [$bookController, 'manage']);
$router->post('/librarian/books/store', [$bookController, 'store']);
$router->post('/librarian/books/add-copy', [$bookController, 'addCopy']);
$router->post('/librarian/books/delete', [$bookController, 'delete']);
$router->get('/librarian/fines', [$fineController, 'manage']);
$router->post('/librarian/fines/pay', [$fineController, 'pay']);
$router->get('/librarian/reports', [$reportController, 'index']);

$router->get('/admin', [$adminController, 'index']);
$router->post('/admin/users/update', [$adminController, 'updateUser']);
$router->post('/admin/users/create', [$adminController, 'createUser']);
$router->post('/admin/settings', [$adminController, 'updateSettings']);
$router->post('/admin/backup', [$adminController, 'backup']);
$router->post('/admin/reset-demo', [$adminController, 'resetDemo']);

$route = (string) ($_GET['r'] ?? '');
if ($route === '') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    if ($scriptDir !== '' && str_starts_with($uriPath, $scriptDir)) {
        $uriPath = substr($uriPath, strlen($scriptDir)) ?: '/';
    }
    if ($uriPath === '/index.php') {
        $uriPath = '/';
    }
    $route = $uriPath;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST' && !Csrf::verify(isset($_POST['_csrf']) ? (string) $_POST['_csrf'] : null)) {
    $_SESSION['flash_error'] = 'Güvenlik doğrulaması (CSRF) başarısız oldu veya oturum süresi doldu. Lütfen tekrar deneyiniz.';
    $fallback = $currentUser !== null ? 'catalog' : 'login';
    $returnRoute = (string) ($_POST['return_route'] ?? $fallback);
    if (str_contains($returnRoute, "\r") || str_contains($returnRoute, "\n") || str_starts_with($returnRoute, 'http')) {
        $returnRoute = $fallback;
    }
    session_write_close();
    header('Location: ?r=' . ltrim($returnRoute, '/'));
    exit;
}

$router->dispatch($method, $route);
