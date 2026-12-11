<?php

namespace App\Services;

use App\Models\Laporan;
use Carbon\Carbon;

/**
 * Layanan penyusun data Invoice / Guest Folio Hotel otomatis
 * yang terhubung 1:1 dengan dokumen Laporan Perjalanan Dinas & SPPD.
 * Mendukung 15 template hotel otentik dengan penomoran invoice unik
 * dan variasi nomor kamar realistis.
 */
class HotelInvoiceService
{
    public function __construct(
        private readonly LaporanGeneratorService $laporanGenerator
    ) {}

    /**
     * Katalog lengkap 15 Hotel sesuai template yang diunggah pengguna.
     */
    public static function hotelCatalog(): array
    {
        return [
            'santika_blitar' => [
                'kode'         => 'santika_blitar',
                'nama'         => 'Hotel Santika Blitar',
                'kota'         => 'Blitar, Jawa Timur',
                'alamat'       => 'Jl. Ir. Soekarno, Bendogerit, Kec. Sananwetan, Kota Blitar, Jawa Timur',
                'telepon'      => '(0342) 446888',
                'email'        => 'blitar@reservion.santika.com',
                'website'      => 'www.mysantika.com',
                'default_rate' => 650000,
                'room_type'    => 'Superior Room',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Standard Room', 'ref_rate' => 480000],
                    ['max' => 749999, 'label' => 'Superior Room', 'ref_rate' => 650000],
                    ['max' => 949999, 'label' => 'Deluxe Room', 'ref_rate' => 825000],
                    ['max' => PHP_INT_MAX, 'label' => 'Executive Suite', 'ref_rate' => 1150000],
                ],
                'room_pool'    => ['3006', '3010', '3012', '3015', '3018', '3021', '3024', '4008', '4012', '4016'],
                'cashiers'     => ['Sutejo', 'Wahyu', 'Rina', 'Bagus'],
                'logo'         => 'santika_blitar.png',
                'keywords'     => ['blitar', 'tulungagung', 'kediri', 'trenggalek'],
            ],
            'swiss_belinn_malang' => [
                'kode'         => 'swiss_belinn_malang',
                'nama'         => 'Swiss-Belinn Malang',
                'kota'         => 'Malang, Jawa Timur',
                'alamat'       => 'Jl. Veteran No.8A, Penanggungan, Kec. Klojen, Kota Malang, Jawa Timur, Indonesia',
                'telepon'      => '(62-341) 323 888',
                'email'        => 'resvsbml@swiss-belhotel.com',
                'website'      => 'www.swiss-belhotel.com',
                'default_rate' => 659000,
                'room_type'    => 'Deluxe Room',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Superior Room', 'ref_rate' => 520000],
                    ['max' => 749999, 'label' => 'Deluxe Room', 'ref_rate' => 659000],
                    ['max' => 949999, 'label' => 'Grand Deluxe Room', 'ref_rate' => 850000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite Room', 'ref_rate' => 1200000],
                ],
                'room_pool'    => ['3208', '3214', '3306', '3312', '3318', '3320', '3325', '3504', '3510', '3516'],
                'cashiers'     => ['', 'FOSB02', 'FOSB04'],
                'logo'         => 'swiss_belinn_malang.png',
                'extra_logos'  => ['footer' => 'swiss_belinn_footer.png'],
                'keywords'     => ['malang', 'batu', 'pasuruan', 'probolinggo', 'lumajang'],
            ],
            'santika_garut' => [
                'kode'         => 'santika_garut',
                'nama'         => 'Hotel Santika Garut',
                'kota'         => 'Garut, Jawa Barat',
                'alamat'       => 'Jl. Raya Cipanas Baru, Terogong Kaler, Garut, Jawa Barat, INDONESIA',
                'telepon'      => '(0262) 2805990',
                'email'        => 'garut@reservion.santika.com',
                'website'      => 'www.mysantika.com',
                'default_rate' => 650000,
                'room_type'    => 'Superior Room',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Standard Room', 'ref_rate' => 480000],
                    ['max' => 749999, 'label' => 'Superior Room', 'ref_rate' => 650000],
                    ['max' => 949999, 'label' => 'Deluxe Room', 'ref_rate' => 825000],
                    ['max' => PHP_INT_MAX, 'label' => 'Santika Suite', 'ref_rate' => 1150000],
                ],
                'room_pool'    => ['2008', '2014', '3005', '3011', '3018', '3022', '3026', '3104', '3109'],
                'cashiers'     => ['Sutejo', 'Asep', 'Nadia', 'Rizki'],
                'logo'         => 'santika_garut.png',
                'extra_logos'  => ['stamp' => 'santika_garut_stamp.png'],
                'keywords'     => ['garut'],
            ],
            'aston_pekalongan' => [
                'kode'         => 'aston_pekalongan',
                'nama'         => 'ASTON Pekalongan Syariah Hotel & Conference Center',
                'kota'         => 'Pekalongan, Jawa Tengah',
                'alamat'       => 'Jl. Imam Bonjol No.53, Pabean, Kec. Pekalongan Utara, Kota Pekalongan, Jawa Tengah 51146',
                'telepon'      => '+62 285 443 9999',
                'email'        => 'pekalonganinfo@astonhotelsinternational.com',
                'website'      => 'www.astonhotelsinternational.com',
                'default_rate' => 735000,
                'room_type'    => 'Superior',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'Standard', 'ref_rate' => 520000],
                    ['max' => 799999, 'label' => 'Superior', 'ref_rate' => 735000],
                    ['max' => 999999, 'label' => 'Deluxe', 'ref_rate' => 880000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite', 'ref_rate' => 1250000],
                ],
                'room_pool'    => ['205', '209', '214', '304', '308', '310', '315', '402', '407', '412'],
                'cashiers'     => ['YUSUF', 'RIZAL', 'ANNISA', 'FAJAR'],
                'logo'         => 'aston_pekalongan.png',
                'keywords'     => ['pekalongan', 'batang', 'pemalang', 'kendal'],
            ],
            'the_alana_sentul' => [
                'kode'         => 'the_alana_sentul',
                'nama'         => 'The Alana Hotel & Conference Center - Sentul City',
                'kota'         => 'Sentul, Bogor',
                'alamat'       => 'Jl. Ir.H.Juanda No 76 Sentul City, Bogor 16810 , INDONESIA',
                'telepon'      => '+62 21 842 80888',
                'email'        => 'sentulinfo@alanahotels.com',
                'website'      => 'www.alanahotels.com',
                'default_rate' => 918000,
                'room_type'    => 'Deluxe',
                'room_tiers'   => [
                    ['max' => 749999, 'label' => 'Superior', 'ref_rate' => 680000],
                    ['max' => 999999, 'label' => 'Deluxe', 'ref_rate' => 918000],
                    ['max' => 1299999, 'label' => 'Executive', 'ref_rate' => 1150000],
                    ['max' => PHP_INT_MAX, 'label' => 'Junior Suite', 'ref_rate' => 1500000],
                ],
                'room_pool'    => ['312', '314', '318', '506', '508', '512', '608', '610'],
                'cashiers'     => ['Wulan Putri Alnisa', 'Dinda Maharani', 'Raka Pratama'],
                'logo'         => 'the_alana_sentul.png',
                'keywords'     => ['sentul', 'bogor', 'depok', 'sukabumi'],
            ],
            'primebiz_tegal' => [
                'kode'         => 'primebiz_tegal',
                'nama'         => 'PrimeBiz Tegal',
                'kota'         => 'Tegal, Jawa Tengah',
                'alamat'       => 'Jl. Mayjend Sutoyo No.25, Pekauman, Kec. Tegal Barat, Kota Tegal, Jawa Tengah 52113',
                'telepon'      => '(0283) 323222',
                'email'        => 'info@tegal.primebizhotels.com',
                'website'      => 'www.primebizhotels.com',
                'default_rate' => 550000,
                'room_type'    => 'Deluxe',
                'room_tiers'   => [
                    ['max' => 499999, 'label' => 'Superior', 'ref_rate' => 450000],
                    ['max' => 699999, 'label' => 'Deluxe', 'ref_rate' => 550000],
                    ['max' => 899999, 'label' => 'Executive', 'ref_rate' => 775000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite', 'ref_rate' => 1050000],
                ],
                'room_pool'    => ['303', '307', '312', '405', '409', '502', '505', '508', '511', '604'],
                'cashiers'     => ['Maya', 'Putri', 'Hendra'],
                'logo'         => 'primebiz_tegal.png',
                'extra_logos'  => ['stamp' => 'primebiz_paid_stamp.png'],
                'keywords'     => ['tegal', 'brebes'],
            ],
            'alhambra_tasikmalaya' => [
                'kode'         => 'alhambra_tasikmalaya',
                'nama'         => 'Alhambra Hotel & Convention',
                'kota'         => 'Tasikmalaya, Jawa Barat',
                'alamat'       => 'Jl. Raya Singaparna, Cikunten, Singaparna, Tasikmalaya, Jawa Barat',
                'telepon'      => '(0265) 7541111',
                'email'        => 'info@alhambrahotel.co.id',
                'website'      => 'alhambrahotel.co.id',
                'default_rate' => 535000,
                'room_type'    => 'Deluxe',
                'room_tiers'   => [
                    ['max' => 499999, 'label' => 'Superior', 'ref_rate' => 450000],
                    ['max' => 699999, 'label' => 'Deluxe', 'ref_rate' => 535000],
                    ['max' => 899999, 'label' => 'Executive', 'ref_rate' => 750000],
                    ['max' => PHP_INT_MAX, 'label' => 'Alhambra Suite', 'ref_rate' => 1100000],
                ],
                'room_pool'    => ['3004', '3008', '4006', '4012', '5005', '5010', '5012', '5016', '6003'],
                'cashiers'     => ['$$'],
                'logo'         => 'alhambra_tasikmalaya.png',
                'extra_logos'  => ['watermark' => 'alhambra_watermark.png'],
                'keywords'     => ['tasikmalaya', 'tasik', 'ciamis', 'banjar'],
            ],
            'diara_cileungsi' => [
                'kode'         => 'diara_cileungsi',
                'nama'         => 'Diara Hotel Cileungsi',
                'kota'         => 'Cileungsi, Bogor',
                'alamat'       => 'Perumahan Metland Transyogi, Ruko Eboni XIB, Jl. Kota Taman Metropolitan, Cileungsi Kidul, Kec. Cileungsi, Kabupaten Bogor, Jawa Barat 16820',
                'telepon'      => '021 8047 4747',
                'email'        => 'reservation.dhc@gmail.com',
                'website'      => '-',
                'default_rate' => 800000,
                'room_type'    => 'Executive Suite',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Superior Room', 'ref_rate' => 480000],
                    ['max' => 749999, 'label' => 'Deluxe Room', 'ref_rate' => 650000],
                    ['max' => 999999, 'label' => 'Executive Suite', 'ref_rate' => 800000],
                    ['max' => PHP_INT_MAX, 'label' => 'President Suite', 'ref_rate' => 1200000],
                ],
                'room_pool'    => ['203', '207', '210', '304', '308', '311', '314', '316'],
                'cashiers'     => ['Asep Saepudin', 'Rendy Kurniawan', 'Siti Rahma'],
                'logo'         => 'diara_cileungsi.png',
                'keywords'     => ['cileungsi', 'jonggol', 'cibinong', 'gunung putri'],
            ],
            'horison_pangandaran' => [
                'kode'         => 'horison_pangandaran',
                'nama'         => 'Horison Palma Pangandaran',
                'kota'         => 'Pangandaran, Jawa Barat',
                'alamat'       => 'Jl. Pantai Barat No.91, Pangandaran, Kec. Pangandaran, Kab. Pangandaran, Jawa Barat 46596',
                'telepon'      => '08118632020 / 0265630123',
                'email'        => 'rsv.pangandaran@horisonhotels.com',
                'website'      => 'myhorison.com',
                'default_rate' => 735000,
                'room_type'    => 'Deluxe',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'Superior', 'ref_rate' => 520000],
                    ['max' => 799999, 'label' => 'Deluxe', 'ref_rate' => 735000],
                    ['max' => 999999, 'label' => 'Junior Suite', 'ref_rate' => 890000],
                    ['max' => PHP_INT_MAX, 'label' => 'Executive Suite', 'ref_rate' => 1250000],
                ],
                'room_pool'    => ['205', '208', '304', '309', '403', '407', '502', '505', '508'],
                'cashiers'     => ['04', '02', '07'],
                'logo'         => 'horison_pangandaran.png',
                'keywords'     => ['pangandaran', 'parigi', 'cijulang'],
            ],
            'metland_kertajati' => [
                'kode'         => 'metland_kertajati',
                'nama'         => 'Metland Smara Hotel Kertajati',
                'kota'         => 'Majalengka, Jawa Barat',
                'alamat'       => 'Jl. Kertajati - Kadipaten , Kabupaten Majalengka, Jawa Barat 45457 - Indonesia',
                'telepon'      => '+62 233 888 9100',
                'email'        => 'reservation@metlandsmarakertajati.com',
                'website'      => 'metlandsmarakertajati.com',
                'default_rate' => 735000,
                'room_type'    => 'Deluxe',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'Superior', 'ref_rate' => 520000],
                    ['max' => 799999, 'label' => 'Deluxe', 'ref_rate' => 735000],
                    ['max' => 999999, 'label' => 'Executive', 'ref_rate' => 890000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite', 'ref_rate' => 1250000],
                ],
                'room_pool'    => ['203', '206', '211', '302', '305', '308', '312', '404', '409'],
                'cashiers'     => ['40', '22', '18'],
                'logo'         => 'metland_kertajati.png',
                'keywords'     => ['kertajati', 'majalengka', 'sumedang'],
            ],
            'safin_pati' => [
                'kode'         => 'safin_pati',
                'nama'         => 'The Safin Hotel Pati',
                'kota'         => 'Pati, Jawa Tengah',
                'alamat'       => 'Jl. Diponegoro No.229, Kaborongan, Pati Lor, Kec. Pati, Kabupaten Pati, Jawa Tengah 59111',
                'telepon'      => '(295) 4101 888',
                'email'        => 'info@safinhotelpati.com',
                'website'      => 'safinhotelpati.com',
                'default_rate' => 650000,
                'room_type'    => 'Superior',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Standard', 'ref_rate' => 480000],
                    ['max' => 749999, 'label' => 'Superior', 'ref_rate' => 650000],
                    ['max' => 949999, 'label' => 'Deluxe', 'ref_rate' => 825000],
                    ['max' => PHP_INT_MAX, 'label' => 'Executive Suite', 'ref_rate' => 1150000],
                ],
                'room_pool'    => ['202', '204', '208', '212', '303', '306', '310', '405', '408'],
                'cashiers'     => ['4', '2', '6'],
                'logo'         => 'safin_pati.png',
                'keywords'     => ['pati', 'rembang', 'kudus', 'blora'],
            ],
            'amantis_demak' => [
                'kode'         => 'amantis_demak',
                'nama'         => 'Amantis Hotel Demak',
                'kota'         => 'Demak, Jawa Tengah',
                'alamat'       => 'Jl. Lingkar Demak - Kudus KM.24, Jogoloyo, Kec. Wonosalam, Kabupaten Demak, Jawa Tengah',
                'telepon'      => '(0291) 6905888',
                'email'        => 'info@amantishotel.com',
                'website'      => 'www.amantishotel.com',
                'default_rate' => 650000,
                'room_type'    => 'DLX',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'STD', 'ref_rate' => 475000],
                    ['max' => 699999, 'label' => 'DLX', 'ref_rate' => 650000],
                    ['max' => 899999, 'label' => 'EXC', 'ref_rate' => 800000],
                    ['max' => PHP_INT_MAX, 'label' => 'STE', 'ref_rate' => 1050000],
                ],
                'room_pool'    => ['203', '207', '211', '215', '302', '306', '309', '314'],
                'cashiers'     => ['AYU', 'SARI', 'DIMAS'],
                'logo'         => 'amantis_demak.png',
                'keywords'     => ['demak', 'grobogan', 'purwodadi', 'semarang'],
            ],
            'cordela_suites' => [
                'kode'         => 'cordela_suites',
                'nama'         => 'Cordela Suites',
                'kota'         => 'Cirebon / Jawa Barat',
                'alamat'       => 'Cordela Suites - Omega Hotel Management',
                'telepon'      => '(0231) 8332722',
                'email'        => 'info@omegaspirit.com',
                'website'      => 'www.omegahotelmanagement.com',
                'default_rate' => 735000,
                'room_type'    => 'Deluxe Suite',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Superior Room', 'ref_rate' => 480000],
                    ['max' => 699999, 'label' => 'Deluxe Room', 'ref_rate' => 600000],
                    ['max' => 899999, 'label' => 'Deluxe Suite', 'ref_rate' => 735000],
                    ['max' => PHP_INT_MAX, 'label' => 'Executive Suite', 'ref_rate' => 1050000],
                ],
                'room_pool'    => ['202', '206', '209', '214', '303', '307', '311', '404', '408'],
                'cashiers'     => ['FOAGUS', 'FORINI', 'FODENI'],
                'logo'         => 'cordela_suites.png',
                'keywords'     => ['cirebon', 'kuningan', 'sulawesi', 'sumatera', 'kalimantan'],
            ],
            'novotel_karawang' => [
                'kode'         => 'novotel_karawang',
                'nama'         => 'Novotel Karawang Hotel & Convention Centre',
                'kota'         => 'Karawang, Jawa Barat',
                'alamat'       => 'Jl Interchange Karawang Barat, Margakaya, Kec. Telukjambe Bar, Karawang, Jawa Barat 41361',
                'telepon'      => '0267 648 3333',
                'email'        => 'welcome@novotelkarawang.com',
                'website'      => 'novotel.com - all.accor.com',
                'default_rate' => 735000,
                'room_type'    => 'Superior Room',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'Standard Room', 'ref_rate' => 540000],
                    ['max' => 799999, 'label' => 'Superior Room', 'ref_rate' => 735000],
                    ['max' => 1049999, 'label' => 'Deluxe Room', 'ref_rate' => 920000],
                    ['max' => PHP_INT_MAX, 'label' => 'Executive Suite', 'ref_rate' => 1350000],
                ],
                'room_pool'    => ['3006', '3012', '4005', '4014', '5002', '5006', '5011', '6004', '6009'],
                'cashiers'     => ['414', '308', '219'],
                'logo'         => 'novotel_karawang.png',
                'extra_logos'  => ['qr' => 'novotel_qr.png', 'accor' => 'novotel_accor.png'],
                'keywords'     => ['karawang', 'purwakarta', 'subang', 'bekasi', 'cikarang'],
            ],
            'gecho_inn_jepara' => [
                'kode'         => 'gecho_inn_jepara',
                'nama'         => 'Gecho Inn Country',
                'kota'         => 'Jepara, Jawa Tengah',
                'alamat'       => 'Jl. Moliki, Ngesong, Kecapi, Kec. Tahunan, Kabupaten Jepara, Jawa Tengah',
                'telepon'      => '0882 0076 11380',
                'email'        => '-',
                'website'      => '-',
                'default_rate' => 650000,
                'room_type'    => 'DELUXE KING SUITE',
                'room_tiers'   => [
                    ['max' => 499999, 'label' => 'STANDARD ROOM', 'ref_rate' => 425000],
                    ['max' => 599999, 'label' => 'SUPERIOR ROOM', 'ref_rate' => 550000],
                    ['max' => 799999, 'label' => 'DELUXE KING SUITE', 'ref_rate' => 650000],
                    ['max' => PHP_INT_MAX, 'label' => 'EXECUTIVE SUITE', 'ref_rate' => 900000],
                ],
                'room_pool'    => ['201', '203', '205', '301', '302', '304', '306'],
                'cashiers'     => ['FO'],
                'logo'         => 'gecho_inn_jepara.png',
                'keywords'     => ['jepara'],
            ],
            'shine_bnb_cianjur' => [
                'kode'         => 'shine_bnb_cianjur',
                'nama'         => 'SHINE BnB Cianjur',
                'kota'         => 'Cianjur, Jawa Barat',
                'alamat'       => 'Jl. Selamat No.60, Bojongherang, Kec. Cianjur, Kabupaten Cianjur, Jawa Barat',
                'telepon'      => '2913226 • (0263) 4514111',
                'email'        => 'www.shinebnb.cianjur@gmail.com',
                'website'      => 'www.shinebnb.cianjur@gmail.com',
                'default_rate' => 750000,
                'room_type'    => 'DLX',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'STD', 'ref_rate' => 500000],
                    ['max' => 699999, 'label' => 'SUP', 'ref_rate' => 650000],
                    ['max' => 949999, 'label' => 'DLX', 'ref_rate' => 750000],
                    ['max' => PHP_INT_MAX, 'label' => 'STE', 'ref_rate' => 1100000],
                ],
                'room_pool'    => ['801', '805', '810', '812', '815', '819', '821', '824'],
                'cashiers'     => ['YULI', 'RINA', 'DEWI', 'NANDA'],
                'logo'         => 'shine_bnb_cianjur.png',
                'keywords'     => ['cianjur', 'cipanas', 'sukabumi'],
            ],
            'horison_tasikmalaya' => [
                'kode'         => 'horison_tasikmalaya',
                'nama'         => 'Horison Tasikmalaya',
                'kota'         => 'Tasikmalaya, Jawa Barat',
                'alamat'       => 'Jl. Yudanegara No. 63 Tasikmalaya Jawa Barat, Kota Tasikmalaya 46196',
                'telepon'      => '081905950000 / 02657522777',
                'email'        => 'reservation@horisontasikmalaya.com',
                'website'      => 'horisontasikmalaya.com',
                'default_rate' => 735000,
                'room_type'    => 'Deluxe',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'Superior', 'ref_rate' => 550000],
                    ['max' => 799999, 'label' => 'Deluxe', 'ref_rate' => 735000],
                    ['max' => 999999, 'label' => 'Executive', 'ref_rate' => 890000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite', 'ref_rate' => 1250000],
                ],
                'room_pool'    => ['501', '502', '505', '508', '512', '515', '519', '524'],
                'cashiers'     => ['04', '02', '05'],
                'logo'         => 'horison_tasikmalaya.png',
                'keywords'     => ['horison tasik', 'yudanegara'],
            ],
            'arista_palembang' => [
                'kode'         => 'arista_palembang',
                'nama'         => 'The Arista Hotel Palembang',
                'kota'         => 'Palembang, Sumatera Selatan',
                'alamat'       => 'Jl. Kapt. A. Rivai, Palembang 30129, South Sumatera, Indonesia',
                'telepon'      => 'P: +62 711 355 000, F: +62 711 377 966',
                'email'        => 'reservation@aristapalembang.com',
                'website'      => 'www.aristapalembang.com',
                'default_rate' => 861000,
                'room_type'    => 'Superior Room',
                'room_tiers'   => [
                    ['max' => 699999, 'label' => 'Deluxe Room', 'ref_rate' => 650000],
                    ['max' => 949999, 'label' => 'Superior Room', 'ref_rate' => 861000],
                    ['max' => PHP_INT_MAX, 'label' => 'Executive Suite', 'ref_rate' => 1350000],
                ],
                'room_pool'    => ['901', '904', '906', '909', '912', '916', '920', '924'],
                'cashiers'     => ['FONOVI', 'FORINA', 'FOBUDI'],
                'logo'         => 'arista_palembang.png',
                'keywords'     => ['palembang', 'sumsel', 'sumatera selatan', 'banyuasin', 'ogan', 'muara enim'],
            ],
            'grand_trisula_indramayu' => [
                'kode'         => 'grand_trisula_indramayu',
                'nama'         => 'Grand Trisula Hotel Indramayu',
                'kota'         => 'Indramayu, Jawa Barat',
                'alamat'       => 'Jln DI Panjaitan No 77, Karanganyar, Indramayu, Jawa Barat Indonesia. 45213',
                'telepon'      => '02342720222',
                'email'        => 'info@grandtrisulahotel.com',
                'website'      => 'grandtrisulahotel.com',
                'default_rate' => 550000,
                'room_type'    => 'Superior Room',
                'room_tiers'   => [
                    ['max' => 499999, 'label' => 'Standard Room', 'ref_rate' => 450000],
                    ['max' => 699999, 'label' => 'Superior Room', 'ref_rate' => 550000],
                    ['max' => PHP_INT_MAX, 'label' => 'Deluxe Room', 'ref_rate' => 780000],
                ],
                'room_pool'    => ['105', '108', '110', '112', '204', '208', '212'],
                'cashiers'     => ['ADNAN', 'RIZA', 'DIAN'],
                'logo'         => 'grand_trisula_indramayu.png',
                'extra_logos'  => ['stamp' => 'grand_trisula_stamp.png'],
                'keywords'     => ['indramayu', 'karanganyar'],
            ],
            'lynn_serang' => [
                'kode'         => 'lynn_serang',
                'nama'         => 'LYNN Hotel Serang',
                'kota'         => 'Serang, Banten',
                'alamat'       => 'Jl. Maulana Yusuf No.11A, Cimuncang, Kec. Serang, Kota Serang, Banten 42111',
                'telepon'      => '(0254) 7916999',
                'email'        => 'reservation@lynnhotelserang.com',
                'website'      => 'lynnhotelserang.com',
                'default_rate' => 350000,
                'room_type'    => 'Smart Room',
                'room_tiers'   => [
                    ['max' => 449999, 'label' => 'Smart Room', 'ref_rate' => 350000],
                    ['max' => 649999, 'label' => 'Deluxe Room', 'ref_rate' => 525000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite Room', 'ref_rate' => 790000],
                ],
                'room_pool'    => ['202', '205', '302', '305', '308', '402', '406'],
                'cashiers'     => ['Resepsionis'],
                'logo'         => 'lynn_serang.png',
                'extra_logos'  => ['paid' => 'lynn_serang_paid.png'],
                'keywords'     => ['serang', 'banten', 'cilegon', 'pandeglang', 'lebak'],
            ],
            'grand_dian_slawi' => [
                'kode'         => 'grand_dian_slawi',
                'nama'         => 'Grand Dian Hotel Slawi',
                'kota'         => 'Slawi, Jawa Tengah',
                'alamat'       => 'Jl. A Yani No. 101 Slawi – Jawa Tengah',
                'telepon'      => '0283 6195888',
                'email'        => 'info@granddianhotel.com',
                'website'      => 'granddianhotel.com',
                'default_rate' => 765000,
                'room_type'    => 'Superior Room',
                'room_tiers'   => [
                    ['max' => 599999, 'label' => 'Standard Room', 'ref_rate' => 520000],
                    ['max' => 849999, 'label' => 'Superior Room', 'ref_rate' => 765000],
                    ['max' => PHP_INT_MAX, 'label' => 'Deluxe Room', 'ref_rate' => 980000],
                ],
                'room_pool'    => ['215', '220', '308', '318', '325', '331', '336'],
                'cashiers'     => ['Cashier'],
                'logo'         => 'grand_dian_slawi.png',
                'keywords'     => ['slawi'],
            ],
            'harmoni_tasikmalaya' => [
                'kode'         => 'harmoni_tasikmalaya',
                'nama'         => 'Harmoni Hotel Tasikmalaya',
                'kota'         => 'Tasikmalaya, Jawa Barat',
                'alamat'       => 'Jl. R. Ikik Wiradikarta No.51, Tawangsari, Kec. Tawang, Kab. Tasikmalaya, Jawa Barat 46112',
                'telepon'      => '(0265) 344616',
                'email'        => 'info@harmonihoteltasik.com',
                'website'      => 'harmonihoteltasik.com',
                'default_rate' => 450000,
                'room_type'    => 'Superior',
                'room_tiers'   => [
                    ['max' => 549999, 'label' => 'Superior', 'ref_rate' => 450000],
                    ['max' => 749999, 'label' => 'Deluxe', 'ref_rate' => 625000],
                    ['max' => PHP_INT_MAX, 'label' => 'Suite', 'ref_rate' => 900000],
                ],
                'room_pool'    => ['201', '205', '208', '211', '215', '302', '308'],
                'cashiers'     => ['Receptionist'],
                'logo'         => 'harmoni_tasikmalaya.png',
                'extra_logos'  => ['paid' => 'harmoni_paid.png'],
                'keywords'     => ['tawangsari', 'harmoni'],
            ],
        ];
    }

    /**
     * Membersihkan input harga kamar (mendukung 1 tarif seragam maupun tarif berbeda per pelaksana
     * yang dipisahkan koma, titik koma, garis miring, atau baris baru, misal: "850.000, 650.000, 650.000").
     */
    public static function parseRoomRates($rawRate, int $fallbackRate = 650000): array
    {
        if (is_array($rawRate)) {
            $rates = [];
            foreach ($rawRate as $item) {
                $parsed = self::parseRoomRates($item, 0);
                foreach ($parsed as $p) {
                    if ($p > 0) {
                        $rates[] = $p;
                    }
                }
            }
            return !empty($rates) ? $rates : ($fallbackRate > 0 ? [$fallbackRate] : []);
        }

        if ((is_int($rawRate) || is_float($rawRate)) && (int) $rawRate > 0) {
            return [(int) round((float) $rawRate)];
        }

        $str = trim((string) ($rawRate ?? ''));
        if ($str === '') {
            return $fallbackRate > 0 ? [$fallbackRate] : [];
        }

        // 1. Pisahkan berdasarkan titik koma, garis miring, pipe, baris baru, ATAU koma yang diikuti spasi
        $chunks = preg_split('/[;\n\r\/|]+|,\s+/', $str) ?: [$str];

        // 2. Jika user mengetik koma tanpa spasi (mis. "850000,650000,550000" atau "850.000,650.000"),
        // bedakan dari pemisah ribuan Inggris ("650,000") dengan mengecek jumlah digit tiap segmen (>= 5 digit).
        $expanded = [];
        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            if (str_contains($chunk, ',')) {
                $subParts = array_map('trim', explode(',', $chunk));
                $allLookLikeFullRupiah = count($subParts) > 1 && collect($subParts)->every(function ($sp) {
                    $spClean = preg_replace('/\D/', '', $sp);
                    return strlen($spClean) >= 5;
                });
                if ($allLookLikeFullRupiah) {
                    foreach ($subParts as $sp) {
                        $expanded[] = $sp;
                    }
                    continue;
                }
            }
            $expanded[] = $chunk;
        }

        $rates = [];
        foreach ($expanded as $p) {
            $p = trim($p);
            // Buang akhiran ",-" atau desimal ",00" / ".00" di ujung
            $p = preg_replace('/(,-|[.,]00)$/', '', $p);
            $digits = preg_replace('/\D/', '', $p);
            if ($digits !== '' && (int) $digits > 0) {
                $rates[] = (int) $digits;
            }
        }

        if (!empty($rates)) {
            return $rates;
        }

        return $fallbackRate > 0 ? [$fallbackRate] : [];
    }

    /**
     * Format tampilan input harga kamar bersih (mis. "650.000" atau "850.000, 650.000").
     */
    public static function formatInputRate($rawRate): string
    {
        $rates = self::parseRoomRates($rawRate, 0);
        $valid = array_values(array_filter($rates, fn ($r) => $r > 0));
        if (empty($valid)) {
            return '';
        }
        // Jika semua nilai identik, ringkas jadi 1 angka; jika berbeda, tampilkan per orang dipisah koma
        if (count(array_unique($valid)) === 1) {
            return number_format($valid[0], 0, ',', '.');
        }
        return implode(', ', array_map(fn ($r) => number_format($r, 0, ',', '.'), $valid));
    }

    /**
     * Deteksi hotel otomatis dari lokasi tujuan apabila user memilih mode Otomatis / belum memilih.
     */
    public static function resolveHotelKode(?string $requestedKode, ?string $tempatTujuan, string $seedId = ''): string
    {
        $catalog = self::hotelCatalog();
        $kode = trim((string) $requestedKode);

        if ($kode !== '' && $kode !== 'auto' && isset($catalog[$kode])) {
            return $kode;
        }

        $tujuanLower = mb_strtolower(trim((string) $tempatTujuan), 'UTF-8');
        if ($tujuanLower !== '') {
            foreach ($catalog as $slug => $info) {
                foreach ($info['keywords'] as $kw) {
                    if (str_contains($tujuanLower, $kw)) {
                        return $slug;
                    }
                }
            }
        }

        // Jika kota di luar daftar keyword spesifik, pilih Cordela Suites (tanpa alamat kota terikat) atau putar dari katalog populer
        $generalChoices = ['cordela_suites', 'santika_blitar', 'aston_pekalongan', 'novotel_karawang'];
        $idx = abs(crc32($seedId ?: $tujuanLower ?: 'default')) % count($generalChoices);
        return $generalChoices[$idx];
    }

    /**
     * Membangun (dan menyimpan permanen nomor invoice & nomor kamar ke MongoDB jika belum ada / berubah)
     * seluruh data Invoice Hotel untuk 1 dokumen Laporan.
     */
    public function build(Laporan $laporan, bool $forceRegenerate = false, bool $useBase64Logos = false): array
    {
        $catalog = self::hotelCatalog();
        $docId = (string) $laporan->_id;

        $requestedHotel = trim((string) ($laporan->hotel_kode ?? ''));
        $hotelKode = self::resolveHotelKode($requestedHotel, $laporan->tempat_tujuan ?? '', $docId);
        $hotel = $catalog[$hotelKode];

        // Parse tanggal Check-In (tanggal_mulai) & Check-Out (tanggal_selesai)
        $tglMulai = $this->laporanGenerator->parseTanggal($laporan->tanggal_mulai ?? null);
        $tglSelesai = $this->laporanGenerator->parseTanggal($laporan->tanggal_selesai ?? null);

        if (!$tglMulai && !$tglSelesai) {
            $tglMulai = Carbon::now('Asia/Jakarta')->subDays(2)->startOfDay();
            $tglSelesai = Carbon::now('Asia/Jakarta')->startOfDay();
        } elseif ($tglMulai && !$tglSelesai) {
            $tglSelesai = $tglMulai->copy()->addDay();
        } elseif (!$tglMulai && $tglSelesai) {
            $tglMulai = $tglSelesai->copy()->subDay();
        }

        if ($tglSelesai->lt($tglMulai)) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        // Jika perjalanan pulang-pergi di tanggal yang sama tapi dibuatkan invoice hotel, minimal 1 malam
        $nightsCount = max(1, (int) $tglMulai->diffInDays($tglSelesai));
        $arrivalDate = $tglMulai->copy();
        $departureDate = $arrivalDate->copy()->addDays($nightsCount);

        // Ambil daftar pelaksana dari Laporan (sama persis seperti SPPD)
        $rawPelaksana = is_array($laporan->nama)
            ? array_values(array_filter(array_map('trim', $laporan->nama)))
            : LaporanGeneratorService::splitNamaPeserta($laporan->nama ?? []);
        if (empty($rawPelaksana)) {
            $rawPelaksana = ['Pelaksana Perjalanan Dinas'];
        }

        // Harga kamar per malam (mendukung harga berbeda per pelaksana sesuai urutan nama)
        $rates = self::parseRoomRates($laporan->harga_kamar ?? '', (int) $hotel['default_rate']);
        $primaryRate = $rates[0];
        $fallbackPersonRate = (int) end($rates);
        $hasDistinctRates = count(array_unique($rates)) > 1;

        $personRates = [];
        foreach ($rawPelaksana as $pIdx => $pName) {
            $personRates[$pIdx] = $rates[$pIdx] ?? $fallbackPersonRate;
        }

        $saved = is_array($laporan->invoice_data) ? $laporan->invoice_data : [];

        // Override tanggal check-in / check-out manual jika diset di modal Edit Detail Invoice
        if (!empty($saved['custom_arrival'])) {
            $parsedArr = $this->laporanGenerator->parseTanggal($saved['custom_arrival']);
            if ($parsedArr) {
                $arrivalDate = $parsedArr->copy();
            }
        }
        if (!empty($saved['custom_departure'])) {
            $parsedDep = $this->laporanGenerator->parseTanggal($saved['custom_departure']);
            if ($parsedDep && $parsedDep->gt($arrivalDate)) {
                $departureDate = $parsedDep->copy();
                $nightsCount = max(1, (int) $arrivalDate->diffInDays($departureDate));
            }
        }

        $roomMode = $saved['room_mode'] ?? 'auto'; // 'auto' | 'per_orang' | 'twin'

        $expectedSignature = md5(json_encode([
            'hotel'           => $hotelKode,
            'names'           => $rawPelaksana,
            'mode'            => $roomMode,
            'per_person_auto' => true,
            'alana_rooms_v2'  => true,
        ]));

        $needGenerate = $forceRegenerate
            || empty($saved['folios'])
            || !is_array($saved['folios'])
            || ($saved['signature'] ?? '') !== $expectedSignature;

        if ($needGenerate) {
            $usedNumbers = $this->collectUsedInvoiceNumbers($docId);
            $folios = $this->generateFolios(
                $hotelKode,
                $hotel,
                $rawPelaksana,
                $personRates,
                $roomMode,
                $arrivalDate,
                $departureDate,
                $usedNumbers
            );

            $saved = [
                'hotel_kode'       => $hotelKode,
                'signature'        => $expectedSignature,
                'room_mode'        => $roomMode,
                'custom_arrival'   => $saved['custom_arrival'] ?? '',
                'custom_departure' => $saved['custom_departure'] ?? '',
                'folios'           => $folios,
            ];

            $laporan->invoice_data = $saved;
            if (empty($laporan->hotel_kode)) {
                $laporan->hotel_kode = $hotelKode;
            }
            $laporan->save();
        } else {
            // Sinkronkan harga kamar, tipe kamar sesuai tarif, serta pastikan nomor kamar tiap orang selalu berbeda
            $folios = $saved['folios'];
            $pool = $hotel['room_pool'];
            $usedRoomsInSync = [];
            $roomsRepaired = false;

            foreach ($folios as $fIdx => &$folio) {
                $mIdx = (int) ($folio['member_idx'] ?? $fIdx);
                if (empty($folio['rate_overridden'])) {
                    $folio['rate'] = $personRates[$mIdx] ?? $fallbackPersonRate;
                }
                if (empty($folio['room_type_overridden'])) {
                    $folio['room_type'] = self::resolveRoomTypeByRate($hotelKode, (int) $folio['rate']);
                }

                if ($hotelKode === 'the_alana_sentul' && !empty($folio['guest_rows']) && is_array($folio['guest_rows'])) {
                    foreach ($folio['guest_rows'] as $gIdx => &$gRow) {
                        if (empty($gRow['rate_overridden'])) {
                            $gRow['rate'] = $personRates[$gIdx] ?? $fallbackPersonRate;
                        }
                        $grRoom = trim((string) ($gRow['room_no'] ?? ''));
                        if ($grRoom === '' || $grRoom === '-' || isset($usedRoomsInSync[$grRoom])) {
                            $gRow['room_no'] = $this->pickUniqueRoom($pool, $usedRoomsInSync, $hotelKode);
                            $roomsRepaired = true;
                        } else {
                            $usedRoomsInSync[$grRoom] = true;
                        }
                    }
                    unset($gRow);
                } else {
                    $curRoom = trim((string) ($folio['room_no'] ?? ''));
                    if ($curRoom === '' || $curRoom === '-' || isset($usedRoomsInSync[$curRoom])) {
                        $folio['room_no'] = $this->pickUniqueRoom($pool, $usedRoomsInSync, $hotelKode);
                        $roomsRepaired = true;
                    } else {
                        $usedRoomsInSync[$curRoom] = true;
                    }
                }
            }
            unset($folio);

            if ($roomsRepaired) {
                $saved['folios'] = $folios;
                $laporan->invoice_data = $saved;
                $laporan->save();
            }
        }

        // Susun rincian malam menginap (Nightly Breakdown) untuk setiap folio
        $hydratedFolios = [];
        foreach ($folios as $fIdx => $folio) {
            $rate = (int) ($folio['rate'] ?? $primaryRate);
            $nights = [];
            for ($n = 0; $n < $nightsCount; $n++) {
                $nightDate = $arrivalDate->copy()->addDays($n);
                $nextDate = $nightDate->copy()->addDay();
                $nights[] = [
                    'no'            => $n + 1,
                    'date_santika'  => $this->formatDateSantikaDash($nightDate),   // 20-Okt-2025
                    'date_swiss'    => $this->formatDateSwissShort($nightDate),    // 27-Des
                    'date_slash4'   => $nightDate->format('d/m/Y'),                // 01/09/2026
                    'date_slash2'   => $nightDate->format('d/m/y'),                // 20/10/25
                    'date_dash_num' => $nightDate->format('d-m-Y'),                // 20-01-2025
                    'date_eng_dash'  => $nightDate->format('d-M-Y'),                // 28-Sep-2026
                    'date_indo_full' => $this->laporanGenerator->formatTanggalId($nightDate), // 15 Desember 2025
                    'date_lynn'      => $nightDate->format('d - m -Y'),             // 10 - 04 -2025
                    'range_amantis'  => $nightDate->format('d-M-Y') . ' – ' . $nextDate->format('d-M-Y'),
                    'rate'           => $rate,
                ];
            }

            $totalAmount = $rate * $nightsCount;

            // Khusus The Alana Sentul: tabel multi-tamu dalam 1 Proforma Invoice
            $guestRows = [];
            if ($hotelKode === 'the_alana_sentul') {
                $rawRows = !empty($folio['guest_rows']) && is_array($folio['guest_rows'])
                    ? $folio['guest_rows']
                    : array_map(fn ($nm, $gi) => [
                        'guest_name' => self::cleanGuestName($nm),
                        'room_no'    => '-',
                        'rate'       => $rates[$gi] ?? $primaryRate,
                    ], $rawPelaksana, array_keys($rawPelaksana));

                $totalAmount = 0;
                foreach ($rawRows as $gi => $gr) {
                    $gRate = (int) ($gr['rate'] ?? ($rates[$gi] ?? $primaryRate));
                    $gAmt = $gRate * $nightsCount;
                    $totalAmount += $gAmt;
                    $guestRows[] = [
                        'arrival'    => $arrivalDate->format('d M Y'),
                        'departure'  => $departureDate->format('d M Y'),
                        'guest_name' => $gr['guest_name'] ?? 'Guest',
                        'nights'     => $nightsCount,
                        'room_no'    => $gr['room_no'] ?? '-',
                        'rate'       => $gRate,
                        'amount'     => $gAmt,
                    ];
                }
            }

            $roomNo = (string) ($folio['room_no'] ?? $hotel['room_pool'][0]);
            $firstDigit = preg_match('/^(\d)/', $roomNo, $m) ? $m[1] : '3';

            $hydratedFolios[] = array_merge($folio, [
                'index'              => $fIdx,
                'rate'               => $rate,
                'nights_count'       => $nightsCount,
                'nights'             => $nights,
                'guest_rows'         => $guestRows,
                'total_amount'       => $totalAmount,
                'total_in_words_en'  => self::numberToEnglishWords($totalAmount) . ' RUPIAH',
                'lantai_gecho'       => 'Lt' . $firstDigit . ' GB',
                // Berbagai format tanggal sesuai masing-masing template hotel
                'arr_santika'        => $this->formatDateSantikaSpace($arrivalDate),
                'dep_santika'        => $this->formatDateSantikaSpace($departureDate),
                'arr_swiss'          => $this->formatDateIndoDash($arrivalDate),
                'dep_swiss'          => $this->formatDateIndoDash($departureDate),
                'arr_slash4'         => $arrivalDate->format('d/m/Y'),
                'dep_slash4'         => $departureDate->format('d/m/Y'),
                'arr_slash2'         => $arrivalDate->format('d/m/y'),
                'dep_slash2'         => $departureDate->format('d/m/y'),
                'arr_eng_space'      => $arrivalDate->format('d M Y'),
                'dep_eng_space'      => $departureDate->format('d M Y'),
                'arr_eng_short'      => $arrivalDate->format('d M y'),
                'dep_eng_short'      => $departureDate->format('d M y'),
                'arr_eng_dash'       => $arrivalDate->format('d-M-Y'),
                'dep_eng_dash'       => $departureDate->format('d-M-Y'),
                'arr_santika_dash'   => $this->formatDateSantikaDash($arrivalDate),
                'dep_santika_dash'   => $this->formatDateSantikaDash($departureDate),
                'dep_indo_full'      => $this->laporanGenerator->formatTanggalId($departureDate),
                'arr_gecho'          => $this->formatDateGecho($arrivalDate) . ' - ' . ($folio['checkin_time'] ?? '13:14:22'),
                'dep_gecho'          => $this->formatDateGecho($departureDate) . ' - ' . ($folio['checkout_time'] ?? '11:48:15'),
                'printed_santika'    => $this->formatDateSantikaSpace($departureDate) . '  ' . ($folio['print_hm'] ?? '11:14'),
                'printed_alana'      => $arrivalDate->format('d M Y') . ' ' . ($folio['print_hm'] ?? '08:18'),
                'printed_alhambra'   => $departureDate->format('d/m/Y') . ' ' . ($folio['checkout_time'] ?? '12:01:01'),
                'printed_diara'      => $departureDate->format('d-M-y') . ' ' . ($folio['checkout_time'] ?? '11:35:42'),
                'printed_horison'    => $departureDate->format('d/m/Y') . ' ' . ($folio['print_hm'] ?? '11:24'),
                'printed_metland'    => $departureDate->format('d/m/Y') . ' ' . ($folio['print_hm'] ?? '11:20'),
                'printed_safin'      => $departureDate->format('d/m/Y') . ' ' . ($folio['print_hm'] ?? '12:15'),
                'printed_amantis'    => $departureDate->format('d-m-Y') . '  ' . ($folio['checkout_time'] ?? '11:27:22'),
                'printed_novotel'    => $departureDate->format('d/m/Y') . ' ' . ($folio['print_hm'] ?? '10:41'),
                'fol_created_amantis'=> $arrivalDate->copy()->subDays(3)->format('d-M-Y'),
            ]);
        }

        $pelaksanaRatesInfo = [];
        foreach ($rawPelaksana as $pIdx => $pNama) {
            $pelaksanaRatesInfo[] = [
                'index'      => $pIdx,
                'raw_name'   => $pNama,
                'clean_name' => self::cleanGuestName($pNama),
                'rate'       => $personRates[$pIdx] ?? $primaryRate,
                'rate_fmt'   => number_format($personRates[$pIdx] ?? $primaryRate, 0, ',', '.'),
            ];
        }

        return [
            'laporan_id'      => $docId,
            'hotel_kode'      => $hotelKode,
            'hotel'           => $hotel,
            'logos'           => $this->resolveHotelLogos($hotel, $useBase64Logos),
            'room_mode'       => $roomMode,
            'primary_rate'    => $primaryRate,
            'has_multi_rates' => $hasDistinctRates,
            'pelaksana_rates' => $pelaksanaRatesInfo,
            'harga_display'   => self::formatInputRate($laporan->harga_kamar ?: $personRates),
            'arrival_raw'    => $arrivalDate->format('Y-m-d'),
            'departure_raw'  => $departureDate->format('Y-m-d'),
            'arrival_id'     => $this->laporanGenerator->formatTanggalId($arrivalDate),
            'departure_id'   => $this->laporanGenerator->formatTanggalId($departureDate),
            'nights_count'   => $nightsCount,
            'tempat_tujuan'  => $laporan->tempat_tujuan ?: '-',
            'maksud_tujuan'  => $laporan->maksud_tujuan ?: 'Kegiatan Perjalanan Dinas',
            'folios'         => $hydratedFolios,
        ];
    }

    /**
     * Menghasilkan daftar folio dengan nomor invoice unik & variasi nomor kamar natural.
     */
    private function generateFolios(
        string $hotelKode,
        array $hotel,
        array $rawPelaksana,
        array $rates,
        string $roomMode,
        Carbon $arrivalDate,
        Carbon $departureDate,
        array &$usedNumbers
    ): array {
        $primaryRate = $rates[0] ?? (int) $hotel['default_rate'];

        // 1. Khusus The Alana Sentul: 1 lembar Proforma Invoice merangkum seluruh pelaksana dalam tabel
        if ($hotelKode === 'the_alana_sentul') {
            $nums = $this->mintUniqueHotelNumbers($hotelKode, $arrivalDate, $usedNumbers);
            $guestRows = [];
            $roomPool = $hotel['room_pool'];
            shuffle($roomPool);
            $assignedRooms = [];

            foreach ($rawPelaksana as $idx => $nama) {
                $guestRows[] = [
                    'raw_name'   => $nama,
                    'guest_name' => self::cleanGuestName($nama),
                    'title'      => self::detectTitle($nama),
                    'room_no'    => $this->pickUniqueRoom($roomPool, $assignedRooms, $hotelKode),
                    'rate'       => $rates[$idx] ?? $primaryRate,
                ];
            }

            $leadClean = $guestRows[0]['guest_name'] ?? 'Pelaksana';
            $cashier = $hotel['cashiers'][array_rand($hotel['cashiers'])];

            return [[
                'guest_name'       => $leadClean,
                'secondary_guest'  => '',
                'title'            => $guestRows[0]['title'] ?? 'Mr',
                'secondary_title'  => 'Mr',
                'company'          => 'KEMENTERIAN PERTANIAN RI',
                'room_no'          => $guestRows[0]['room_no'] ?? '-',
                'room_type'        => self::resolveRoomTypeByRate($hotelKode, $primaryRate),
                'adults'           => count($rawPelaksana),
                'rate'             => $primaryRate,
                'invoice_no'       => $nums['invoice_no'],
                'folio_no'         => $nums['folio_no'],
                'res_code'         => $nums['res_code'],
                'reference_no'     => $nums['reference_no'],
                'cashier'          => $cashier,
                'print_hm'         => sprintf('%02d:%02d', random_int(8, 11), random_int(5, 55)),
                'checkin_time'     => sprintf('%02d:%02d:%02d', random_int(13, 15), random_int(10, 58), random_int(10, 58)),
                'checkout_time'    => sprintf('%02d:%02d:%02d', random_int(11, 12), random_int(1, 50), random_int(10, 58)),
                'guest_rows'       => $guestRows,
            ]];
        }

        // 2. Pengelompokan pelaksana ke folio:
        // - Bawaan ('auto' dan 'per_orang'): selalu 1 folio & 1 kamar unik per pelaksana
        // - Mode 'twin' (jika dipilih manual): pasangkan maks 2 orang sekamar (gender & tarif sama)
        $groups = [];
        if ($roomMode === 'twin') {
            $buffer = [];
            foreach ($rawPelaksana as $idx => $nama) {
                $title = self::detectTitle($nama);
                $rVal = $rates[$idx] ?? $primaryRate;
                if (!empty($buffer) && ($buffer[0]['title'] !== $title || $buffer[0]['rate'] !== $rVal || count($buffer) >= 2)) {
                    $groups[] = $buffer;
                    $buffer = [];
                }
                $buffer[] = ['idx' => $idx, 'nama' => $nama, 'title' => $title, 'rate' => $rVal];
            }
            if (!empty($buffer)) {
                $groups[] = $buffer;
            }
        } else {
            foreach ($rawPelaksana as $idx => $nama) {
                $groups[] = [['idx' => $idx, 'nama' => $nama, 'title' => self::detectTitle($nama), 'rate' => $rates[$idx] ?? $primaryRate]];
            }
        }

        // 3. Penentuan Nomor Kamar: selalu berbeda antar orang/kamar dalam 1 perjalanan dinas
        $pool = $hotel['room_pool'];
        shuffle($pool);
        $assignedRooms = [];
        $folios = [];

        foreach ($groups as $gIdx => $members) {
            $nums = $this->mintUniqueHotelNumbers($hotelKode, $arrivalDate, $usedNumbers);
            $firstMember = $members[0];
            $secondMember = $members[1] ?? null;
            $memberRate = $rates[$firstMember['idx']] ?? $primaryRate;
            $roomNo = $this->pickUniqueRoom($pool, $assignedRooms, $hotelKode);

            $cashier = $hotel['cashiers'][array_rand($hotel['cashiers'])];
            $adultsCount = count($members) > 1 ? count($members) : (random_int(1, 100) <= 55 ? 2 : 1);

            $folios[] = [
                'member_idx'       => $firstMember['idx'],
                'guest_name'       => self::cleanGuestName($firstMember['nama']),
                'secondary_guest'  => $secondMember ? self::cleanGuestName($secondMember['nama']) : '',
                'title'            => $firstMember['title'],
                'secondary_title'  => $secondMember ? $secondMember['title'] : 'Mr',
                'company'          => 'KEMENTERIAN PERTANIAN',
                'room_no'          => $roomNo,
                'room_type'        => self::resolveRoomTypeByRate($hotelKode, $memberRate),
                'adults'           => $adultsCount,
                'rate'             => $memberRate,
                'invoice_no'       => $nums['invoice_no'],
                'folio_no'         => $nums['folio_no'],
                'res_code'         => $nums['res_code'],
                'reference_no'     => $nums['reference_no'],
                'cashier'          => $cashier,
                'print_hm'         => sprintf('%02d:%02d', random_int(10, 12), random_int(4, 54)),
                'checkin_time'     => sprintf('%02d:%02d:%02d', random_int(12, 15), random_int(10, 58), random_int(10, 58)),
                'checkout_time'    => sprintf('%02d:%02d:%02d', random_int(11, 12), random_int(1, 48), random_int(10, 58)),
            ];
        }

        return $folios;
    }

    /**
     * Memetakan tarif kamar per malam ke tipe kamar otentik sesuai hotelnya.
     */
    public static function resolveRoomTypeByRate(string $hotelKode, int $rate): string
    {
        $catalog = self::hotelCatalog();
        $hotel = $catalog[$hotelKode] ?? null;
        if (!$hotel) {
            return 'Deluxe Room';
        }

        foreach (($hotel['room_tiers'] ?? []) as $tier) {
            if ($rate <= (int) ($tier['max'] ?? PHP_INT_MAX)) {
                return (string) $tier['label'];
            }
        }

        return (string) ($hotel['room_type'] ?? 'Deluxe Room');
    }

    /**
     * Memilih nomor kamar unik dari pool hotel (dan mensintesis nomor kamar valid bila pelaksana > ukuran pool).
     */
    private function pickUniqueRoom(array $pool, array &$usedRooms, string $hotelKode): string
    {
        foreach ($pool as $candidate) {
            $roomStr = (string) $candidate;
            if (!isset($usedRooms[$roomStr])) {
                $usedRooms[$roomStr] = true;
                return $roomStr;
            }
        }

        $isFourDigit = in_array($hotelKode, [
            'santika_blitar',
            'swiss_belinn_malang',
            'santika_garut',
            'alhambra_tasikmalaya',
            'novotel_karawang',
        ], true);

        for ($attempt = 0; $attempt < 200; $attempt++) {
            $floor = random_int(2, 6);
            $unit = random_int(1, 28);
            $synth = $isFourDigit
                ? sprintf('%d0%02d', $floor, $unit)
                : sprintf('%d%02d', $floor, $unit);
            if (!isset($usedRooms[$synth])) {
                $usedRooms[$synth] = true;
                return $synth;
            }
        }

        $fallback = (string) (300 + count($usedRooms) + 1);
        $usedRooms[$fallback] = true;
        return $fallback;
    }

    /**
     * Menghasilkan nomor Invoice / Folio / Bill unik sesuai format otentik masing-masing hotel.
     */
    private function mintUniqueHotelNumbers(string $hotelKode, Carbon $arrivalDate, array &$usedNumbers): array
    {
        $yr2 = $arrivalDate->format('y');
        $yr4 = $arrivalDate->format('Y');
        $mo2 = $arrivalDate->format('m');

        for ($attempt = 0; $attempt < 200; $attempt++) {
            $invoiceNo = '';
            $folioNo = '';
            $resCode = '';
            $refNo = '';

            switch ($hotelKode) {
                case 'santika_blitar':
                case 'santika_garut':
                    $invoiceNo = 'G ' . random_int(1851000, 1949999);
                    $folioNo   = (string) random_int(8381000, 8499999);
                    break;

                case 'swiss_belinn_malang':
                    $folioNo   = (string) random_int(10760000, 10899999);
                    $invoiceNo = $folioNo;
                    break;

                case 'aston_pekalongan':
                    $invoiceNo = (string) random_int(538000, 569999);
                    $folioNo   = $invoiceNo;
                    $resCode   = (string) random_int(972000, 998999);
                    break;

                case 'the_alana_sentul':
                    $invoiceNo = 'RPO' . $yr2 . '00' . random_int(4100, 9899);
                    $folioNo   = $invoiceNo;
                    $chars     = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    $codeStr   = '';
                    for ($i = 0; $i < 8; $i++) {
                        $codeStr .= $chars[random_int(0, strlen($chars) - 1)];
                    }
                    $resCode = $codeStr . '.1';
                    break;

                case 'primebiz_tegal':
                    $invoiceNo = 'PBZ/' . $yr4 . '/' . random_int(10200, 19899);
                    $folioNo   = $invoiceNo;
                    break;

                case 'alhambra_tasikmalaya':
                    $invoiceNo = (string) random_int(1452000, 1498999);
                    $folioNo   = $invoiceNo;
                    break;

                case 'diara_cileungsi':
                    $invoiceNo = 'HF/' . random_int(21100, 24999);
                    $folioNo   = $invoiceNo;
                    $refNo     = sprintf(
                        'PEDCBCA/%s/%05d (BCA QRIS 000108/%06d)',
                        $yr4,
                        random_int(1200, 8900),
                        random_int(1500, 9800)
                    );
                    break;

                case 'horison_pangandaran':
                    $invoiceNo = (string) random_int(6410, 8990);
                    $folioNo   = $invoiceNo;
                    break;

                case 'metland_kertajati':
                    $invoiceNo = random_int(678000, 695999) . ' / ' . random_int(2, 6);
                    $folioNo   = $invoiceNo;
                    break;

                case 'safin_pati':
                    $invoiceNo = random_int(121500, 129899) . ' / ' . random_int(2, 6);
                    $folioNo   = $invoiceNo;
                    break;

                case 'amantis_demak':
                    $folioNo   = 'FL.000' . random_int(16100, 24899);
                    $invoiceNo = $folioNo;
                    break;

                case 'cordela_suites':
                    $num       = random_int(34200, 42899);
                    $folioNo   = sprintf('%010d', $num);
                    $invoiceNo = $folioNo;
                    $refNo     = sprintf('%010d', $num + random_int(2800, 3400));
                    break;

                case 'novotel_karawang':
                    $invoiceNo = random_int(291500, 309899) . ' / ' . random_int(2, 6);
                    $folioNo   = $invoiceNo;
                    $resCode   = (string) random_int(269000, 288999);
                    break;

                case 'shine_bnb_cianjur':
                    $folioNo   = 'FL.14' . sprintf('%06d', random_int(1000, 99999));
                    $invoiceNo = $folioNo;
                    break;

                case 'horison_tasikmalaya':
                    $invoiceNo = (string) random_int(6410, 8990);
                    $folioNo   = $invoiceNo;
                    break;

                case 'arista_palembang':
                    $invoiceNo = sprintf('%010d', random_int(31000, 39999));
                    $folioNo   = $invoiceNo;
                    break;

                case 'grand_trisula_indramayu':
                    $folioNo   = (string) random_int(2800, 3999);
                    $invoiceNo = $folioNo;
                    break;

                case 'lynn_serang':
                    $invoiceNo = $arrivalDate->format('Ymd') . random_int(1, 9);
                    $folioNo   = $invoiceNo;
                    break;

                case 'grand_dian_slawi':
                    $invoiceNo = 'BO-' . sprintf('%09d', random_int(60100000, 69999999));
                    $folioNo   = $invoiceNo;
                    break;

                case 'harmoni_tasikmalaya':
                    $invoiceNo = 'INV/' . $yr4 . '/' . $mo2 . '/' . sprintf('%07d', random_int(18000, 29999));
                    $folioNo   = $invoiceNo;
                    break;

                case 'gecho_inn_jepara':
                default:
                    $invoiceNo = 'CK' . $yr2 . $mo2 . sprintf('%04d', random_int(105, 890));
                    $folioNo   = $invoiceNo;
                    break;
            }

            if (!isset($usedNumbers[$invoiceNo]) && !isset($usedNumbers[$folioNo])) {
                $usedNumbers[$invoiceNo] = true;
                $usedNumbers[$folioNo] = true;
                return [
                    'invoice_no'   => $invoiceNo,
                    'folio_no'     => $folioNo,
                    'res_code'     => $resCode,
                    'reference_no' => $refNo,
                ];
            }
        }

        $fallback = strtoupper(substr(md5(uniqid('', true)), 0, 8));
        $usedNumbers[$fallback] = true;
        return [
            'invoice_no'   => $fallback,
            'folio_no'     => $fallback,
            'res_code'     => '',
            'reference_no' => '',
        ];
    }

    /**
     * Kumpulkan seluruh nomor invoice & folio yang sudah pernah dipakai di database
     * agar tidak pernah ada nomor invoice kembar.
     */
    private function collectUsedInvoiceNumbers(string $excludeLaporanId = ''): array
    {
        $used = [];
        try {
            $all = Laporan::select(['_id', 'invoice_data'])->get();
            foreach ($all as $doc) {
                if ((string) $doc->_id === $excludeLaporanId) {
                    continue;
                }
                $inv = $doc->invoice_data;
                if (!is_array($inv) || empty($inv['folios']) || !is_array($inv['folios'])) {
                    continue;
                }
                foreach ($inv['folios'] as $f) {
                    if (!empty($f['invoice_no'])) {
                        $used[(string) $f['invoice_no']] = true;
                    }
                    if (!empty($f['folio_no'])) {
                        $used[(string) $f['folio_no']] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Aman jika koleksi kosong
        }
        return $used;
    }

    /**
     * Bersihkan gelar akademik dari nama pegawai untuk tampilan Guest Name pada invoice hotel.
     */
    public static function cleanGuestName(string $nama): string
    {
        $s = trim($nama);
        if ($s === '') {
            return 'Guest';
        }

        // Hapus gelar depan umum (Ir., Drs., Dra., Dr., Prof., H., Hj.)
        $s = preg_replace('/^(Prof\.?\s*|Dr\.?\s*|Drs\.?\s*|Dra\.?\s*|Ir\.?\s*|H\.?\s+|Hj\.?\s+)+/iu', '', $s);

        // Hapus gelar belakang setelah koma pertama
        if (str_contains($s, ',')) {
            $parts = explode(',', $s);
            $s = trim($parts[0]);
        }

        // Hapus gelar belakang tanpa koma hanya jika berformat singkatan gelar eksplisit (ber-titik atau HURUF BESAR pendek)
        $s = preg_replace('/\s+(S\.[A-Za-z.]+|M\.[A-Za-z.]+|A\.Md\.[A-Za-z.]*|Ph\.D\.?|ST|MT|SE|MM|SP|MP|SH|MH)$/u', '', $s);

        return trim($s) ?: trim($nama);
    }

    /**
     * Deteksi sapaan Mr / Mrs otomatis berdasarkan nama depan Indonesia.
     */
    public static function detectTitle(string $nama): string
    {
        $lower = mb_strtolower($nama, 'UTF-8');
        if (preg_match('/\b(dra\.?|hj\.?|ny\.?)\b/u', $lower)) {
            return 'Mrs';
        }

        $femaleTokens = [
            'siti', 'sri', 'dewi', 'putri', 'ayu', 'rina', 'maya', 'noneng', 'wulan', 'dinda',
            'cantik', 'nurul', 'fitri', 'fitria', 'indah', 'ratna', 'kartika', 'lestari', 'nabila',
            'annisa', 'anisa', 'nisa', 'tri wahyuni', 'wahyuni', 'indah', 'dian', 'eka putri',
            'novi', 'novita', 'rita', 'rani', 'rini', 'desi', 'desy', 'yuli', 'yulia', 'lia',
            'mega', 'meilani', 'melani', 'intan', 'mutia', 'mutiara', 'nadia', 'nadya', 'amelia',
            'rizka', 'riska', 'ika', 'endang', 'retno', 'widya', 'ningrum', 'kusumawardhani',
            'susanti', 'handayani', 'rahayu', 'setiawati', 'kurniawati', 'anggraini', 'anggraeni',
        ];

        foreach ($femaleTokens as $ft) {
            if (preg_match('/\b' . preg_quote($ft, '/') . '\b/u', $lower)) {
                return 'Mrs';
            }
        }

        return 'Mr';
    }

    /**
     * Konversi angka ke bahasa Inggris untuk baris `In Word` pada Guest Folio Novotel Karawang.
     */
    public static function numberToEnglishWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
            15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];
        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
        ];
        $scales = ['', 'Thousand', 'Million', 'Billion'];

        $convertUnderThousand = function (int $n) use ($ones, $tens): string {
            $parts = [];
            if ($n >= 100) {
                $parts[] = $ones[intdiv($n, 100)] . ' Hundred';
                $n %= 100;
            }
            if ($n >= 20) {
                $t = $tens[intdiv($n, 10)];
                $o = $ones[$n % 10];
                $parts[] = $o !== '' ? ($t . ' ' . $o) : $t;
            } elseif ($n > 0) {
                $parts[] = $ones[$n];
            }
            return implode(' ', $parts);
        };

        $chunks = [];
        $scaleIdx = 0;
        $rem = abs($number);

        while ($rem > 0) {
            $chunk = $rem % 1000;
            if ($chunk > 0) {
                $chunkWords = $convertUnderThousand($chunk);
                $scaleWord = $scales[$scaleIdx] ?? '';
                array_unshift($chunks, trim($chunkWords . ' ' . $scaleWord));
            }
            $rem = intdiv($rem, 1000);
            $scaleIdx++;
        }

        return implode(' ', $chunks);
    }

    /**
     * Resolve URL atau Base64 Data URI untuk logo & stempel hotel (agar DomPDF 100% tajam tanpa remote fetch).
     */
    private function resolveHotelLogos(array $hotel, bool $useBase64): array
    {
        $out = [
            'main' => $this->imageUrlOrDataUri($hotel['logo'] ?? '', $useBase64),
        ];

        foreach (($hotel['extra_logos'] ?? []) as $key => $fileName) {
            $out[$key] = $this->imageUrlOrDataUri($fileName, $useBase64);
        }

        return $out;
    }

    private function imageUrlOrDataUri(string $fileName, bool $useBase64): ?string
    {
        if ($fileName === '') {
            return null;
        }
        $fullPath = public_path('images/hotels/' . $fileName);
        if (!file_exists($fullPath)) {
            return null;
        }
        if (!$useBase64) {
            return asset('images/hotels/' . $fileName);
        }
        $raw = @file_get_contents($fullPath);
        if ($raw === false) {
            return null;
        }
        return 'data:image/png;base64,' . base64_encode($raw);
    }

    private function formatDateSantikaSpace(Carbon $d): string
    {
        $bln = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('Y');
    }

    private function formatDateSantikaDash(Carbon $d): string
    {
        $bln = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $d->format('d') . '-' . $bln[(int) $d->format('n')] . '-' . $d->format('Y');
    }

    private function formatDateSwissShort(Carbon $d): string
    {
        $bln = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $d->format('d') . '-' . $bln[(int) $d->format('n')];
    }

    private function formatDateIndoDash(Carbon $d): string
    {
        $bln = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return $d->format('d') . '-' . $bln[(int) $d->format('n')] . '-' . $d->format('Y');
    }

    private function formatDateGecho(Carbon $d): string
    {
        $bln = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return $d->format('d') . ' ' . $bln[(int) $d->format('n')] . ' ' . $d->format('y');
    }
}
