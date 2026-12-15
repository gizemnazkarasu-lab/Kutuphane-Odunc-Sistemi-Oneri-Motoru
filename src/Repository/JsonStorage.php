<?php

declare(strict_types=1);

namespace App\Repository;

use RuntimeException;

final class JsonStorage
{
    private string $storageDir;

    public function __construct(string $storageDir)
    {
        $this->storageDir = rtrim($storageDir, '/');
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0775, true);
        }
    }

    public function getStorageDir(): string
    {
        return $this->storageDir;
    }

    public function getFilePath(string $collection): string
    {
        return $this->storageDir . '/' . $collection . '.json';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function read(string $collection): array
    {
        $path = $this->getFilePath($collection);
        if (!file_exists($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values($decoded);
    }

    /**
     * @param array<int, array<string, mixed>> $records
     */
    public function write(string $collection, array $records): void
    {
        $path = $this->getFilePath($collection);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $json = json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException("JSON kodlama hatası: {$collection}");
        }

        if (file_put_contents($path, $json, LOCK_EX) === false) {
            throw new RuntimeException("JSON dosyası yazılamadı: {$path}");
        }
    }

    /**
     * @param array<int, array<string, mixed>> $records
     */
    public function nextId(array $records): int
    {
        $max = 0;
        foreach ($records as $record) {
            $id = (int) ($record['id'] ?? 0);
            if ($id > $max) {
                $max = $id;
            }
        }
        return $max + 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function readSettings(): array
    {
        $path = $this->getFilePath('settings');
        $defaults = [
            'loanDurationDays' => 14,
            'maxActiveLoans' => 5,
            'maxRenewals' => 1,
            'reservationHoldDays' => 3,
            'dailyFineRateInKurus' => 500, // 5.00 TL / gün
            'maximumFineInKurus' => 10000, // 100.00 TL üst sınır
            'finePolicy' => 'calendar', // 'calendar' veya 'weekday'
        ];

        if (!file_exists($path)) {
            $this->writeSettings($defaults);
            return $defaults;
        }

        $content = file_get_contents($path);
        $decoded = is_string($content) ? json_decode($content, true) : null;
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    /**
     * @param array<string, mixed> $settings
     */
    public function writeSettings(array $settings): void
    {
        $path = $this->getFilePath('settings');
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json !== false) {
            file_put_contents($path, $json, LOCK_EX);
        }
    }

    public function logAudit(int $actorId, string $actorName, string $action, string $details): void
    {
        $logs = $this->read('audit_logs');
        $logs[] = [
            'id' => $this->nextId($logs),
            'actorId' => $actorId,
            'actorName' => $actorName,
            'action' => $action,
            'details' => $details,
            'createdAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ];
        $this->write('audit_logs', $logs);
    }

    public function seedDefaults(bool $force = false): void
    {
        if (!$force && file_exists($this->getFilePath('books')) && count($this->read('books')) > 0) {
            return;
        }

        $passwordHash = password_hash('123456', PASSWORD_DEFAULT);

        $users = [
            [
                'id' => 1,
                'name' => 'Ümmügülsüm Kitapçıoğlu',
                'email' => 'gulsum@kutuphane.edu.tr',
                'passwordHash' => $passwordHash,
                'role' => 'member',
                'active' => true,
                'memberNumber' => 'UYE-0001',
            ],
            [
                'id' => 2,
                'name' => 'Gizem Naz Karasu',
                'email' => 'gizem@kutuphane.edu.tr',
                'passwordHash' => $passwordHash,
                'role' => 'member',
                'active' => true,
                'memberNumber' => 'UYE-0002',
            ],
            [
                'id' => 3,
                'name' => 'Remziye Ersun',
                'email' => 'remziye@kutuphane.edu.tr',
                'passwordHash' => $passwordHash,
                'role' => 'member',
                'active' => true,
                'memberNumber' => 'UYE-0003',
            ],
            [
                'id' => 4,
                'name' => 'Ahmet Yılmaz (Üye)',
                'email' => 'ahmet@kutuphane.edu.tr',
                'passwordHash' => $passwordHash,
                'role' => 'member',
                'active' => true,
                'memberNumber' => 'UYE-0004',
            ],
            [
                'id' => 5,
                'name' => 'Ayşe Demir (Kütüphaneci)',
                'email' => 'kutuphaneci@kutuphane.edu.tr',
                'passwordHash' => $passwordHash,
                'role' => 'librarian',
                'active' => true,
                'memberNumber' => 'GOR-0001',
            ],
            [
                'id' => 6,
                'name' => 'Sistem Yöneticisi',
                'email' => 'admin@kutuphane.edu.tr',
                'passwordHash' => $passwordHash,
                'role' => 'admin',
                'active' => true,
                'memberNumber' => 'ADM-0001',
            ],
        ];

        $categories = [
            ['id' => 1, 'name' => 'Roman'],
            ['id' => 2, 'name' => 'Dünya Klasikleri'],
            ['id' => 3, 'name' => 'Bilim Kurgu'],
            ['id' => 4, 'name' => 'Yazılım ve Teknoloji'],
            ['id' => 5, 'name' => 'Tarih ve Felsefe'],
        ];

        $authors = [
            ['id' => 1, 'name' => 'Sabahattin Ali'],
            ['id' => 2, 'name' => 'Victor Hugo'],
            ['id' => 3, 'name' => 'Ahmet Hamdi Tanpınar'],
            ['id' => 4, 'name' => 'Fyodor Dostoyevski'],
            ['id' => 5, 'name' => 'Oğuz Atay'],
            ['id' => 6, 'name' => 'Frank Herbert'],
            ['id' => 7, 'name' => 'Robert C. Martin'],
            ['id' => 8, 'name' => 'Yaşar Kemal'],
            ['id' => 9, 'name' => 'Orhan Pamuk'],
            ['id' => 10, 'name' => 'Reşat Nuri Güntekin'],
            ['id' => 11, 'name' => 'Halide Edib Adıvar'],
            ['id' => 12, 'name' => 'Peyami Safa'],
            ['id' => 13, 'name' => 'Yakup Kadri Karaosmanoğlu'],
            ['id' => 14, 'name' => 'Kemal Tahir'],
            ['id' => 15, 'name' => 'Orhan Kemal'],
            ['id' => 16, 'name' => 'Sait Faik Abasıyanık'],
            ['id' => 17, 'name' => 'Franz Kafka'],
            ['id' => 18, 'name' => 'George Orwell'],
            ['id' => 19, 'name' => 'Albert Camus'],
            ['id' => 20, 'name' => 'Lev Tolstoy'],
            ['id' => 21, 'name' => 'Anton Çehov'],
            ['id' => 22, 'name' => 'Nikolay Gogol'],
            ['id' => 23, 'name' => 'Stefan Zweig'],
            ['id' => 24, 'name' => 'Jack London'],
            ['id' => 25, 'name' => 'Ernest Hemingway'],
            ['id' => 26, 'name' => 'John Steinbeck'],
            ['id' => 27, 'name' => 'Jules Verne'],
            ['id' => 28, 'name' => 'Isaac Asimov'],
            ['id' => 29, 'name' => 'Arthur C. Clarke'],
            ['id' => 30, 'name' => 'Ursula K. Le Guin'],
            ['id' => 31, 'name' => 'Ray Bradbury'],
            ['id' => 32, 'name' => 'Philip K. Dick'],
            ['id' => 33, 'name' => 'Aldous Huxley'],
            ['id' => 34, 'name' => 'H. G. Wells'],
            ['id' => 35, 'name' => 'Martin Fowler'],
            ['id' => 36, 'name' => 'Erich Gamma'],
            ['id' => 37, 'name' => 'Thomas H. Cormen'],
            ['id' => 38, 'name' => 'Andrew S. Tanenbaum'],
            ['id' => 39, 'name' => 'Donald E. Knuth'],
            ['id' => 40, 'name' => 'Eric Evans'],
            ['id' => 41, 'name' => 'Halil İnalcık'],
            ['id' => 42, 'name' => 'İlber Ortaylı'],
            ['id' => 43, 'name' => 'Platon'],
            ['id' => 44, 'name' => 'Aristoteles'],
            ['id' => 45, 'name' => 'Yuval Noah Harari'],
        ];

        $books = [
            [
                'id' => 1,
                'title' => 'Kürk Mantolu Madonna',
                'isbn' => '978-975-363-802-9',
                'categoryId' => 1,
                'coverPath' => 'kurk-mantolu-madonna.jpg',
                'authorIds' => [1],
            ],
            [
                'id' => 2,
                'title' => 'Sefiller',
                'isbn' => '978-975-458-717-3',
                'categoryId' => 2,
                'coverPath' => 'sefiller.jpg',
                'authorIds' => [2],
            ],
            [
                'id' => 3,
                'title' => 'İçimizdeki Şeytan',
                'isbn' => '978-975-363-803-6',
                'categoryId' => 1,
                'coverPath' => 'icimizdeki-seytan.jpg',
                'authorIds' => [1],
            ],
            [
                'id' => 4,
                'title' => 'Kuyucaklı Yusuf',
                'isbn' => '978-975-363-804-3',
                'categoryId' => 1,
                'coverPath' => 'kuyucakli-yusuf.jpg',
                'authorIds' => [1],
            ],
            [
                'id' => 5,
                'title' => 'Saatleri Ayarlama Enstitüsü',
                'isbn' => '978-975-995-576-2',
                'categoryId' => 1,
                'coverPath' => 'saatleri-ayarlama.jpg',
                'authorIds' => [3],
            ],
            [
                'id' => 6,
                'title' => 'Suç ve Ceza',
                'isbn' => '978-975-458-902-3',
                'categoryId' => 2,
                'coverPath' => 'suc-ve-ceza.jpg',
                'authorIds' => [4],
            ],
            [
                'id' => 7,
                'title' => 'Tutunamayanlar',
                'isbn' => '978-975-470-011-4',
                'categoryId' => 1,
                'coverPath' => 'tutunamayanlar.jpg',
                'authorIds' => [5],
            ],
            [
                'id' => 8,
                'title' => 'Dune',
                'isbn' => '978-605-375-479-4',
                'categoryId' => 3,
                'coverPath' => 'dune.jpg',
                'authorIds' => [6],
            ],
            [
                'id' => 9,
                'title' => 'Temiz Kod (Clean Code)',
                'isbn' => '978-605-912-901-5',
                'categoryId' => 4,
                'coverPath' => 'clean-code.jpg',
                'authorIds' => [7],
            ],
            ['id' => 10, 'title' => 'İnce Memed 1', 'isbn' => '978-605-100-010-0', 'categoryId' => 1, 'coverPath' => 'kitap-010.jpg', 'authorIds' => [8]],
            ['id' => 11, 'title' => 'İnce Memed 2', 'isbn' => '978-605-100-011-1', 'categoryId' => 1, 'coverPath' => 'kitap-011.jpg', 'authorIds' => [8]],
            ['id' => 12, 'title' => 'İnce Memed 3', 'isbn' => '978-605-100-012-2', 'categoryId' => 1, 'coverPath' => 'kitap-012.jpg', 'authorIds' => [8]],
            ['id' => 13, 'title' => 'İnce Memed 4', 'isbn' => '978-605-100-013-3', 'categoryId' => 1, 'coverPath' => 'kitap-013.jpg', 'authorIds' => [8]],
            ['id' => 14, 'title' => 'Yer Demir Gök Bakır', 'isbn' => '978-605-100-014-4', 'categoryId' => 1, 'coverPath' => 'kitap-014.jpg', 'authorIds' => [8]],
            ['id' => 15, 'title' => 'Ortadirek', 'isbn' => '978-605-100-015-5', 'categoryId' => 1, 'coverPath' => 'kitap-015.jpg', 'authorIds' => [8]],
            ['id' => 16, 'title' => 'Ölmez Otu', 'isbn' => '978-605-100-016-6', 'categoryId' => 1, 'coverPath' => 'kitap-016.jpg', 'authorIds' => [8]],
            ['id' => 17, 'title' => 'Ağrı Dağı Efsanesi', 'isbn' => '978-605-100-017-7', 'categoryId' => 1, 'coverPath' => 'kitap-017.jpg', 'authorIds' => [8]],
            ['id' => 18, 'title' => 'Binboğalar Efsanesi', 'isbn' => '978-605-100-018-8', 'categoryId' => 1, 'coverPath' => 'kitap-018.jpg', 'authorIds' => [8]],
            ['id' => 19, 'title' => 'Teneke', 'isbn' => '978-605-100-019-9', 'categoryId' => 1, 'coverPath' => 'kitap-019.jpg', 'authorIds' => [8]],
            ['id' => 20, 'title' => 'Yılanı Öldürseler', 'isbn' => '978-605-100-020-0', 'categoryId' => 1, 'coverPath' => 'kitap-020.jpg', 'authorIds' => [8]],
            ['id' => 21, 'title' => 'Kuşlar da Gitti', 'isbn' => '978-605-100-021-1', 'categoryId' => 1, 'coverPath' => 'kitap-021.jpg', 'authorIds' => [8]],
            ['id' => 22, 'title' => 'Deniz Küstü', 'isbn' => '978-605-100-022-2', 'categoryId' => 1, 'coverPath' => 'kitap-022.jpg', 'authorIds' => [8]],
            ['id' => 23, 'title' => 'Demirciler Çarşısı Cinayeti', 'isbn' => '978-605-100-023-3', 'categoryId' => 1, 'coverPath' => 'kitap-023.jpg', 'authorIds' => [8]],
            ['id' => 24, 'title' => 'Yusufçuk Yusuf', 'isbn' => '978-605-100-024-4', 'categoryId' => 1, 'coverPath' => 'kitap-024.jpg', 'authorIds' => [8]],
            ['id' => 25, 'title' => 'Benim Adım Kırmızı', 'isbn' => '978-605-100-025-5', 'categoryId' => 1, 'coverPath' => 'kitap-025.jpg', 'authorIds' => [9]],
            ['id' => 26, 'title' => 'Masumiyet Müzesi', 'isbn' => '978-605-100-026-6', 'categoryId' => 1, 'coverPath' => 'kitap-026.jpg', 'authorIds' => [9]],
            ['id' => 27, 'title' => 'Kara Kitap', 'isbn' => '978-605-100-027-7', 'categoryId' => 1, 'coverPath' => 'kitap-027.jpg', 'authorIds' => [9]],
            ['id' => 28, 'title' => 'Kar', 'isbn' => '978-605-100-028-8', 'categoryId' => 1, 'coverPath' => 'kitap-028.jpg', 'authorIds' => [9]],
            ['id' => 29, 'title' => 'Cevdet Bey ve Oğulları', 'isbn' => '978-605-100-029-9', 'categoryId' => 1, 'coverPath' => 'kitap-029.jpg', 'authorIds' => [9]],
            ['id' => 30, 'title' => 'Sessiz Ev', 'isbn' => '978-605-100-030-0', 'categoryId' => 1, 'coverPath' => 'kitap-030.jpg', 'authorIds' => [9]],
            ['id' => 31, 'title' => 'Beyaz Kale', 'isbn' => '978-605-100-031-1', 'categoryId' => 1, 'coverPath' => 'kitap-031.jpg', 'authorIds' => [9]],
            ['id' => 32, 'title' => 'Yeni Hayat', 'isbn' => '978-605-100-032-2', 'categoryId' => 1, 'coverPath' => 'kitap-032.jpg', 'authorIds' => [9]],
            ['id' => 33, 'title' => 'Kafamda Bir Tuhaflık', 'isbn' => '978-605-100-033-3', 'categoryId' => 1, 'coverPath' => 'kitap-033.jpg', 'authorIds' => [9]],
            ['id' => 34, 'title' => 'Kırmızı Saçlı Kadın', 'isbn' => '978-605-100-034-4', 'categoryId' => 1, 'coverPath' => 'kitap-034.jpg', 'authorIds' => [9]],
            ['id' => 35, 'title' => 'Veba Geceleri', 'isbn' => '978-605-100-035-5', 'categoryId' => 1, 'coverPath' => 'kitap-035.jpg', 'authorIds' => [9]],
            ['id' => 36, 'title' => 'Çalıkuşu', 'isbn' => '978-605-100-036-6', 'categoryId' => 1, 'coverPath' => 'kitap-036.jpg', 'authorIds' => [10]],
            ['id' => 37, 'title' => 'Yeşil Gece', 'isbn' => '978-605-100-037-7', 'categoryId' => 1, 'coverPath' => 'kitap-037.jpg', 'authorIds' => [10]],
            ['id' => 38, 'title' => 'Acımak', 'isbn' => '978-605-100-038-8', 'categoryId' => 1, 'coverPath' => 'kitap-038.jpg', 'authorIds' => [10]],
            ['id' => 39, 'title' => 'Yaprak Dökümü', 'isbn' => '978-605-100-039-9', 'categoryId' => 1, 'coverPath' => 'kitap-039.jpg', 'authorIds' => [10]],
            ['id' => 40, 'title' => 'Dudaktan Kalbe', 'isbn' => '978-605-100-040-0', 'categoryId' => 1, 'coverPath' => 'kitap-040.jpg', 'authorIds' => [10]],
            ['id' => 41, 'title' => 'Anadolu Notları', 'isbn' => '978-605-100-041-1', 'categoryId' => 1, 'coverPath' => 'kitap-041.jpg', 'authorIds' => [10]],
            ['id' => 42, 'title' => 'Miskinler Tekkesi', 'isbn' => '978-605-100-042-2', 'categoryId' => 1, 'coverPath' => 'kitap-042.jpg', 'authorIds' => [10]],
            ['id' => 43, 'title' => 'Sinekli Bakkal', 'isbn' => '978-605-100-043-3', 'categoryId' => 1, 'coverPath' => 'kitap-043.jpg', 'authorIds' => [11]],
            ['id' => 44, 'title' => 'Ateşten Gömlek', 'isbn' => '978-605-100-044-4', 'categoryId' => 1, 'coverPath' => 'kitap-044.jpg', 'authorIds' => [11]],
            ['id' => 45, 'title' => 'Vurun Kahpeye', 'isbn' => '978-605-100-045-5', 'categoryId' => 1, 'coverPath' => 'kitap-045.jpg', 'authorIds' => [11]],
            ['id' => 46, 'title' => 'Handan', 'isbn' => '978-605-100-046-6', 'categoryId' => 1, 'coverPath' => 'kitap-046.jpg', 'authorIds' => [11]],
            ['id' => 47, 'title' => 'Mor Salkımlı Ev', 'isbn' => '978-605-100-047-7', 'categoryId' => 1, 'coverPath' => 'kitap-047.jpg', 'authorIds' => [11]],
            ['id' => 48, 'title' => 'Dokuzuncu Hariciye Koğuşu', 'isbn' => '978-605-100-048-8', 'categoryId' => 1, 'coverPath' => 'kitap-048.jpg', 'authorIds' => [12]],
            ['id' => 49, 'title' => 'Fatih-Harbiye', 'isbn' => '978-605-100-049-9', 'categoryId' => 1, 'coverPath' => 'kitap-049.jpg', 'authorIds' => [12]],
            ['id' => 50, 'title' => 'Sözde Kızlar', 'isbn' => '978-605-100-050-0', 'categoryId' => 1, 'coverPath' => 'kitap-050.jpg', 'authorIds' => [12]],
            ['id' => 51, 'title' => 'Matmazel Noraliya\'nın Koltuğu', 'isbn' => '978-605-100-051-1', 'categoryId' => 1, 'coverPath' => 'kitap-051.jpg', 'authorIds' => [12]],
            ['id' => 52, 'title' => 'Yalnızız', 'isbn' => '978-605-100-052-2', 'categoryId' => 1, 'coverPath' => 'kitap-052.jpg', 'authorIds' => [12]],
            ['id' => 53, 'title' => 'Bir Tereddüdün Romanı', 'isbn' => '978-605-100-053-3', 'categoryId' => 1, 'coverPath' => 'kitap-053.jpg', 'authorIds' => [12]],
            ['id' => 54, 'title' => 'Yaban', 'isbn' => '978-605-100-054-4', 'categoryId' => 1, 'coverPath' => 'kitap-054.jpg', 'authorIds' => [13]],
            ['id' => 55, 'title' => 'Kiralık Konak', 'isbn' => '978-605-100-055-5', 'categoryId' => 1, 'coverPath' => 'kitap-055.jpg', 'authorIds' => [13]],
            ['id' => 56, 'title' => 'Sodom ve Gomore', 'isbn' => '978-605-100-056-6', 'categoryId' => 1, 'coverPath' => 'kitap-056.jpg', 'authorIds' => [13]],
            ['id' => 57, 'title' => 'Nur Baba', 'isbn' => '978-605-100-057-7', 'categoryId' => 1, 'coverPath' => 'kitap-057.jpg', 'authorIds' => [13]],
            ['id' => 58, 'title' => 'Ankara', 'isbn' => '978-605-100-058-8', 'categoryId' => 1, 'coverPath' => 'kitap-058.jpg', 'authorIds' => [13]],
            ['id' => 59, 'title' => 'Devlet Ana', 'isbn' => '978-605-100-059-9', 'categoryId' => 1, 'coverPath' => 'kitap-059.jpg', 'authorIds' => [14]],
            ['id' => 60, 'title' => 'Yorgun Savaşçı', 'isbn' => '978-605-100-060-0', 'categoryId' => 1, 'coverPath' => 'kitap-060.jpg', 'authorIds' => [14]],
            ['id' => 61, 'title' => 'Esir Şehrin İnsanları', 'isbn' => '978-605-100-061-1', 'categoryId' => 1, 'coverPath' => 'kitap-061.jpg', 'authorIds' => [14]],
            ['id' => 62, 'title' => 'Kurt Kanunu', 'isbn' => '978-605-100-062-2', 'categoryId' => 1, 'coverPath' => 'kitap-062.jpg', 'authorIds' => [14]],
            ['id' => 63, 'title' => 'Bereketli Topraklar Üzerinde', 'isbn' => '978-605-100-063-3', 'categoryId' => 1, 'coverPath' => 'kitap-063.jpg', 'authorIds' => [15]],
            ['id' => 64, 'title' => 'Murtaza', 'isbn' => '978-605-100-064-4', 'categoryId' => 1, 'coverPath' => 'kitap-064.jpg', 'authorIds' => [15]],
            ['id' => 65, 'title' => 'Baba Evi', 'isbn' => '978-605-100-065-5', 'categoryId' => 1, 'coverPath' => 'kitap-065.jpg', 'authorIds' => [15]],
            ['id' => 66, 'title' => 'Avare Yıllar', 'isbn' => '978-605-100-066-6', 'categoryId' => 1, 'coverPath' => 'kitap-066.jpg', 'authorIds' => [15]],
            ['id' => 67, 'title' => 'Hanımın Çiftliği', 'isbn' => '978-605-100-067-7', 'categoryId' => 1, 'coverPath' => 'kitap-067.jpg', 'authorIds' => [15]],
            ['id' => 68, 'title' => 'Semaver', 'isbn' => '978-605-100-068-8', 'categoryId' => 1, 'coverPath' => 'kitap-068.jpg', 'authorIds' => [16]],
            ['id' => 69, 'title' => 'Sarnıç', 'isbn' => '978-605-100-069-9', 'categoryId' => 1, 'coverPath' => 'kitap-069.jpg', 'authorIds' => [16]],
            ['id' => 70, 'title' => 'Lüzumsuz Adam', 'isbn' => '978-605-100-070-0', 'categoryId' => 1, 'coverPath' => 'kitap-070.jpg', 'authorIds' => [16]],
            ['id' => 71, 'title' => 'Mahalle Kahvesi', 'isbn' => '978-605-100-071-1', 'categoryId' => 1, 'coverPath' => 'kitap-071.jpg', 'authorIds' => [16]],
            ['id' => 72, 'title' => 'Son Kuşlar', 'isbn' => '978-605-100-072-2', 'categoryId' => 1, 'coverPath' => 'kitap-072.jpg', 'authorIds' => [16]],
            ['id' => 73, 'title' => 'Huzur', 'isbn' => '978-605-100-073-3', 'categoryId' => 1, 'coverPath' => 'kitap-073.jpg', 'authorIds' => [3]],
            ['id' => 74, 'title' => 'Mahur Beste', 'isbn' => '978-605-100-074-4', 'categoryId' => 1, 'coverPath' => 'kitap-074.jpg', 'authorIds' => [3]],
            ['id' => 75, 'title' => 'Sahnenin Dışındakiler', 'isbn' => '978-605-100-075-5', 'categoryId' => 1, 'coverPath' => 'kitap-075.jpg', 'authorIds' => [3]],
            ['id' => 76, 'title' => 'Tehlikeli Oyunlar', 'isbn' => '978-605-100-076-6', 'categoryId' => 1, 'coverPath' => 'kitap-076.jpg', 'authorIds' => [5]],
            ['id' => 77, 'title' => 'Korkuyu Beklerken', 'isbn' => '978-605-100-077-7', 'categoryId' => 1, 'coverPath' => 'kitap-077.jpg', 'authorIds' => [5]],
            ['id' => 78, 'title' => 'Değirmen', 'isbn' => '978-605-100-078-8', 'categoryId' => 1, 'coverPath' => 'kitap-078.jpg', 'authorIds' => [1]],
            ['id' => 79, 'title' => 'Kağnı', 'isbn' => '978-605-100-079-9', 'categoryId' => 1, 'coverPath' => 'kitap-079.jpg', 'authorIds' => [1]],
            ['id' => 80, 'title' => 'Sırça Köşk', 'isbn' => '978-605-100-080-0', 'categoryId' => 1, 'coverPath' => 'kitap-080.jpg', 'authorIds' => [1]],
            ['id' => 81, 'title' => 'Dönüşüm', 'isbn' => '978-605-100-081-1', 'categoryId' => 2, 'coverPath' => 'kitap-081.jpg', 'authorIds' => [17]],
            ['id' => 82, 'title' => 'Dava', 'isbn' => '978-605-100-082-2', 'categoryId' => 2, 'coverPath' => 'kitap-082.jpg', 'authorIds' => [17]],
            ['id' => 83, 'title' => 'Şato', 'isbn' => '978-605-100-083-3', 'categoryId' => 2, 'coverPath' => 'kitap-083.jpg', 'authorIds' => [17]],
            ['id' => 84, 'title' => 'Amerika', 'isbn' => '978-605-100-084-4', 'categoryId' => 2, 'coverPath' => 'kitap-084.jpg', 'authorIds' => [17]],
            ['id' => 85, 'title' => 'Milena\'ya Mektuplar', 'isbn' => '978-605-100-085-5', 'categoryId' => 2, 'coverPath' => 'kitap-085.jpg', 'authorIds' => [17]],
            ['id' => 86, 'title' => '1984', 'isbn' => '978-605-100-086-6', 'categoryId' => 2, 'coverPath' => 'kitap-086.jpg', 'authorIds' => [18]],
            ['id' => 87, 'title' => 'Hayvan Çiftliği', 'isbn' => '978-605-100-087-7', 'categoryId' => 2, 'coverPath' => 'kitap-087.jpg', 'authorIds' => [18]],
            ['id' => 88, 'title' => 'Paris ve Londra\'da Beş Parasız', 'isbn' => '978-605-100-088-8', 'categoryId' => 2, 'coverPath' => 'kitap-088.jpg', 'authorIds' => [18]],
            ['id' => 89, 'title' => 'Burma Günleri', 'isbn' => '978-605-100-089-9', 'categoryId' => 2, 'coverPath' => 'kitap-089.jpg', 'authorIds' => [18]],
            ['id' => 90, 'title' => 'Yabancı', 'isbn' => '978-605-100-090-0', 'categoryId' => 2, 'coverPath' => 'kitap-090.jpg', 'authorIds' => [19]],
            ['id' => 91, 'title' => 'Veba', 'isbn' => '978-605-100-091-1', 'categoryId' => 2, 'coverPath' => 'kitap-091.jpg', 'authorIds' => [19]],
            ['id' => 92, 'title' => 'Düşüş', 'isbn' => '978-605-100-092-2', 'categoryId' => 2, 'coverPath' => 'kitap-092.jpg', 'authorIds' => [19]],
            ['id' => 93, 'title' => 'Mutlu Ölüm', 'isbn' => '978-605-100-093-3', 'categoryId' => 2, 'coverPath' => 'kitap-093.jpg', 'authorIds' => [19]],
            ['id' => 94, 'title' => 'Savaş ve Barış', 'isbn' => '978-605-100-094-4', 'categoryId' => 2, 'coverPath' => 'kitap-094.jpg', 'authorIds' => [20]],
            ['id' => 95, 'title' => 'Anna Karenina', 'isbn' => '978-605-100-095-5', 'categoryId' => 2, 'coverPath' => 'kitap-095.jpg', 'authorIds' => [20]],
            ['id' => 96, 'title' => 'İvan İlyiç\'in Ölümü', 'isbn' => '978-605-100-096-6', 'categoryId' => 2, 'coverPath' => 'kitap-096.jpg', 'authorIds' => [20]],
            ['id' => 97, 'title' => 'Diriliş', 'isbn' => '978-605-100-097-7', 'categoryId' => 2, 'coverPath' => 'kitap-097.jpg', 'authorIds' => [20]],
            ['id' => 98, 'title' => 'İnsan Ne İle Yaşar', 'isbn' => '978-605-100-098-8', 'categoryId' => 2, 'coverPath' => 'kitap-098.jpg', 'authorIds' => [20]],
            ['id' => 99, 'title' => 'Karamazov Kardeşler', 'isbn' => '978-605-100-099-9', 'categoryId' => 2, 'coverPath' => 'kitap-099.jpg', 'authorIds' => [4]],
            ['id' => 100, 'title' => 'Budala', 'isbn' => '978-605-100-100-0', 'categoryId' => 2, 'coverPath' => 'kitap-100.jpg', 'authorIds' => [4]],
            ['id' => 101, 'title' => 'Ecinniler', 'isbn' => '978-605-100-101-1', 'categoryId' => 2, 'coverPath' => 'kitap-101.jpg', 'authorIds' => [4]],
            ['id' => 102, 'title' => 'Yeraltından Notlar', 'isbn' => '978-605-100-102-2', 'categoryId' => 2, 'coverPath' => 'kitap-102.jpg', 'authorIds' => [4]],
            ['id' => 103, 'title' => 'Kumarbaz', 'isbn' => '978-605-100-103-3', 'categoryId' => 2, 'coverPath' => 'kitap-103.jpg', 'authorIds' => [4]],
            ['id' => 104, 'title' => 'Beyaz Geceler', 'isbn' => '978-605-100-104-4', 'categoryId' => 2, 'coverPath' => 'kitap-104.jpg', 'authorIds' => [4]],
            ['id' => 105, 'title' => 'İnsancıklar', 'isbn' => '978-605-100-105-5', 'categoryId' => 2, 'coverPath' => 'kitap-105.jpg', 'authorIds' => [4]],
            ['id' => 106, 'title' => 'Notre Dame\'ın Kamburu', 'isbn' => '978-605-100-106-6', 'categoryId' => 2, 'coverPath' => 'kitap-106.jpg', 'authorIds' => [2]],
            ['id' => 107, 'title' => 'Bir İdam Mahkumunun Son Günü', 'isbn' => '978-605-100-107-7', 'categoryId' => 2, 'coverPath' => 'kitap-107.jpg', 'authorIds' => [2]],
            ['id' => 108, 'title' => 'Doksan Üç İhtilali', 'isbn' => '978-605-100-108-8', 'categoryId' => 2, 'coverPath' => 'kitap-108.jpg', 'authorIds' => [2]],
            ['id' => 109, 'title' => 'Deniz İşçileri', 'isbn' => '978-605-100-109-9', 'categoryId' => 2, 'coverPath' => 'kitap-109.jpg', 'authorIds' => [2]],
            ['id' => 110, 'title' => 'Vişne Bahçesi', 'isbn' => '978-605-100-110-0', 'categoryId' => 2, 'coverPath' => 'kitap-110.jpg', 'authorIds' => [21]],
            ['id' => 111, 'title' => 'Martı', 'isbn' => '978-605-100-111-1', 'categoryId' => 2, 'coverPath' => 'kitap-111.jpg', 'authorIds' => [21]],
            ['id' => 112, 'title' => 'Vanya Dayı', 'isbn' => '978-605-100-112-2', 'categoryId' => 2, 'coverPath' => 'kitap-112.jpg', 'authorIds' => [21]],
            ['id' => 113, 'title' => 'Üç Kız Kardeş', 'isbn' => '978-605-100-113-3', 'categoryId' => 2, 'coverPath' => 'kitap-113.jpg', 'authorIds' => [21]],
            ['id' => 114, 'title' => 'Altıncı Koğuş', 'isbn' => '978-605-100-114-4', 'categoryId' => 2, 'coverPath' => 'kitap-114.jpg', 'authorIds' => [21]],
            ['id' => 115, 'title' => 'Ölü Canlar', 'isbn' => '978-605-100-115-5', 'categoryId' => 2, 'coverPath' => 'kitap-115.jpg', 'authorIds' => [22]],
            ['id' => 116, 'title' => 'Palto', 'isbn' => '978-605-100-116-6', 'categoryId' => 2, 'coverPath' => 'kitap-116.jpg', 'authorIds' => [22]],
            ['id' => 117, 'title' => 'Burun', 'isbn' => '978-605-100-117-7', 'categoryId' => 2, 'coverPath' => 'kitap-117.jpg', 'authorIds' => [22]],
            ['id' => 118, 'title' => 'Bir Delinin Hatıra Defteri', 'isbn' => '978-605-100-118-8', 'categoryId' => 2, 'coverPath' => 'kitap-118.jpg', 'authorIds' => [22]],
            ['id' => 119, 'title' => 'Müfettiş', 'isbn' => '978-605-100-119-9', 'categoryId' => 2, 'coverPath' => 'kitap-119.jpg', 'authorIds' => [22]],
            ['id' => 120, 'title' => 'Satranç', 'isbn' => '978-605-100-120-0', 'categoryId' => 2, 'coverPath' => 'kitap-120.jpg', 'authorIds' => [23]],
            ['id' => 121, 'title' => 'Bilinmeyen Bir Kadının Mektubu', 'isbn' => '978-605-100-121-1', 'categoryId' => 2, 'coverPath' => 'kitap-121.jpg', 'authorIds' => [23]],
            ['id' => 122, 'title' => 'Olağanüstü Bir Gece', 'isbn' => '978-605-100-122-2', 'categoryId' => 2, 'coverPath' => 'kitap-122.jpg', 'authorIds' => [23]],
            ['id' => 123, 'title' => 'Amok Koşucusu', 'isbn' => '978-605-100-123-3', 'categoryId' => 2, 'coverPath' => 'kitap-123.jpg', 'authorIds' => [23]],
            ['id' => 124, 'title' => 'Korku', 'isbn' => '978-605-100-124-4', 'categoryId' => 2, 'coverPath' => 'kitap-124.jpg', 'authorIds' => [23]],
            ['id' => 125, 'title' => 'Martin Eden', 'isbn' => '978-605-100-125-5', 'categoryId' => 2, 'coverPath' => 'kitap-125.jpg', 'authorIds' => [24]],
            ['id' => 126, 'title' => 'Vahşetin Çağrısı', 'isbn' => '978-605-100-126-6', 'categoryId' => 2, 'coverPath' => 'kitap-126.jpg', 'authorIds' => [24]],
            ['id' => 127, 'title' => 'Beyaz Diş', 'isbn' => '978-605-100-127-7', 'categoryId' => 2, 'coverPath' => 'kitap-127.jpg', 'authorIds' => [24]],
            ['id' => 128, 'title' => 'Demir Ökçe', 'isbn' => '978-605-100-128-8', 'categoryId' => 2, 'coverPath' => 'kitap-128.jpg', 'authorIds' => [24]],
            ['id' => 129, 'title' => 'İhtiyar Adam ve Deniz', 'isbn' => '978-605-100-129-9', 'categoryId' => 2, 'coverPath' => 'kitap-129.jpg', 'authorIds' => [25]],
            ['id' => 130, 'title' => 'Çanlar Kimin İçin Çalıyor', 'isbn' => '978-605-100-130-0', 'categoryId' => 2, 'coverPath' => 'kitap-130.jpg', 'authorIds' => [25]],
            ['id' => 131, 'title' => 'Silahlara Veda', 'isbn' => '978-605-100-131-1', 'categoryId' => 2, 'coverPath' => 'kitap-131.jpg', 'authorIds' => [25]],
            ['id' => 132, 'title' => 'Fareler ve İnsanlar', 'isbn' => '978-605-100-132-2', 'categoryId' => 2, 'coverPath' => 'kitap-132.jpg', 'authorIds' => [26]],
            ['id' => 133, 'title' => 'Gazap Üzümleri', 'isbn' => '978-605-100-133-3', 'categoryId' => 2, 'coverPath' => 'kitap-133.jpg', 'authorIds' => [26]],
            ['id' => 134, 'title' => 'İnci', 'isbn' => '978-605-100-134-4', 'categoryId' => 2, 'coverPath' => 'kitap-134.jpg', 'authorIds' => [26]],
            ['id' => 135, 'title' => 'Cennetin Doğusu', 'isbn' => '978-605-100-135-5', 'categoryId' => 2, 'coverPath' => 'kitap-135.jpg', 'authorIds' => [26]],
            ['id' => 136, 'title' => 'Dune Mesihi', 'isbn' => '978-605-100-136-6', 'categoryId' => 3, 'coverPath' => 'kitap-136.jpg', 'authorIds' => [6]],
            ['id' => 137, 'title' => 'Dune Çocukları', 'isbn' => '978-605-100-137-7', 'categoryId' => 3, 'coverPath' => 'kitap-137.jpg', 'authorIds' => [6]],
            ['id' => 138, 'title' => 'Dune Tanrı İmparatoru', 'isbn' => '978-605-100-138-8', 'categoryId' => 3, 'coverPath' => 'kitap-138.jpg', 'authorIds' => [6]],
            ['id' => 139, 'title' => 'Dune Sapkınları', 'isbn' => '978-605-100-139-9', 'categoryId' => 3, 'coverPath' => 'kitap-139.jpg', 'authorIds' => [6]],
            ['id' => 140, 'title' => 'Dune Rahibeler Meclisi', 'isbn' => '978-605-100-140-0', 'categoryId' => 3, 'coverPath' => 'kitap-140.jpg', 'authorIds' => [6]],
            ['id' => 141, 'title' => 'Vakıf', 'isbn' => '978-605-100-141-1', 'categoryId' => 3, 'coverPath' => 'kitap-141.jpg', 'authorIds' => [28]],
            ['id' => 142, 'title' => 'Vakıf ve İmparatorluk', 'isbn' => '978-605-100-142-2', 'categoryId' => 3, 'coverPath' => 'kitap-142.jpg', 'authorIds' => [28]],
            ['id' => 143, 'title' => 'İkinci Vakıf', 'isbn' => '978-605-100-143-3', 'categoryId' => 3, 'coverPath' => 'kitap-143.jpg', 'authorIds' => [28]],
            ['id' => 144, 'title' => 'Ben, Robot', 'isbn' => '978-605-100-144-4', 'categoryId' => 3, 'coverPath' => 'kitap-144.jpg', 'authorIds' => [28]],
            ['id' => 145, 'title' => 'Çelik Mağaralar', 'isbn' => '978-605-100-145-5', 'categoryId' => 3, 'coverPath' => 'kitap-145.jpg', 'authorIds' => [28]],
            ['id' => 146, 'title' => 'Çıplak Güneş', 'isbn' => '978-605-100-146-6', 'categoryId' => 3, 'coverPath' => 'kitap-146.jpg', 'authorIds' => [28]],
            ['id' => 147, 'title' => 'Sonsuzluğun Sonu', 'isbn' => '978-605-100-147-7', 'categoryId' => 3, 'coverPath' => 'kitap-147.jpg', 'authorIds' => [28]],
            ['id' => 148, 'title' => '2001: Bir Uzay Destanı', 'isbn' => '978-605-100-148-8', 'categoryId' => 3, 'coverPath' => 'kitap-148.jpg', 'authorIds' => [29]],
            ['id' => 149, 'title' => 'Rama\'yla Buluşma', 'isbn' => '978-605-100-149-9', 'categoryId' => 3, 'coverPath' => 'kitap-149.jpg', 'authorIds' => [29]],
            ['id' => 150, 'title' => 'Çocukluğun Sonu', 'isbn' => '978-605-100-150-0', 'categoryId' => 3, 'coverPath' => 'kitap-150.jpg', 'authorIds' => [29]],
            ['id' => 151, 'title' => 'Cennetin Çeşmeleri', 'isbn' => '978-605-100-151-1', 'categoryId' => 3, 'coverPath' => 'kitap-151.jpg', 'authorIds' => [29]],
            ['id' => 152, 'title' => 'Mülksüzler', 'isbn' => '978-605-100-152-2', 'categoryId' => 3, 'coverPath' => 'kitap-152.jpg', 'authorIds' => [30]],
            ['id' => 153, 'title' => 'Karanlığın Sol Eli', 'isbn' => '978-605-100-153-3', 'categoryId' => 3, 'coverPath' => 'kitap-153.jpg', 'authorIds' => [30]],
            ['id' => 154, 'title' => 'Yerdeniz Büyücüsü', 'isbn' => '978-605-100-154-4', 'categoryId' => 3, 'coverPath' => 'kitap-154.jpg', 'authorIds' => [30]],
            ['id' => 155, 'title' => 'Atuan Mezarları', 'isbn' => '978-605-100-155-5', 'categoryId' => 3, 'coverPath' => 'kitap-155.jpg', 'authorIds' => [30]],
            ['id' => 156, 'title' => 'Fahrenheit 451', 'isbn' => '978-605-100-156-6', 'categoryId' => 3, 'coverPath' => 'kitap-156.jpg', 'authorIds' => [31]],
            ['id' => 157, 'title' => 'Mars Yıllıkları', 'isbn' => '978-605-100-157-7', 'categoryId' => 3, 'coverPath' => 'kitap-157.jpg', 'authorIds' => [31]],
            ['id' => 158, 'title' => 'Resimli Adam', 'isbn' => '978-605-100-158-8', 'categoryId' => 3, 'coverPath' => 'kitap-158.jpg', 'authorIds' => [31]],
            ['id' => 159, 'title' => 'Androidler Elektrikli Koyun Düşler mi?', 'isbn' => '978-605-100-159-9', 'categoryId' => 3, 'coverPath' => 'kitap-159.jpg', 'authorIds' => [32]],
            ['id' => 160, 'title' => 'Yüksek Şatodaki Adam', 'isbn' => '978-605-100-160-0', 'categoryId' => 3, 'coverPath' => 'kitap-160.jpg', 'authorIds' => [32]],
            ['id' => 161, 'title' => 'Ubik', 'isbn' => '978-605-100-161-1', 'categoryId' => 3, 'coverPath' => 'kitap-161.jpg', 'authorIds' => [32]],
            ['id' => 162, 'title' => 'Cesur Yeni Dünya', 'isbn' => '978-605-100-162-2', 'categoryId' => 3, 'coverPath' => 'kitap-162.jpg', 'authorIds' => [33]],
            ['id' => 163, 'title' => 'Ada', 'isbn' => '978-605-100-163-3', 'categoryId' => 3, 'coverPath' => 'kitap-163.jpg', 'authorIds' => [33]],
            ['id' => 164, 'title' => 'Zaman Makinesi', 'isbn' => '978-605-100-164-4', 'categoryId' => 3, 'coverPath' => 'kitap-164.jpg', 'authorIds' => [34]],
            ['id' => 165, 'title' => 'Görünmez Adam', 'isbn' => '978-605-100-165-5', 'categoryId' => 3, 'coverPath' => 'kitap-165.jpg', 'authorIds' => [34]],
            ['id' => 166, 'title' => 'Dünyalar Savaşı', 'isbn' => '978-605-100-166-6', 'categoryId' => 3, 'coverPath' => 'kitap-166.jpg', 'authorIds' => [34]],
            ['id' => 167, 'title' => 'Doktor Moreau\'nun Adası', 'isbn' => '978-605-100-167-7', 'categoryId' => 3, 'coverPath' => 'kitap-167.jpg', 'authorIds' => [34]],
            ['id' => 168, 'title' => 'Denizler Altında Yirmi Bin Fersah', 'isbn' => '978-605-100-168-8', 'categoryId' => 3, 'coverPath' => 'kitap-168.jpg', 'authorIds' => [27]],
            ['id' => 169, 'title' => 'Dünyanın Merkezine Yolculuk', 'isbn' => '978-605-100-169-9', 'categoryId' => 3, 'coverPath' => 'kitap-169.jpg', 'authorIds' => [27]],
            ['id' => 170, 'title' => 'Seksen Günde Devri Alem', 'isbn' => '978-605-100-170-0', 'categoryId' => 2, 'coverPath' => 'kitap-170.jpg', 'authorIds' => [27]],
            ['id' => 171, 'title' => 'Temiz Mimari (Clean Architecture)', 'isbn' => '978-605-100-171-1', 'categoryId' => 4, 'coverPath' => 'kitap-171.jpg', 'authorIds' => [7]],
            ['id' => 172, 'title' => 'Temiz Kodlayıcı (The Clean Coder)', 'isbn' => '978-605-100-172-2', 'categoryId' => 4, 'coverPath' => 'kitap-172.jpg', 'authorIds' => [7]],
            ['id' => 173, 'title' => 'Çevik Yazılım Geliştirme İlkeleri', 'isbn' => '978-605-100-173-3', 'categoryId' => 4, 'coverPath' => 'kitap-173.jpg', 'authorIds' => [7]],
            ['id' => 174, 'title' => 'Refactoring: Mevcut Kodun Tasarımını İyileştirme', 'isbn' => '978-605-100-174-4', 'categoryId' => 4, 'coverPath' => 'kitap-174.jpg', 'authorIds' => [35]],
            ['id' => 175, 'title' => 'Kurumsal Uygulama Mimarisi Desenleri', 'isbn' => '978-605-100-175-5', 'categoryId' => 4, 'coverPath' => 'kitap-175.jpg', 'authorIds' => [35]],
            ['id' => 176, 'title' => 'UML Distilled: Nesne Modelleme Rehberi', 'isbn' => '978-605-100-176-6', 'categoryId' => 4, 'coverPath' => 'kitap-176.jpg', 'authorIds' => [35]],
            ['id' => 177, 'title' => 'Tasarım Desenleri (Design Patterns)', 'isbn' => '978-605-100-177-7', 'categoryId' => 4, 'coverPath' => 'kitap-177.jpg', 'authorIds' => [36]],
            ['id' => 178, 'title' => 'Algoritmalara Giriş (Introduction to Algorithms)', 'isbn' => '978-605-100-178-8', 'categoryId' => 4, 'coverPath' => 'kitap-178.jpg', 'authorIds' => [37]],
            ['id' => 179, 'title' => 'Modern İşletim Sistemleri', 'isbn' => '978-605-100-179-9', 'categoryId' => 4, 'coverPath' => 'kitap-179.jpg', 'authorIds' => [38]],
            ['id' => 180, 'title' => 'Bilgisayar Ağları (Computer Networks)', 'isbn' => '978-605-100-180-0', 'categoryId' => 4, 'coverPath' => 'kitap-180.jpg', 'authorIds' => [38]],
            ['id' => 181, 'title' => 'Yapısal Bilgisayar Organizasyonu', 'isbn' => '978-605-100-181-1', 'categoryId' => 4, 'coverPath' => 'kitap-181.jpg', 'authorIds' => [38]],
            ['id' => 182, 'title' => 'Bilgisayar Programlama Sanatı Cilt 1: Temel Algoritmalar', 'isbn' => '978-605-100-182-2', 'categoryId' => 4, 'coverPath' => 'kitap-182.jpg', 'authorIds' => [39]],
            ['id' => 183, 'title' => 'Bilgisayar Programlama Sanatı Cilt 2: Yarı Sayısal Algoritmalar', 'isbn' => '978-605-100-183-3', 'categoryId' => 4, 'coverPath' => 'kitap-183.jpg', 'authorIds' => [39]],
            ['id' => 184, 'title' => 'Bilgisayar Programlama Sanatı Cilt 3: Sıralama ve Arama', 'isbn' => '978-605-100-184-4', 'categoryId' => 4, 'coverPath' => 'kitap-184.jpg', 'authorIds' => [39]],
            ['id' => 185, 'title' => 'Domain-Driven Design: Karmaşık Yazılımlarda Model Odaklı Tasarım', 'isbn' => '978-605-100-185-5', 'categoryId' => 4, 'coverPath' => 'kitap-185.jpg', 'authorIds' => [40]],
            ['id' => 186, 'title' => 'Devlet-i Aliyye 1', 'isbn' => '978-605-100-186-6', 'categoryId' => 5, 'coverPath' => 'kitap-186.jpg', 'authorIds' => [41]],
            ['id' => 187, 'title' => 'Devlet-i Aliyye 2', 'isbn' => '978-605-100-187-7', 'categoryId' => 5, 'coverPath' => 'kitap-187.jpg', 'authorIds' => [41]],
            ['id' => 188, 'title' => 'Osmanlı İmparatorluğu Klasik Çağ', 'isbn' => '978-605-100-188-8', 'categoryId' => 5, 'coverPath' => 'kitap-188.jpg', 'authorIds' => [41]],
            ['id' => 189, 'title' => 'Fatih Sultan Mehmed Han', 'isbn' => '978-605-100-189-9', 'categoryId' => 5, 'coverPath' => 'kitap-189.jpg', 'authorIds' => [41]],
            ['id' => 190, 'title' => 'Türklerin Tarihi 1', 'isbn' => '978-605-100-190-0', 'categoryId' => 5, 'coverPath' => 'kitap-190.jpg', 'authorIds' => [42]],
            ['id' => 191, 'title' => 'Türklerin Tarihi 2', 'isbn' => '978-605-100-191-1', 'categoryId' => 5, 'coverPath' => 'kitap-191.jpg', 'authorIds' => [42]],
            ['id' => 192, 'title' => 'Gazi Mustafa Kemal Atatürk', 'isbn' => '978-605-100-192-2', 'categoryId' => 5, 'coverPath' => 'kitap-192.jpg', 'authorIds' => [42]],
            ['id' => 193, 'title' => 'İmparatorluğun En Uzun Yüzyılı', 'isbn' => '978-605-100-193-3', 'categoryId' => 5, 'coverPath' => 'kitap-193.jpg', 'authorIds' => [42]],
            ['id' => 194, 'title' => 'Devlet', 'isbn' => '978-605-100-194-4', 'categoryId' => 5, 'coverPath' => 'kitap-194.jpg', 'authorIds' => [43]],
            ['id' => 195, 'title' => 'Sokrates\'in Savunması', 'isbn' => '978-605-100-195-5', 'categoryId' => 5, 'coverPath' => 'kitap-195.jpg', 'authorIds' => [43]],
            ['id' => 196, 'title' => 'Şölen', 'isbn' => '978-605-100-196-6', 'categoryId' => 5, 'coverPath' => 'kitap-196.jpg', 'authorIds' => [43]],
            ['id' => 197, 'title' => 'Nikomakhos\'a Etik', 'isbn' => '978-605-100-197-7', 'categoryId' => 5, 'coverPath' => 'kitap-197.jpg', 'authorIds' => [44]],
            ['id' => 198, 'title' => 'Politika', 'isbn' => '978-605-100-198-8', 'categoryId' => 5, 'coverPath' => 'kitap-198.jpg', 'authorIds' => [44]],
            ['id' => 199, 'title' => 'Metafizik', 'isbn' => '978-605-100-199-9', 'categoryId' => 5, 'coverPath' => 'kitap-199.jpg', 'authorIds' => [44]],
            ['id' => 200, 'title' => 'Sapiens: Hayvanlardan Tanrılara', 'isbn' => '978-605-100-200-0', 'categoryId' => 5, 'coverPath' => 'kitap-200.jpg', 'authorIds' => [45]],
        ];

        $copies = [
            ['id' => 1, 'bookId' => 1, 'inventoryCode' => 'K-001', 'status' => 'available'],
            ['id' => 2, 'bookId' => 1, 'inventoryCode' => 'K-002', 'status' => 'available'],
            ['id' => 3, 'bookId' => 2, 'inventoryCode' => 'K-003', 'status' => 'loaned'],
            ['id' => 4, 'bookId' => 3, 'inventoryCode' => 'K-004', 'status' => 'available'],
            ['id' => 5, 'bookId' => 3, 'inventoryCode' => 'K-005', 'status' => 'available'],
            ['id' => 6, 'bookId' => 4, 'inventoryCode' => 'K-006', 'status' => 'loaned'],
            ['id' => 7, 'bookId' => 4, 'inventoryCode' => 'K-007', 'status' => 'available'],
            ['id' => 8, 'bookId' => 5, 'inventoryCode' => 'K-008', 'status' => 'loaned'],
            ['id' => 9, 'bookId' => 6, 'inventoryCode' => 'K-009', 'status' => 'available'],
            ['id' => 10, 'bookId' => 7, 'inventoryCode' => 'K-010', 'status' => 'available'],
            ['id' => 11, 'bookId' => 8, 'inventoryCode' => 'K-011', 'status' => 'available'],
            ['id' => 12, 'bookId' => 9, 'inventoryCode' => 'K-012', 'status' => 'available'],
            ['id' => 13, 'bookId' => 10, 'inventoryCode' => 'K-013', 'status' => 'available'],
            ['id' => 14, 'bookId' => 11, 'inventoryCode' => 'K-014', 'status' => 'available'],
            ['id' => 15, 'bookId' => 12, 'inventoryCode' => 'K-015', 'status' => 'available'],
            ['id' => 16, 'bookId' => 13, 'inventoryCode' => 'K-016', 'status' => 'available'],
            ['id' => 17, 'bookId' => 14, 'inventoryCode' => 'K-017', 'status' => 'available'],
            ['id' => 18, 'bookId' => 15, 'inventoryCode' => 'K-018', 'status' => 'available'],
            ['id' => 19, 'bookId' => 16, 'inventoryCode' => 'K-019', 'status' => 'available'],
            ['id' => 20, 'bookId' => 17, 'inventoryCode' => 'K-020', 'status' => 'available'],
            ['id' => 21, 'bookId' => 18, 'inventoryCode' => 'K-021', 'status' => 'available'],
            ['id' => 22, 'bookId' => 19, 'inventoryCode' => 'K-022', 'status' => 'available'],
            ['id' => 23, 'bookId' => 20, 'inventoryCode' => 'K-023', 'status' => 'available'],
            ['id' => 24, 'bookId' => 21, 'inventoryCode' => 'K-024', 'status' => 'available'],
            ['id' => 25, 'bookId' => 22, 'inventoryCode' => 'K-025', 'status' => 'available'],
            ['id' => 26, 'bookId' => 23, 'inventoryCode' => 'K-026', 'status' => 'available'],
            ['id' => 27, 'bookId' => 24, 'inventoryCode' => 'K-027', 'status' => 'available'],
            ['id' => 28, 'bookId' => 25, 'inventoryCode' => 'K-028', 'status' => 'available'],
            ['id' => 29, 'bookId' => 26, 'inventoryCode' => 'K-029', 'status' => 'available'],
            ['id' => 30, 'bookId' => 27, 'inventoryCode' => 'K-030', 'status' => 'available'],
            ['id' => 31, 'bookId' => 28, 'inventoryCode' => 'K-031', 'status' => 'available'],
            ['id' => 32, 'bookId' => 29, 'inventoryCode' => 'K-032', 'status' => 'available'],
            ['id' => 33, 'bookId' => 30, 'inventoryCode' => 'K-033', 'status' => 'available'],
            ['id' => 34, 'bookId' => 31, 'inventoryCode' => 'K-034', 'status' => 'available'],
            ['id' => 35, 'bookId' => 32, 'inventoryCode' => 'K-035', 'status' => 'available'],
            ['id' => 36, 'bookId' => 33, 'inventoryCode' => 'K-036', 'status' => 'available'],
            ['id' => 37, 'bookId' => 34, 'inventoryCode' => 'K-037', 'status' => 'available'],
            ['id' => 38, 'bookId' => 35, 'inventoryCode' => 'K-038', 'status' => 'available'],
            ['id' => 39, 'bookId' => 36, 'inventoryCode' => 'K-039', 'status' => 'available'],
            ['id' => 40, 'bookId' => 37, 'inventoryCode' => 'K-040', 'status' => 'available'],
            ['id' => 41, 'bookId' => 38, 'inventoryCode' => 'K-041', 'status' => 'available'],
            ['id' => 42, 'bookId' => 39, 'inventoryCode' => 'K-042', 'status' => 'available'],
            ['id' => 43, 'bookId' => 40, 'inventoryCode' => 'K-043', 'status' => 'available'],
            ['id' => 44, 'bookId' => 41, 'inventoryCode' => 'K-044', 'status' => 'available'],
            ['id' => 45, 'bookId' => 42, 'inventoryCode' => 'K-045', 'status' => 'available'],
            ['id' => 46, 'bookId' => 43, 'inventoryCode' => 'K-046', 'status' => 'available'],
            ['id' => 47, 'bookId' => 44, 'inventoryCode' => 'K-047', 'status' => 'available'],
            ['id' => 48, 'bookId' => 45, 'inventoryCode' => 'K-048', 'status' => 'available'],
            ['id' => 49, 'bookId' => 46, 'inventoryCode' => 'K-049', 'status' => 'available'],
            ['id' => 50, 'bookId' => 47, 'inventoryCode' => 'K-050', 'status' => 'available'],
            ['id' => 51, 'bookId' => 48, 'inventoryCode' => 'K-051', 'status' => 'available'],
            ['id' => 52, 'bookId' => 49, 'inventoryCode' => 'K-052', 'status' => 'available'],
            ['id' => 53, 'bookId' => 50, 'inventoryCode' => 'K-053', 'status' => 'available'],
            ['id' => 54, 'bookId' => 51, 'inventoryCode' => 'K-054', 'status' => 'available'],
            ['id' => 55, 'bookId' => 52, 'inventoryCode' => 'K-055', 'status' => 'available'],
            ['id' => 56, 'bookId' => 53, 'inventoryCode' => 'K-056', 'status' => 'available'],
            ['id' => 57, 'bookId' => 54, 'inventoryCode' => 'K-057', 'status' => 'available'],
            ['id' => 58, 'bookId' => 55, 'inventoryCode' => 'K-058', 'status' => 'available'],
            ['id' => 59, 'bookId' => 56, 'inventoryCode' => 'K-059', 'status' => 'available'],
            ['id' => 60, 'bookId' => 57, 'inventoryCode' => 'K-060', 'status' => 'available'],
            ['id' => 61, 'bookId' => 58, 'inventoryCode' => 'K-061', 'status' => 'available'],
            ['id' => 62, 'bookId' => 59, 'inventoryCode' => 'K-062', 'status' => 'available'],
            ['id' => 63, 'bookId' => 60, 'inventoryCode' => 'K-063', 'status' => 'available'],
            ['id' => 64, 'bookId' => 61, 'inventoryCode' => 'K-064', 'status' => 'available'],
            ['id' => 65, 'bookId' => 62, 'inventoryCode' => 'K-065', 'status' => 'available'],
            ['id' => 66, 'bookId' => 63, 'inventoryCode' => 'K-066', 'status' => 'available'],
            ['id' => 67, 'bookId' => 64, 'inventoryCode' => 'K-067', 'status' => 'available'],
            ['id' => 68, 'bookId' => 65, 'inventoryCode' => 'K-068', 'status' => 'available'],
            ['id' => 69, 'bookId' => 66, 'inventoryCode' => 'K-069', 'status' => 'available'],
            ['id' => 70, 'bookId' => 67, 'inventoryCode' => 'K-070', 'status' => 'available'],
            ['id' => 71, 'bookId' => 68, 'inventoryCode' => 'K-071', 'status' => 'available'],
            ['id' => 72, 'bookId' => 69, 'inventoryCode' => 'K-072', 'status' => 'available'],
            ['id' => 73, 'bookId' => 70, 'inventoryCode' => 'K-073', 'status' => 'available'],
            ['id' => 74, 'bookId' => 71, 'inventoryCode' => 'K-074', 'status' => 'available'],
            ['id' => 75, 'bookId' => 72, 'inventoryCode' => 'K-075', 'status' => 'available'],
            ['id' => 76, 'bookId' => 73, 'inventoryCode' => 'K-076', 'status' => 'available'],
            ['id' => 77, 'bookId' => 74, 'inventoryCode' => 'K-077', 'status' => 'available'],
            ['id' => 78, 'bookId' => 75, 'inventoryCode' => 'K-078', 'status' => 'available'],
            ['id' => 79, 'bookId' => 76, 'inventoryCode' => 'K-079', 'status' => 'available'],
            ['id' => 80, 'bookId' => 77, 'inventoryCode' => 'K-080', 'status' => 'available'],
            ['id' => 81, 'bookId' => 78, 'inventoryCode' => 'K-081', 'status' => 'available'],
            ['id' => 82, 'bookId' => 79, 'inventoryCode' => 'K-082', 'status' => 'available'],
            ['id' => 83, 'bookId' => 80, 'inventoryCode' => 'K-083', 'status' => 'available'],
            ['id' => 84, 'bookId' => 81, 'inventoryCode' => 'K-084', 'status' => 'available'],
            ['id' => 85, 'bookId' => 82, 'inventoryCode' => 'K-085', 'status' => 'available'],
            ['id' => 86, 'bookId' => 83, 'inventoryCode' => 'K-086', 'status' => 'available'],
            ['id' => 87, 'bookId' => 84, 'inventoryCode' => 'K-087', 'status' => 'available'],
            ['id' => 88, 'bookId' => 85, 'inventoryCode' => 'K-088', 'status' => 'available'],
            ['id' => 89, 'bookId' => 86, 'inventoryCode' => 'K-089', 'status' => 'available'],
            ['id' => 90, 'bookId' => 87, 'inventoryCode' => 'K-090', 'status' => 'available'],
            ['id' => 91, 'bookId' => 88, 'inventoryCode' => 'K-091', 'status' => 'available'],
            ['id' => 92, 'bookId' => 89, 'inventoryCode' => 'K-092', 'status' => 'available'],
            ['id' => 93, 'bookId' => 90, 'inventoryCode' => 'K-093', 'status' => 'available'],
            ['id' => 94, 'bookId' => 91, 'inventoryCode' => 'K-094', 'status' => 'available'],
            ['id' => 95, 'bookId' => 92, 'inventoryCode' => 'K-095', 'status' => 'available'],
            ['id' => 96, 'bookId' => 93, 'inventoryCode' => 'K-096', 'status' => 'available'],
            ['id' => 97, 'bookId' => 94, 'inventoryCode' => 'K-097', 'status' => 'available'],
            ['id' => 98, 'bookId' => 95, 'inventoryCode' => 'K-098', 'status' => 'available'],
            ['id' => 99, 'bookId' => 96, 'inventoryCode' => 'K-099', 'status' => 'available'],
            ['id' => 100, 'bookId' => 97, 'inventoryCode' => 'K-100', 'status' => 'available'],
            ['id' => 101, 'bookId' => 98, 'inventoryCode' => 'K-101', 'status' => 'available'],
            ['id' => 102, 'bookId' => 99, 'inventoryCode' => 'K-102', 'status' => 'available'],
            ['id' => 103, 'bookId' => 100, 'inventoryCode' => 'K-103', 'status' => 'available'],
            ['id' => 104, 'bookId' => 101, 'inventoryCode' => 'K-104', 'status' => 'available'],
            ['id' => 105, 'bookId' => 102, 'inventoryCode' => 'K-105', 'status' => 'available'],
            ['id' => 106, 'bookId' => 103, 'inventoryCode' => 'K-106', 'status' => 'available'],
            ['id' => 107, 'bookId' => 104, 'inventoryCode' => 'K-107', 'status' => 'available'],
            ['id' => 108, 'bookId' => 105, 'inventoryCode' => 'K-108', 'status' => 'available'],
            ['id' => 109, 'bookId' => 106, 'inventoryCode' => 'K-109', 'status' => 'available'],
            ['id' => 110, 'bookId' => 107, 'inventoryCode' => 'K-110', 'status' => 'available'],
            ['id' => 111, 'bookId' => 108, 'inventoryCode' => 'K-111', 'status' => 'available'],
            ['id' => 112, 'bookId' => 109, 'inventoryCode' => 'K-112', 'status' => 'available'],
            ['id' => 113, 'bookId' => 110, 'inventoryCode' => 'K-113', 'status' => 'available'],
            ['id' => 114, 'bookId' => 111, 'inventoryCode' => 'K-114', 'status' => 'available'],
            ['id' => 115, 'bookId' => 112, 'inventoryCode' => 'K-115', 'status' => 'available'],
            ['id' => 116, 'bookId' => 113, 'inventoryCode' => 'K-116', 'status' => 'available'],
            ['id' => 117, 'bookId' => 114, 'inventoryCode' => 'K-117', 'status' => 'available'],
            ['id' => 118, 'bookId' => 115, 'inventoryCode' => 'K-118', 'status' => 'available'],
            ['id' => 119, 'bookId' => 116, 'inventoryCode' => 'K-119', 'status' => 'available'],
            ['id' => 120, 'bookId' => 117, 'inventoryCode' => 'K-120', 'status' => 'available'],
            ['id' => 121, 'bookId' => 118, 'inventoryCode' => 'K-121', 'status' => 'available'],
            ['id' => 122, 'bookId' => 119, 'inventoryCode' => 'K-122', 'status' => 'available'],
            ['id' => 123, 'bookId' => 120, 'inventoryCode' => 'K-123', 'status' => 'available'],
            ['id' => 124, 'bookId' => 121, 'inventoryCode' => 'K-124', 'status' => 'available'],
            ['id' => 125, 'bookId' => 122, 'inventoryCode' => 'K-125', 'status' => 'available'],
            ['id' => 126, 'bookId' => 123, 'inventoryCode' => 'K-126', 'status' => 'available'],
            ['id' => 127, 'bookId' => 124, 'inventoryCode' => 'K-127', 'status' => 'available'],
            ['id' => 128, 'bookId' => 125, 'inventoryCode' => 'K-128', 'status' => 'available'],
            ['id' => 129, 'bookId' => 126, 'inventoryCode' => 'K-129', 'status' => 'available'],
            ['id' => 130, 'bookId' => 127, 'inventoryCode' => 'K-130', 'status' => 'available'],
            ['id' => 131, 'bookId' => 128, 'inventoryCode' => 'K-131', 'status' => 'available'],
            ['id' => 132, 'bookId' => 129, 'inventoryCode' => 'K-132', 'status' => 'available'],
            ['id' => 133, 'bookId' => 130, 'inventoryCode' => 'K-133', 'status' => 'available'],
            ['id' => 134, 'bookId' => 131, 'inventoryCode' => 'K-134', 'status' => 'available'],
            ['id' => 135, 'bookId' => 132, 'inventoryCode' => 'K-135', 'status' => 'available'],
            ['id' => 136, 'bookId' => 133, 'inventoryCode' => 'K-136', 'status' => 'available'],
            ['id' => 137, 'bookId' => 134, 'inventoryCode' => 'K-137', 'status' => 'available'],
            ['id' => 138, 'bookId' => 135, 'inventoryCode' => 'K-138', 'status' => 'available'],
            ['id' => 139, 'bookId' => 136, 'inventoryCode' => 'K-139', 'status' => 'available'],
            ['id' => 140, 'bookId' => 137, 'inventoryCode' => 'K-140', 'status' => 'available'],
            ['id' => 141, 'bookId' => 138, 'inventoryCode' => 'K-141', 'status' => 'available'],
            ['id' => 142, 'bookId' => 139, 'inventoryCode' => 'K-142', 'status' => 'available'],
            ['id' => 143, 'bookId' => 140, 'inventoryCode' => 'K-143', 'status' => 'available'],
            ['id' => 144, 'bookId' => 141, 'inventoryCode' => 'K-144', 'status' => 'available'],
            ['id' => 145, 'bookId' => 142, 'inventoryCode' => 'K-145', 'status' => 'available'],
            ['id' => 146, 'bookId' => 143, 'inventoryCode' => 'K-146', 'status' => 'available'],
            ['id' => 147, 'bookId' => 144, 'inventoryCode' => 'K-147', 'status' => 'available'],
            ['id' => 148, 'bookId' => 145, 'inventoryCode' => 'K-148', 'status' => 'available'],
            ['id' => 149, 'bookId' => 146, 'inventoryCode' => 'K-149', 'status' => 'available'],
            ['id' => 150, 'bookId' => 147, 'inventoryCode' => 'K-150', 'status' => 'available'],
            ['id' => 151, 'bookId' => 148, 'inventoryCode' => 'K-151', 'status' => 'available'],
            ['id' => 152, 'bookId' => 149, 'inventoryCode' => 'K-152', 'status' => 'available'],
            ['id' => 153, 'bookId' => 150, 'inventoryCode' => 'K-153', 'status' => 'available'],
            ['id' => 154, 'bookId' => 151, 'inventoryCode' => 'K-154', 'status' => 'available'],
            ['id' => 155, 'bookId' => 152, 'inventoryCode' => 'K-155', 'status' => 'available'],
            ['id' => 156, 'bookId' => 153, 'inventoryCode' => 'K-156', 'status' => 'available'],
            ['id' => 157, 'bookId' => 154, 'inventoryCode' => 'K-157', 'status' => 'available'],
            ['id' => 158, 'bookId' => 155, 'inventoryCode' => 'K-158', 'status' => 'available'],
            ['id' => 159, 'bookId' => 156, 'inventoryCode' => 'K-159', 'status' => 'available'],
            ['id' => 160, 'bookId' => 157, 'inventoryCode' => 'K-160', 'status' => 'available'],
            ['id' => 161, 'bookId' => 158, 'inventoryCode' => 'K-161', 'status' => 'available'],
            ['id' => 162, 'bookId' => 159, 'inventoryCode' => 'K-162', 'status' => 'available'],
            ['id' => 163, 'bookId' => 160, 'inventoryCode' => 'K-163', 'status' => 'available'],
            ['id' => 164, 'bookId' => 161, 'inventoryCode' => 'K-164', 'status' => 'available'],
            ['id' => 165, 'bookId' => 162, 'inventoryCode' => 'K-165', 'status' => 'available'],
            ['id' => 166, 'bookId' => 163, 'inventoryCode' => 'K-166', 'status' => 'available'],
            ['id' => 167, 'bookId' => 164, 'inventoryCode' => 'K-167', 'status' => 'available'],
            ['id' => 168, 'bookId' => 165, 'inventoryCode' => 'K-168', 'status' => 'available'],
            ['id' => 169, 'bookId' => 166, 'inventoryCode' => 'K-169', 'status' => 'available'],
            ['id' => 170, 'bookId' => 167, 'inventoryCode' => 'K-170', 'status' => 'available'],
            ['id' => 171, 'bookId' => 168, 'inventoryCode' => 'K-171', 'status' => 'available'],
            ['id' => 172, 'bookId' => 169, 'inventoryCode' => 'K-172', 'status' => 'available'],
            ['id' => 173, 'bookId' => 170, 'inventoryCode' => 'K-173', 'status' => 'available'],
            ['id' => 174, 'bookId' => 171, 'inventoryCode' => 'K-174', 'status' => 'available'],
            ['id' => 175, 'bookId' => 172, 'inventoryCode' => 'K-175', 'status' => 'available'],
            ['id' => 176, 'bookId' => 173, 'inventoryCode' => 'K-176', 'status' => 'available'],
            ['id' => 177, 'bookId' => 174, 'inventoryCode' => 'K-177', 'status' => 'available'],
            ['id' => 178, 'bookId' => 175, 'inventoryCode' => 'K-178', 'status' => 'available'],
            ['id' => 179, 'bookId' => 176, 'inventoryCode' => 'K-179', 'status' => 'available'],
            ['id' => 180, 'bookId' => 177, 'inventoryCode' => 'K-180', 'status' => 'available'],
            ['id' => 181, 'bookId' => 178, 'inventoryCode' => 'K-181', 'status' => 'available'],
            ['id' => 182, 'bookId' => 179, 'inventoryCode' => 'K-182', 'status' => 'available'],
            ['id' => 183, 'bookId' => 180, 'inventoryCode' => 'K-183', 'status' => 'available'],
            ['id' => 184, 'bookId' => 181, 'inventoryCode' => 'K-184', 'status' => 'available'],
            ['id' => 185, 'bookId' => 182, 'inventoryCode' => 'K-185', 'status' => 'available'],
            ['id' => 186, 'bookId' => 183, 'inventoryCode' => 'K-186', 'status' => 'available'],
            ['id' => 187, 'bookId' => 184, 'inventoryCode' => 'K-187', 'status' => 'available'],
            ['id' => 188, 'bookId' => 185, 'inventoryCode' => 'K-188', 'status' => 'available'],
            ['id' => 189, 'bookId' => 186, 'inventoryCode' => 'K-189', 'status' => 'available'],
            ['id' => 190, 'bookId' => 187, 'inventoryCode' => 'K-190', 'status' => 'available'],
            ['id' => 191, 'bookId' => 188, 'inventoryCode' => 'K-191', 'status' => 'available'],
            ['id' => 192, 'bookId' => 189, 'inventoryCode' => 'K-192', 'status' => 'available'],
            ['id' => 193, 'bookId' => 190, 'inventoryCode' => 'K-193', 'status' => 'available'],
            ['id' => 194, 'bookId' => 191, 'inventoryCode' => 'K-194', 'status' => 'available'],
            ['id' => 195, 'bookId' => 192, 'inventoryCode' => 'K-195', 'status' => 'available'],
            ['id' => 196, 'bookId' => 193, 'inventoryCode' => 'K-196', 'status' => 'available'],
            ['id' => 197, 'bookId' => 194, 'inventoryCode' => 'K-197', 'status' => 'available'],
            ['id' => 198, 'bookId' => 195, 'inventoryCode' => 'K-198', 'status' => 'available'],
            ['id' => 199, 'bookId' => 196, 'inventoryCode' => 'K-199', 'status' => 'available'],
            ['id' => 200, 'bookId' => 197, 'inventoryCode' => 'K-200', 'status' => 'available'],
            ['id' => 201, 'bookId' => 198, 'inventoryCode' => 'K-201', 'status' => 'available'],
            ['id' => 202, 'bookId' => 199, 'inventoryCode' => 'K-202', 'status' => 'available'],
            ['id' => 203, 'bookId' => 200, 'inventoryCode' => 'K-203', 'status' => 'available'],
        ];

        $now = new \DateTimeImmutable();

        $loans = [
            [
                'id' => 1,
                'userId' => 2,
                'copyId' => 1,
                'borrowedAt' => $now->modify('-45 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-31 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-33 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 2,
                'userId' => 2,
                'copyId' => 4,
                'borrowedAt' => $now->modify('-30 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-16 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-18 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 3,
                'userId' => 2,
                'copyId' => 7,
                'borrowedAt' => $now->modify('-25 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-11 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-12 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 4,
                'userId' => 3,
                'copyId' => 2,
                'borrowedAt' => $now->modify('-40 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-26 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-28 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 5,
                'userId' => 3,
                'copyId' => 5,
                'borrowedAt' => $now->modify('-28 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-14 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-15 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 6,
                'userId' => 3,
                'copyId' => 7,
                'borrowedAt' => $now->modify('-20 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-6 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-7 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 7,
                'userId' => 4,
                'copyId' => 1,
                'borrowedAt' => $now->modify('-35 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-21 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-22 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 8,
                'userId' => 4,
                'copyId' => 4,
                'borrowedAt' => $now->modify('-20 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-6 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-8 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 9,
                'userId' => 1,
                'copyId' => 9,
                'borrowedAt' => $now->modify('-30 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-16 days')->format('Y-m-d H:i:s'),
                'returnedAt' => $now->modify('-12 days')->format('Y-m-d H:i:s'),
                'renewalCount' => 0,
            ],
            [
                'id' => 10,
                'userId' => 1,
                'copyId' => 3,
                'borrowedAt' => $now->modify('-5 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('+9 days')->format('Y-m-d H:i:s'),
                'returnedAt' => null,
                'renewalCount' => 0,
            ],
            [
                'id' => 11,
                'userId' => 1,
                'copyId' => 6,
                'borrowedAt' => $now->modify('-25 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('-5 days')->format('Y-m-d H:i:s'),
                'returnedAt' => null,
                'renewalCount' => 1,
            ],
            [
                'id' => 12,
                'userId' => 2,
                'copyId' => 8,
                'borrowedAt' => $now->modify('-10 days')->format('Y-m-d H:i:s'),
                'dueAt' => $now->modify('+4 days')->format('Y-m-d H:i:s'),
                'returnedAt' => null,
                'renewalCount' => 0,
            ],
        ];

        $reservations = [
            [
                'id' => 1,
                'userId' => 2,
                'bookId' => 2,
                'allocatedCopyId' => null,
                'createdAt' => $now->modify('-3 days')->format('Y-m-d H:i:s'),
                'allocatedAt' => null,
                'expiresAt' => null,
                'status' => 'waiting',
            ],
            [
                'id' => 2,
                'userId' => 3,
                'bookId' => 2,
                'allocatedCopyId' => null,
                'createdAt' => $now->modify('-2 days')->format('Y-m-d H:i:s'),
                'allocatedAt' => null,
                'expiresAt' => null,
                'status' => 'waiting',
            ],
            [
                'id' => 3,
                'userId' => 1,
                'bookId' => 5,
                'allocatedCopyId' => null,
                'createdAt' => $now->modify('-1 day')->format('Y-m-d H:i:s'),
                'allocatedAt' => null,
                'expiresAt' => null,
                'status' => 'waiting',
            ],
        ];

        $fines = [
            [
                'id' => 1,
                'loanId' => 9,
                'amountInKurus' => 2000,
                'calculatedAt' => $now->modify('-12 days')->format('Y-m-d H:i:s'),
            ],
        ];

        $this->write('users', $users);
        $this->write('categories', $categories);
        $this->write('authors', $authors);
        $this->write('books', $books);
        $this->write('copies', $copies);
        $this->write('loans', $loans);
        $this->write('reservations', $reservations);
        $this->write('fines', $fines);
        $this->write('payments', []);
        $this->write('notifications', []);
        $this->write('audit_logs', [
            [
                'id' => 1,
                'actorId' => 6,
                'actorName' => 'Sistem Yöneticisi',
                'action' => 'SEED_DATA',
                'details' => 'Sistem başlangıç JSON verileri oluşturuldu.',
                'createdAt' => $now->format('Y-m-d H:i:s'),
            ],
        ]);
        $this->readSettings();
    }
}
