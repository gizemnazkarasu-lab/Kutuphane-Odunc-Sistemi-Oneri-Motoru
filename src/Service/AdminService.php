<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\SettingsRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use DomainException;

final class AdminService
{
    private const VALID_ROLES = ['member', 'librarian', 'admin'];

    public function __construct(
        private UserRepositoryInterface $userRepository,
        private AuthorizationService $authorizationService,
        private SettingsRepositoryInterface $settingsRepository,
        private AuditLogRepositoryInterface $auditLogRepository,
        private BackupService $backupService
    ) {}

    public function updateUserRoleAndStatus(int $actorId, int $targetUserId, string $role, bool $active): User
    {
        $actor = $this->authorizationService->requireRole($actorId, ['librarian', 'admin']);

        if (!in_array($role, self::VALID_ROLES, true)) {
            throw new DomainException('Geçersiz rol tanımlandı. İzin verilen roller: Üye, Kütüphane Görevlisi, Sistem Yöneticisi.');
        }

        $target = $this->userRepository->findById($targetUserId);
        if ($target === null) {
            throw new DomainException('Düzenlenmek istenen kullanıcı kaydı bulunamadı.');
        }

        $target->role = $role;
        $target->active = $active;
        $saved = $this->userRepository->save($target);

        $this->auditLogRepository->log(
            $actor->id,
            $actor->name,
            'USER_UPDATE',
            "{$target->name} (#{$target->id}) rolü '{$role}', durumu '" . ($active ? 'Aktif' : 'Pasif') . "' olarak güncellendi."
        );

        return $saved;
    }

    public function createUser(int $actorId, string $name, string $email, string $password, string $role): User
    {
        $actor = $this->authorizationService->requireRole($actorId, ['admin']);

        $name = trim($name);
        $email = trim($email);

        if ($name === '' || $email === '' || $password === '') {
            throw new DomainException('Ad Soyad, e-posta ve şifre alanları zorunludur.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Geçersiz e-posta adresi formatı.');
        }

        if (!in_array($role, self::VALID_ROLES, true)) {
            throw new DomainException('Geçersiz kullanıcı rolü seçildi.');
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            throw new DomainException('Bu e-posta adresi ile kayıtlı bir kullanıcı zaten mevcut.');
        }

        $user = new User(
            id: 0,
            name: $name,
            email: $email,
            passwordHash: password_hash($password, PASSWORD_DEFAULT),
            role: $role,
            active: true
        );

        $saved = $this->userRepository->save($user);
        $this->auditLogRepository->log(
            $actor->id,
            $actor->name,
            'USER_CREATE',
            "Yeni kullanıcı oluşturuldu: {$saved->name} ({$saved->role})."
        );

        return $saved;
    }

    /**
     * US-10: Sistem ayarlarını düzenleme (ödünç süresi, gecikme cezası, hafta sonu politikası).
     *
     * @return array<string, mixed>
     */
    public function updateSettings(
        int $actorId,
        int $loanDurationDays,
        int $dailyFineRateInKurus,
        int $maximumFineInKurus,
        string $finePolicy
    ): array {
        $actor = $this->authorizationService->requireRole($actorId, ['admin']);

        if ($loanDurationDays < 1 || $loanDurationDays > 60) {
            throw new DomainException('Ödünç alma süresi 1 ile 60 gün arasında geçerli bir değer olmalıdır.');
        }

        if ($dailyFineRateInKurus < 0 || $maximumFineInKurus < $dailyFineRateInKurus) {
            throw new DomainException('Gecikme cezası negatif olamaz ve üst sınır günlük ücretten küçük olamaz.');
        }

        if (!in_array($finePolicy, ['calendar', 'weekday'], true)) {
            throw new DomainException('Geçersiz ceza hesaplama politikası.');
        }

        $settings = $this->settingsRepository->getAll();
        $settings['loanDurationDays'] = $loanDurationDays;
        $settings['dailyFineRateInKurus'] = $dailyFineRateInKurus;
        $settings['maximumFineInKurus'] = $maximumFineInKurus;
        $settings['finePolicy'] = $finePolicy;

        $this->settingsRepository->saveAll($settings);

        $this->auditLogRepository->log(
            $actor->id,
            $actor->name,
            'SETTINGS_UPDATE',
            "Sistem ayarları güncellendi: Süre={$loanDurationDays} gün, Günlük Ceza={$dailyFineRateInKurus} krş, Politika={$finePolicy}."
        );

        return $settings;
    }

    /**
     * US-12: Verilerin yedeğini oluşturma ve yedekleme kontrolü.
     */
    public function createBackup(int $actorId): string
    {
        $actor = $this->authorizationService->requireRole($actorId, ['admin']);
        $fileName = $this->backupService->createSnapshot($actor->name);

        $this->auditLogRepository->log(
            $actor->id,
            $actor->name,
            'BACKUP_CREATE',
            "Sistem verileri yedeklendi ({$fileName})."
        );

        return $fileName;
    }
}
