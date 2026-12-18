<?php

namespace Database\Seeders;

use App\Models\Dealer;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data awal wilayah dari BRD (Table 5 Data Kecamatan & Table 6 Nama Dealer).
 * Aman dijalankan berulang: data yang sudah ada tidak digandakan.
 * Catatan: "SOBANG2" dan "CIBEBER2" di BRD ditulis "SOBANG"/"CIBEBER" karena
 * nama kecamatan cukup unik per kabupaten.
 */
class WilayahSeeder extends Seeder
{
    private const KABUPATEN = [
        // kode => [tipe, nama]
        '3601' => ['kabupaten', 'Pandeglang'],
        '3602' => ['kabupaten', 'Lebak'],
        '3604' => ['kabupaten', 'Serang'],
        '3672' => ['kota', 'Cilegon'],
        '3674' => ['kota', 'Serang'],
    ];

    private const KECAMATAN = [
        '3601' => ['SOBANG', 'MAJASARI', 'PANDEGLANG', 'CIMANUK', 'KORONCONG', 'KADUHEJO', 'KARANG TANJUNG', 'PANIMBANG', 'MEKARJAYA', 'JIPUT', 'MANDALAWANGI', 'MUNJUL', 'SAKETI', 'BOJONG', 'CADASARI', 'PAGELARAN', 'BANJAR', 'CIPEUCANG', 'CIKEDAL', 'SUKARESMI', 'CISATA', 'CIGEULIS', 'MENES', 'CARITA', 'PULOSARI', 'ANGSANA', 'PICUNG', 'SUMUR', 'CIBITUNG', 'SINDANGRESMI', 'CIMANGGU', 'CIBALIUNG', 'CIKEUSIK', 'LABUAN', 'PATIA'],
        '3602' => ['CILELES', 'BANJARSARI', 'CIMARGA', 'WARUNGGUNUNG', 'SOBANG', 'MALINGPING', 'CURUGBITUNG', 'CIKULUR', 'CIPANAS', 'SAJIRA', 'RANGKASBITUNG', 'CIBADAK', 'CIHARA', 'LEUWIDAMAR', 'CIRINTEN', 'KALANGANYAR', 'PANGGARANGAN', 'MUNCANG', 'MAJA', 'WANASALAM', 'LEBAK GEDONG', 'GUNUNG KENCANA', 'BOJONGMANIK', 'CIBEBER', 'CIJAKU', 'BAYAH', 'CILOGRANG', 'CIGEMBLONG'],
        '3604' => ['TUNJUNG TEJA', 'PETIR', 'KOPO', 'BAROS', 'CIKANDE', 'BANDUNG', 'KRAGILAN', 'KRAMATWATU', 'CIKEUSAL', 'PADARINCANG', 'CIRUAS', 'CIOMAS', 'BINUANG', 'TIRTAYASA', 'PONTANG', 'WARINGIN KURUNG', 'KIBIN', 'CINANGKA', 'GUNUNG SARI', 'PABUARAN', 'LEBAK WANGI', 'PULO AMPEL', 'TANARA', 'JAWILAN', 'PAMARAYAN', 'MANCAK', 'BOJONEGARA', 'CARENANG', 'ANYAR'],
        '3672' => ['JOMBANG', 'CITANGKIL', 'GEROGOL', 'CIBEBER', 'PURWAKARTA', 'CILEGON', 'CIWANDAN', 'PULOMERAK'],
        '3674' => ['SERANG', 'CIPOCOK JAYA', 'KASEMEN', 'TAKTAKAN', 'CURUG', 'WALANTAKA'],
    ];

    private const DEALER = [
        // nama => kode kabupaten
        'PT. CIKANDE MOTOR' => '3604',
        'CV. Anugerah Hasta Mandiri' => '3604',
        'PT. Fajar Mandiri' => '3604',
        'Pontang Perkasa' => '3604',
        'PT. Sendang Bersama' => '3604',
        'PT. KJM Cab Ayani' => '3674',
        'PT. KJM Cab Ciceri' => '3674',
        'PT. Kemakmuran Jaya Mulia' => '3674',
        'PT. Astra International Tbk' => '3672',
        'PT. Citra Megah Sentosa' => '3672',
        'PT. Mandiri SK PCI' => '3672',
        'Citra Megah Sentosa Ciwandan' => '3672',
        'PT. Mandiri SK Simpang' => '3672',
        'PT. Selaras Maju Sentosa Pdg' => '3601',
        'PT. Mitra Panglima Sejahtera I' => '3601',
        'PT. Banten Bakti Motor' => '3601',
        'PT. Mitra Panimbang Sejahtera' => '3601',
        'PT. Mitra Panglima Sejahtera II' => '3601',
        'PT. Primadelta Starlestari I' => '3602',
        'PT. Sentra Surya Abadi' => '3602',
        'PT. Selaras Maju Sentosa Rngk' => '3602',
        'PT. Astra Internasional TBK-HSO Cab Bayah' => '3602',
        'PT. Banten Bakti Motor 2' => '3602',
        'PT. Primadelta Starlestari II' => '3602',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $kabIds = [];
            foreach (self::KABUPATEN as $code => [$type, $name]) {
                $kab = Kabupaten::firstOrCreate(['code' => $code], ['type' => $type, 'name' => $name]);
                $kabIds[$code] = $kab->id;
            }

            foreach (self::KECAMATAN as $code => $names) {
                foreach ($names as $name) {
                    Kecamatan::firstOrCreate(['kabupaten_id' => $kabIds[$code], 'name' => $name]);
                }
            }

            foreach (self::DEALER as $name => $code) {
                Dealer::firstOrCreate(['name' => $name], ['kabupaten_id' => $kabIds[$code]]);
            }
        });

        $this->command?->info(sprintf(
            'Wilayah: %d kabupaten/kota, %d kecamatan, %d dealer.',
            Kabupaten::count(), Kecamatan::count(), Dealer::count()
        ));
    }
}