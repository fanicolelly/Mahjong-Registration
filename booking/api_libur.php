<?php
    /**
     * API Hari Libur Nasional Indonesia (booking/api_libur.php)
     * -------------------------------------------------------
     * Mengambil data hari libur nasional Indonesia dari Date Nager API
     * (https://date.nager.at/api/v3/PublicHolidays/{tahun}/ID) dengan cache
     * di session agar cepat dan tidak membebani API eksternal.
     *
     * Dapat diakses langsung sebagai endpoint JSON:
     *   GET booking/api_libur.php?tahun=2026
     *   GET booking/api_libur.php?year=2026&tanggal=2026-12-25
     *
     * Dapat juga di-include dari file PHP lain untuk memakai helper:
     *   ambil_hari_libur_indonesia(2026)
     *   cek_info_tanggal_libur('2026-12-25')
     */
    date_default_timezone_set('Asia/Jakarta');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!function_exists('ambil_hari_libur_indonesia')) {
        /**
         * Ambil map hari libur nasional Indonesia per tahun.
         * Format return: ['source' => string, 'map' => ['YYYY-MM-DD' => [...]], 'list' => [...]]
         */
        function ambil_hari_libur_indonesia($year)
        {
            $year = (int) $year;
            if ($year < 2000 || $year > 2100) {
                $year = (int) date('Y');
            }

            $now = time();
            $ttl = 86400; // Cache 24 jam

            if (
                isset($_SESSION['holiday_cache'][$year]) &&
                is_array($_SESSION['holiday_cache'][$year]) &&
                ($now - ($_SESSION['holiday_cache'][$year]['fetched_at'] ?? 0)) < $ttl
            ) {
                $cached = $_SESSION['holiday_cache'][$year];
                return [
                    'source' => 'cache',
                    'map'    => $cached['map'] ?? [],
                    'list'   => $cached['list'] ?? [],
                ];
            }

            $url = 'https://date.nager.at/api/v3/PublicHolidays/' . $year . '/ID';
            $raw = false;

            // Ambil data menggunakan cURL jika tersedia (lebih aman & ada timeout)
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT        => 5,
                    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
                    CURLOPT_USERAGENT      => 'MahjongHouseBooking/1.0',
                    CURLOPT_SSL_VERIFYPEER => true,
                ]);
                $response = curl_exec($ch);
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
                    $raw = $response;
                }
            } elseif (ini_get('allow_url_fopen')) {
                $ctx = stream_context_create([
                    'http' => [
                        'method'  => 'GET',
                        'timeout' => 5,
                        'header'  => "Accept: application/json\r\nUser-Agent: MahjongHouseBooking/1.0\r\n",
                    ],
                ]);
                $response = @file_get_contents($url, false, $ctx);
                if ($response !== false) {
                    $raw = $response;
                }
            }

            $map  = [];
            $list = [];
            $source = 'unavailable';

            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $source = 'date.nager.at';
                    foreach ($decoded as $item) {
                        if (!is_array($item) || empty($item['date'])) {
                            continue;
                        }
                        $dateKey   = (string) $item['date'];
                        $localName = (string) ($item['localName'] ?? $item['name'] ?? 'Hari Libur Nasional');
                        $engName   = (string) ($item['name'] ?? $localName);

                        $entry = [
                            'date'      => $dateKey,
                            'localName' => $localName,
                            'name'      => $engName,
                            'fixed'     => !empty($item['fixed']),
                            'global'    => !empty($item['global']),
                        ];

                        $map[$dateKey] = $entry;
                        $list[]        = $entry;
                    }

                    // Simpan ke cache session hanya saat berhasil mengambil dari API
                    $_SESSION['holiday_cache'][$year] = [
                        'fetched_at' => $now,
                        'map'        => $map,
                        'list'       => $list,
                    ];
                }
            }

            return [
                'source' => $source,
                'map'    => $map,
                'list'   => $list,
            ];
        }
    }

    if (!function_exists('cek_info_tanggal_libur')) {
        /**
         * Cek apakah tanggal YYYY-MM-DD merupakan akhir pekan atau hari libur nasional.
         */
        function cek_info_tanggal_libur($tanggal_iso)
        {
            $parsed = DateTime::createFromFormat('Y-m-d', $tanggal_iso);
            if (!$parsed || $parsed->format('Y-m-d') !== $tanggal_iso) {
                return [
                    'is_weekend'   => false,
                    'is_holiday'   => false,
                    'holiday_name' => '',
                    'source'       => 'invalid',
                ];
            }

            $dayOfWeek = (int) $parsed->format('w'); // 0 = Minggu, 6 = Sabtu
            $year      = (int) $parsed->format('Y');
            $data      = ambil_hari_libur_indonesia($year);
            $entry     = $data['map'][$tanggal_iso] ?? null;

            return [
                'is_weekend'   => ($dayOfWeek === 0 || $dayOfWeek === 6),
                'is_holiday'   => ($entry !== null),
                'holiday_name' => $entry ? $entry['localName'] : '',
                'source'       => $data['source'],
            ];
        }
    }

    // Jika file dipanggil langsung via HTTP (bukan require_once dari file PHP lain), keluarkan JSON
    $isDirectRequest = (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__));
    if ($isDirectRequest) {
        header('Content-Type: application/json; charset=utf-8');

        $tahunParam   = $_GET['tahun'] ?? $_GET['year'] ?? '';
        $tanggalParam = trim($_GET['tanggal'] ?? '');

        if ($tanggalParam !== '') {
            $parsedTgl = DateTime::createFromFormat('Y-m-d', $tanggalParam);
            if (!$parsedTgl || $parsedTgl->format('Y-m-d') !== $tanggalParam) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.',
                ]);
                exit;
            }
            $year = (int) $parsedTgl->format('Y');
        } elseif ($tahunParam !== '') {
            if (!ctype_digit((string) $tahunParam) || (int) $tahunParam < 2000 || (int) $tahunParam > 2100) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Tahun tidak valid (2000 - 2100).',
                ]);
                exit;
            }
            $year = (int) $tahunParam;
        } else {
            $year = (int) date('Y');
        }

        $result = ambil_hari_libur_indonesia($year);
        $holidaysSimple = [];
        foreach ($result['map'] as $dateKey => $entry) {
            $holidaysSimple[$dateKey] = $entry['localName'];
        }

        $payload = [
            'success'      => true,
            'year'         => $year,
            'source'       => $result['source'],
            'holidays'     => $holidaysSimple,
            'holiday_map'  => $result['map'],
            'holiday_list' => $result['list'],
        ];

        if ($tanggalParam !== '') {
            $parsedTgl = new DateTime($tanggalParam);
            $dow       = (int) $parsedTgl->format('w');
            $entry     = $result['map'][$tanggalParam] ?? null;

            $payload['tanggal']      = $tanggalParam;
            $payload['is_weekend']   = ($dow === 0 || $dow === 6);
            $payload['is_holiday']   = ($entry !== null);
            $payload['holiday_name'] = $entry ? $entry['localName'] : '';
        }

        echo json_encode($payload);
    }
?>
