<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class HolidayService
{
    protected ?array $customHolidaysMemory = null;

    // Cek apakah tanggal merupakan hari akhir pekan (Sabtu atau Minggu)
    public function isWeekend(Carbon|string $date): bool
    {
        return Carbon::parse($date)->isWeekend();
    }

    // Ambil daftar hari libur nasional tahun tertentu dari API/cache + penyesuaian Admin real-time
    public function getYearHolidays(int $year): array
    {
        $holidays = Cache::remember("national_holidays_base_v4_{$year}", now()->addDays(30), function () use ($year) {
            $base = [];

            // 1. Coba DayOff API Indonesia (SKB 3 Menteri)
            try {
                $response = Http::timeout(3)->get("https://dayoffapi.my.id/api?year={$year}");
                if ($response->successful() && is_array($response->json())) {
                    foreach ($response->json() as $item) {
                        if (!empty($item['tanggal']) && !empty($item['keterangan'])) {
                            $base[$item['tanggal']] = [
                                'name' => $item['keterangan'],
                                'is_cuti' => !empty($item['is_cuti']),
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Lanjut ke provider berikutnya
            }

            // 2. Jika DayOff API kosong, coba Nager.Date API
            if (empty($base)) {
                try {
                    $response = Http::timeout(3)->get("https://date.nager.at/api/v3/PublicHolidays/{$year}/ID");
                    if ($response->successful() && is_array($response->json())) {
                        foreach ($response->json() as $item) {
                            if (!empty($item['date']) && (!empty($item['localName']) || !empty($item['name']))) {
                                $base[$item['date']] = [
                                    'name' => $item['localName'] ?? $item['name'],
                                    'is_cuti' => false,
                                ];
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    // Gunakan fallback lokal
                }
            }

            // 3. Jika API eksternal belum memuat data, gunakan fallback database mandiri
            if (empty($base)) {
                $base = $this->getFallbackYearHolidays($year);
            }

            // 4. Pastikan jadwal cuti bersama resmi SKB 3 Menteri selalu tergabung
            $cutiBersamaList = $this->getOfficialCutiBersama($year);
            foreach ($cutiBersamaList as $date => $name) {
                if (!isset($base[$date]) || empty($base[$date]['is_cuti'])) {
                    $base[$date] = [
                        'name' => $name,
                        'is_cuti' => true,
                    ];
                }
            }

            return $base;
        });

        // 5. Gabungkan penyesuaian khusus Admin secara real-time di luar cache 30 hari
        $customHolidays = $this->getCustomHolidays();
        foreach ($customHolidays as $date => $custom) {
            $dateYear = (int) substr($date, 0, 4);
            if ($dateYear === $year) {
                if (!empty($custom['is_deleted'])) {
                    unset($holidays[$date]);
                } else {
                    $holidays[$date] = [
                        'name' => $custom['name'],
                        'is_cuti' => !empty($custom['is_cuti']),
                        'is_custom' => true,
                    ];
                }
            }
        }

        ksort($holidays);
        return $holidays;
    }

    /**
     * Ambil data penyesuaian hari libur yang disimpan oleh Admin (selalu sinkron lintas container via DB Cache Supabase)
     */
    public function getCustomHolidays(): array
    {
        if ($this->customHolidaysMemory !== null) {
            return $this->customHolidaysMemory;
        }

        $cacheKey = 'workleave_custom_holidays_v1';

        // 1. Prioritaskan store database (tabel cache di Supabase) agar selalu persisten di Vercel meski CACHE_STORE=array
        try {
            $cached = Cache::store('database')->get($cacheKey);
            if (is_array($cached)) {
                return $this->customHolidaysMemory = $cached;
            }
        } catch (\Throwable $e) {
            // Lanjut ke cache default / file lokal
        }

        try {
            $cachedDefault = Cache::get($cacheKey);
            if (is_array($cachedDefault)) {
                return $this->customHolidaysMemory = $cachedDefault;
            }
        } catch (\Throwable $e) {
        }

        // 2. Fallback ke file JSON lokal
        $filePath = storage_path('app/custom_holidays.json');
        if (!file_exists($filePath)) {
            return $this->customHolidaysMemory = [];
        }

        try {
            $content = file_get_contents($filePath);
            $data = json_decode($content, true);
            $result = is_array($data) ? $data : [];

            try {
                Cache::store('database')->forever($cacheKey, $result);
            } catch (\Throwable $e) {
            }

            return $this->customHolidaysMemory = $result;
        } catch (\Throwable $e) {
            return $this->customHolidaysMemory = [];
        }
    }

    /**
     * Simpan penyesuaian hari libur / cuti bersama oleh Admin
     */
    public function saveCustomHoliday(string $date, string $name, bool $isCuti): bool
    {
        $this->customHolidaysMemory = null;
        $holidays = $this->getCustomHolidays();

        $holidays[$date] = [
            'name' => $name,
            'is_cuti' => $isCuti,
            'is_deleted' => false,
            'updated_at' => now()->toIso8601String(),
        ];

        $savedToDb = false;
        try {
            Cache::store('database')->forever('workleave_custom_holidays_v1', $holidays);
            $savedToDb = true;
        } catch (\Throwable $e) {
        }

        $savedToCache = false;
        try {
            Cache::forever('workleave_custom_holidays_v1', $holidays);
            $savedToCache = true;
        } catch (\Throwable $e) {
        }

        $savedToFile = false;
        try {
            $filePath = storage_path('app/custom_holidays.json');
            if (!is_dir(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            $savedToFile = file_put_contents($filePath, json_encode($holidays, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
        } catch (\Throwable $e) {
        }

        $this->customHolidaysMemory = $holidays;
        $year = (int) substr($date, 0, 4);
        Cache::forget("national_holidays_v3_{$year}");
        Cache::forget("national_holidays_base_v4_{$year}");

        return $savedToDb || $savedToCache || $savedToFile;
    }

    /**
     * Hapus penyesuaian hari libur (atau kembalikan menjadi hari kerja normal)
     */
    public function deleteCustomHoliday(string $date, bool $markAsWorkday = true): bool
    {
        $this->customHolidaysMemory = null;
        $holidays = $this->getCustomHolidays();

        if ($markAsWorkday) {
            $holidays[$date] = [
                'name' => 'Hari Kerja Normal',
                'is_cuti' => false,
                'is_deleted' => true,
                'updated_at' => now()->toIso8601String(),
            ];
        } else {
            unset($holidays[$date]);
        }

        $savedToDb = false;
        try {
            Cache::store('database')->forever('workleave_custom_holidays_v1', $holidays);
            $savedToDb = true;
        } catch (\Throwable $e) {
        }

        $savedToCache = false;
        try {
            Cache::forever('workleave_custom_holidays_v1', $holidays);
            $savedToCache = true;
        } catch (\Throwable $e) {
        }

        $savedToFile = false;
        try {
            $filePath = storage_path('app/custom_holidays.json');
            if (!is_dir(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            $savedToFile = file_put_contents($filePath, json_encode($holidays, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
        } catch (\Throwable $e) {
        }

        $this->customHolidaysMemory = $holidays;
        $year = (int) substr($date, 0, 4);
        Cache::forget("national_holidays_v3_{$year}");
        Cache::forget("national_holidays_base_v4_{$year}");

        return $savedToDb || $savedToCache || $savedToFile;
    }

    // Cek apakah tanggal merupakan hari libur nasional Indonesia
    public function isNationalHoliday(Carbon|string $date): bool
    {
        return $this->getHolidayName($date) !== null;
    }

    // Ambil nama hari libur nasional Indonesia (memprioritaskan penyesuaian Admin)
    public function getHolidayName(Carbon|string $date): ?string
    {
        $cDate = Carbon::parse($date);
        $dateStr = $cDate->toDateString();
        $year = (int) $cDate->format('Y');

        // Prioritaskan data penyesuaian Admin langsung (tambah, edit, maupun hapus)
        $customHolidays = $this->getCustomHolidays();
        if (isset($customHolidays[$dateStr])) {
            if (!empty($customHolidays[$dateStr]['is_deleted'])) {
                return null;
            }
            if (!empty($customHolidays[$dateStr]['name'])) {
                return $customHolidays[$dateStr]['name'];
            }
        }

        // 1. Cek dari API hari libur (DayOff / Nager.Date via Cache)
        $apiHolidays = $this->getYearHolidays($year);
        if (isset($apiHolidays[$dateStr])) {
            $item = $apiHolidays[$dateStr];
            return is_array($item) ? ($item['name'] ?? null) : $item;
        }

        // 2. Jika library Spatie Holidays terpasang
        if (class_exists(\Spatie\Holidays\Holidays::class)) {
            try {
                $name = \Spatie\Holidays\Holidays::for('id')->getName($cDate);
                if ($name) {
                    return $name;
                }
            } catch (\Throwable $e) {
                // Lanjut ke fallback internal
            }
        }

        // 3. Fallback mandiri database lokal jika offline
        return $this->getFallbackHolidayName($cDate);
    }

    // Cek apakah hari kerja aktif (Senin-Jumat dan bukan tanggal merah nasional)
    public function isWorkingDay(Carbon|string $date): bool
    {
        $cDate = Carbon::parse($date);

        if ($this->isWeekend($cDate)) {
            return false;
        }

        if ($this->isNationalHoliday($cDate)) {
            return false;
        }

        return true;
    }

    // Hitung kalkulasi pemotongan kuota cuti antara dua tanggal (melewati akhir pekan & hari libur untuk cuti tahunan)
    public function calculateDays(Carbon|string $startDate, Carbon|string $endDate, string $leaveTypeCode = 'ANNUAL'): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start)) {
            return [
                'total_calendar_days' => 0,
                'deducted_days' => 0,
                'working_days' => 0,
                'weekend_days' => 0,
                'holiday_days' => 0,
                'holidays' => [],
                'details' => [],
            ];
        }

        $period = CarbonPeriod::create($start, $end);
        $totalCalendarDays = 0;
        $workingDays = 0;
        $weekendDays = 0;
        $holidayDays = 0;
        $holidaysFound = [];
        $details = [];

        $typeUpper = strtoupper($leaveTypeCode);
        // Cuti tahunan hanya hari kerja, sakit dan bersalin hitung kalender
        $isWorkDaysOnly = ($typeUpper === 'ANNUAL');
        $isCalendarDays = in_array($typeUpper, ['SICK', 'MATERNITY']);

        // Ketentuan batas kuota
        $maxQuota = match ($typeUpper) {
            'ANNUAL' => 12,
            'SICK' => 7,
            'MATERNITY' => 90,
            default => null,
        };

        foreach ($period as $date) {
            $totalCalendarDays++;
            $dateStr = $date->toDateString();
            $dayName = $this->translateDayName($date->format('l'));
            $isWeekend = $this->isWeekend($date);
            $holidayName = $this->getHolidayName($date);
            $isHoliday = $holidayName !== null;

            if ($isHoliday && !in_array($holidayName, array_column($holidaysFound, 'name'))) {
                $holidaysFound[] = [
                    'date' => $dateStr,
                    'name' => $holidayName,
                ];
            }

            if ($isWeekend) {
                $weekendDays++;
                $note = 'Akhir Pekan (' . $dayName . ')';
                $isCounted = $isCalendarDays;
            } elseif ($isHoliday) {
                $holidayDays++;
                $note = 'Libur Nasional: ' . $holidayName;
                $isCounted = $isCalendarDays;
            } else {
                $workingDays++;
                $note = 'Hari Kerja Efektif';
                $isCounted = true;
            }

            $details[] = [
                'date' => $dateStr,
                'day_name' => $dayName,
                'is_weekend' => $isWeekend,
                'is_holiday' => $isHoliday,
                'holiday_name' => $holidayName,
                'is_counted' => $isCounted,
                'note' => $note,
            ];
        }

        // Cuti sakit dan bersalin hitung penuh
        $deductedDays = $isCalendarDays ? $totalCalendarDays : $workingDays;

        return [
            'total_calendar_days' => $totalCalendarDays,
            'deducted_days' => $deductedDays,
            'working_days' => $workingDays,
            'weekend_days' => $weekendDays,
            'holiday_days' => $holidayDays,
            'holidays' => $holidaysFound,
            'details' => $details,
            'max_quota' => $maxQuota,
            'is_work_days_only' => $isWorkDaysOnly,
            'is_calendar_days' => $isCalendarDays,
            'is_exceeding_max_quota' => ($maxQuota !== null && $deductedDays > $maxQuota),
        ];
    }

    // Terjemahkan nama hari ke Bahasa Indonesia
    protected function translateDayName(string $dayName): string
    {
        return match ($dayName) {
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
            default => $dayName,
        };
    }

    // Fallback database hari libur nasional Indonesia (life-time)
    protected function getFallbackHolidayName(Carbon $date): ?string
    {
        $mDate = $date->format('m-d');
        $fullDate = $date->format('Y-m-d');

        // Hari Libur Nasional Tanggal Tetap di Indonesia
        $fixedHolidays = [
            '01-01' => 'Tahun Baru Masehi',
            '05-01' => 'Hari Buruh Internasional',
            '06-01' => 'Hari Lahir Pancasila',
            '08-17' => 'Hari Kemerdekaan Republik Indonesia',
            '12-25' => 'Hari Raya Natal',
        ];

        if (isset($fixedHolidays[$mDate])) {
            return $fixedHolidays[$mDate];
        }

        // 1. Hari Libur Kristiani berbasis Algoritma Astronomis Computus (Meeus/Butcher)
        // Terhitung otomatis & presisi untuk tahun berapapun (Google Calendar Engine)
        $year = (int) $date->format('Y');
        $easter = $this->calculateEasterDate($year);
        if ($easter) {
            $goodFriday = $easter->copy()->subDays(2)->format('Y-m-d');
            $ascension = $easter->copy()->addDays(39)->format('Y-m-d');
            $easterDay = $easter->format('Y-m-d');

            if ($fullDate === $goodFriday) {
                return 'Wafat Yesus Kristus';
            }
            if ($fullDate === $easterDay) {
                return 'Hari Paskah';
            }
            if ($fullDate === $ascension) {
                return 'Kenaikan Yesus Kristus';
            }
        }

        // 2. Database Prediksi Hari Libur Astronomis Indonesia (2025 - 2030+)
        $skbHolidays = [
            // Tahun 2025
            '2025-01-27' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2025-01-29' => 'Tahun Baru Imlek 2576 Kongzili',
            '2025-03-29' => 'Hari Suci Nyepi Saka 1947',
            '2025-03-31' => 'Hari Raya Idul Fitri 1446 H',
            '2025-04-01' => 'Hari Raya Idul Fitri 1446 H',
            '2025-05-12' => 'Hari Raya Waisak 2569 BE',
            '2025-06-06' => 'Hari Raya Idul Adha 1446 H',
            '2025-06-27' => 'Tahun Baru Islam 1447 Hijriah',
            '2025-09-05' => 'Maulid Nabi Muhammad SAW',

            // Tahun 2026
            '2026-01-28' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '2026-03-20' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-21' => 'Hari Suci Nyepi Saka 1948',
            '2026-05-27' => 'Hari Raya Idul Adha 1447 H',
            '2026-05-31' => 'Hari Raya Waisak 2570 BE',
            '2026-06-16' => 'Tahun Baru Islam 1448 Hijriah',
            '2026-08-25' => 'Maulid Nabi Muhammad SAW',

            // Tahun 2027
            '2027-01-05' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
            '2027-03-09' => 'Hari Raya Idul Fitri 1448 H',
            '2027-03-10' => 'Hari Raya Idul Fitri 1448 H',
            '2027-03-10' => 'Hari Suci Nyepi Saka 1949',
            '2027-05-16' => 'Hari Raya Idul Adha 1448 H',
            '2027-05-20' => 'Hari Raya Waisak 2571 BE',
            '2027-06-06' => 'Tahun Baru Islam 1449 Hijriah',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-12-26' => 'Isra Mi\'raj Nabi Muhammad SAW',

            // Tahun 2028
            '2028-01-05' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2028-01-26' => 'Tahun Baru Imlek 2579 Kongzili',
            '2028-02-27' => 'Hari Raya Idul Fitri 1449 H',
            '2028-02-28' => 'Hari Raya Idul Fitri 1449 H',
            '2028-03-27' => 'Hari Suci Nyepi Saka 1950',
            '2028-05-05' => 'Hari Raya Idul Adha 1449 H',
            '2028-05-09' => 'Hari Raya Waisak 2572 BE',
            '2028-05-26' => 'Tahun Baru Islam 1450 Hijriah',
            '2028-08-04' => 'Maulid Nabi Muhammad SAW',
            '2028-12-24' => 'Isra Mi\'raj Nabi Muhammad SAW',

            // Tahun 2029
            '2029-02-13' => 'Tahun Baru Imlek 2580 Kongzili',
            '2029-02-15' => 'Hari Raya Idul Fitri 1450 H',
            '2029-02-16' => 'Hari Raya Idul Fitri 1450 H',
            '2029-03-15' => 'Hari Suci Nyepi Saka 1951',
            '2029-04-24' => 'Hari Raya Idul Adha 1450 H',
            '2029-05-15' => 'Tahun Baru Islam 1451 Hijriah',
            '2029-05-27' => 'Hari Raya Waisak 2573 BE',
            '2029-07-24' => 'Maulid Nabi Muhammad SAW',
            '2029-12-14' => 'Isra Mi\'raj Nabi Muhammad SAW',

            // Tahun 2030
            '2030-02-03' => 'Tahun Baru Imlek 2581 Kongzili',
            '2030-02-05' => 'Hari Raya Idul Fitri 1451 H',
            '2030-02-06' => 'Hari Raya Idul Fitri 1451 H',
            '2030-03-05' => 'Hari Suci Nyepi Saka 1952',
            '2030-04-14' => 'Hari Raya Idul Adha 1451 H',
            '2030-05-04' => 'Tahun Baru Islam 1452 Hijriah',
            '2030-05-16' => 'Hari Raya Waisak 2574 BE',
            '2030-07-13' => 'Maulid Nabi Muhammad SAW',
            '2030-12-03' => 'Isra Mi\'raj Nabi Muhammad SAW',
        ];

        return $skbHolidays[$fullDate] ?? null;
    }

    // Ambil daftar lengkap hari libur nasional dan cuti bersama fallback per tahun
    public function getFallbackYearHolidays(int $year): array
    {
        $holidays = [];

        // 1. Hari Libur Nasional Tanggal Tetap
        $fixed = [
            sprintf('%04d-01-01', $year) => 'Tahun Baru Masehi',
            sprintf('%04d-05-01', $year) => 'Hari Buruh Internasional',
            sprintf('%04d-06-01', $year) => 'Hari Lahir Pancasila',
            sprintf('%04d-08-17', $year) => 'Hari Kemerdekaan Republik Indonesia',
            sprintf('%04d-12-25', $year) => 'Hari Raya Natal',
        ];
        foreach ($fixed as $date => $name) {
            $holidays[$date] = ['name' => $name, 'is_cuti' => false];
        }

        // 2. Hari Libur Kristiani berbasis Algoritma Butcher's Computus
        $easter = $this->calculateEasterDate($year);
        if ($easter) {
            $holidays[$easter->copy()->subDays(2)->format('Y-m-d')] = ['name' => 'Wafat Yesus Kristus', 'is_cuti' => false];
            $holidays[$easter->format('Y-m-d')] = ['name' => 'Hari Paskah', 'is_cuti' => false];
            $holidays[$easter->copy()->addDays(39)->format('Y-m-d')] = ['name' => 'Kenaikan Yesus Kristus', 'is_cuti' => false];
        }

        // 3. Database Libur Keagamaan SKB
        $skb = [
            '2025-01-27' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2025-01-29' => 'Tahun Baru Imlek 2576 Kongzili',
            '2025-03-29' => 'Hari Suci Nyepi Saka 1947',
            '2025-03-31' => 'Hari Raya Idul Fitri 1446 H',
            '2025-04-01' => 'Hari Raya Idul Fitri 1446 H',
            '2025-05-12' => 'Hari Raya Waisak 2569 BE',
            '2025-06-06' => 'Hari Raya Idul Adha 1446 H',
            '2025-06-27' => 'Tahun Baru Islam 1447 Hijriah',
            '2025-09-05' => 'Maulid Nabi Muhammad SAW',

            '2026-01-28' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '2026-03-20' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
            '2026-03-21' => 'Hari Suci Nyepi Saka 1948',
            '2026-05-27' => 'Hari Raya Idul Adha 1447 H',
            '2026-05-31' => 'Hari Raya Waisak 2570 BE',
            '2026-06-16' => 'Tahun Baru Islam 1448 Hijriah',
            '2026-08-25' => 'Maulid Nabi Muhammad SAW',

            '2027-01-05' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
            '2027-03-09' => 'Hari Raya Idul Fitri 1448 H',
            '2027-03-10' => 'Hari Raya Idul Fitri 1448 H',
            '2027-03-10' => 'Hari Suci Nyepi Saka 1949',
            '2027-05-16' => 'Hari Raya Idul Adha 1448 H',
            '2027-05-20' => 'Hari Raya Waisak 2571 BE',
            '2027-06-06' => 'Tahun Baru Islam 1449 Hijriah',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-12-26' => 'Isra Mi\'raj Nabi Muhammad SAW',

            '2028-01-05' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2028-01-26' => 'Tahun Baru Imlek 2579 Kongzili',
            '2028-02-27' => 'Hari Raya Idul Fitri 1449 H',
            '2028-02-28' => 'Hari Raya Idul Fitri 1449 H',
            '2028-03-27' => 'Hari Suci Nyepi Saka 1950',
            '2028-05-05' => 'Hari Raya Idul Adha 1449 H',
            '2028-05-09' => 'Hari Raya Waisak 2572 BE',
            '2028-05-26' => 'Tahun Baru Islam 1450 Hijriah',
            '2028-08-04' => 'Maulid Nabi Muhammad SAW',
            '2028-12-24' => 'Isra Mi\'raj Nabi Muhammad SAW',
        ];
        foreach ($skb as $date => $name) {
            if (str_starts_with($date, (string) $year)) {
                $holidays[$date] = ['name' => $name, 'is_cuti' => false];
            }
        }

        // 4. Jadwal Cuti Bersama Resmi (SKB 3 Menteri)
        $cutiBersama = $this->getOfficialCutiBersama($year);
        foreach ($cutiBersama as $date => $name) {
            $holidays[$date] = ['name' => $name, 'is_cuti' => true];
        }

        ksort($holidays);
        return $holidays;
    }

    // Jadwal resmi Cuti Bersama SKB 3 Menteri
    public function getOfficialCutiBersama(int $year): array
    {
        $cutiBersama = [
            '2025-01-28' => 'Cuti Bersama Tahun Baru Imlek 2576 Kongzili',
            '2025-03-28' => 'Cuti Bersama Hari Suci Nyepi Saka 1947',
            '2025-04-02' => 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
            '2025-04-03' => 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
            '2025-04-04' => 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
            '2025-04-07' => 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
            '2025-05-13' => 'Cuti Bersama Hari Raya Waisak 2569 BE',
            '2025-05-30' => 'Cuti Bersama Kenaikan Yesus Kristus',
            '2025-06-09' => 'Cuti Bersama Hari Raya Idul Adha 1446 H',
            '2025-12-26' => 'Cuti Bersama Hari Raya Natal',

            '2026-02-16' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili',
            '2026-03-19' => 'Cuti Bersama Hari Raya Idul Fitri 1447 H',
            '2026-03-23' => 'Cuti Bersama Hari Raya Idul Fitri 1447 H',
            '2026-03-24' => 'Cuti Bersama Hari Raya Idul Fitri 1447 H',
            '2026-05-28' => 'Cuti Bersama Hari Raya Idul Adha 1447 H',
            '2026-12-24' => 'Cuti Bersama Hari Raya Natal',
        ];

        $filtered = [];
        foreach ($cutiBersama as $date => $name) {
            if (str_starts_with($date, (string) $year)) {
                $filtered[$date] = $name;
            }
        }
        return $filtered;
    }

    // Hitung tanggal Paskah (Easter Sunday) menggunakan algoritma Butcher's Computus
    protected function calculateEasterDate(int $year): ?Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day);
    }
}