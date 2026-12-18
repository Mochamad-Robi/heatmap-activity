<?php

namespace Database\Seeders;

use App\Enums\MarketType;
use App\Models\MarketReference;
use Illuminate\Database\Seeder;

/** Data awal Data Market dari BRD (Table 1–4). Aman dijalankan berulang. */
class MarketReferenceSeeder extends Seeder
{
    private const DATA = [
        'economic_driven' => [
            'Industri Pengolahan',
            'Perdagangan Besar dan Eceran; Reparasi Mobil dan Sepeda Motor',
            'Konstruksi',
            'Pertanian, Kehutanan, dan Perikanan',
            'Real Estate',
            'Transportasi dan Pergudangan',
            'Penyediaan Akomodasi dan Makan Minum',
            'Administrasi Pemerintahan, Pertahanan dan Jaminan Sosial Wajib',
            'Jasa Pendidikan',
            'Jasa Keuangan dan Asuransi',
            'Pengadaan Listrik dan Gas',
            'Jasa lainnya',
            'Informasi dan Komunikasi',
            'Jasa Kesehatan dan Kegiatan Sosial',
            'Pertambangan dan Penggalian',
            'Jasa Perusahaan',
            'Pengadaan Air, Pengelolaan Sampah, Limbah dan Daur Ulang',
        ],
        'jenis_motor' => [
            'CB150 VERZA', 'CRF150', 'REVO', 'SUPRA X125', 'SONIC', 'SUPRA 150', 'CBR 150', 'CB150R',
            'CB150X', 'CBR 250', 'BEAT SPORTY', 'BEAT STREET', 'Scoopy', 'PCX', 'VARIO 160', 'GENIO',
            'ADV 160', 'VARIO 125', 'EM1 e:', 'STYLO 160', 'CRF250RALLY', 'FORZA', 'ICON e:', 'SUPER CUB', 'CUV e:',
        ],
        'jenis_pekerjaan' => [
            'Dokter', 'Grup', 'Guru/Dosen', 'Ibu Rumah Tangga', 'Lain-Lain', 'Mahasiswa/Pelajar', 'Nelayan',
            'Ojek', 'Pegawai Negeri', 'Pegawai Swasta', 'Pegawai Swasta, Industri', 'Pegawai Swasta, Jasa',
            'Pegawai Swasta, Konstruksi', 'Pegawai Swasta, Perdagangan (Retail)', 'Pegawai Swasta, Pertambangan',
            'Pegawai Swasta, Pertanian/Perkebunan/Kehutanan/Perikanan/Peternakan', 'Pengacara', 'Petani',
            'Petani/Nelayan', 'TNI/Polri', 'Wartawan', 'Wiraswasta/Pedagang, Industri', 'Wiraswasta/Pedagang, Jasa',
            'Wiraswasta/Pedagang, Konstruksi', 'Wiraswasta/Pedagang, Perdagangan (Retail)',
            'Wiraswasta/Pedagang, Pertambangan',
            'Wiraswasta/Pedagang, Pertanian/Perkebunan/Kehutanan/Perikanan/Peternakan',
        ],
        'fincoy' => ['Cash', 'ADIRA', 'FIF', 'OTO', 'MCF', 'BCA FINANCE', 'MUF', 'IMFI'],
    ];

    public function run(): void
    {
        foreach (self::DATA as $type => $names) {
            foreach ($names as $i => $name) {
                MarketReference::firstOrCreate(
                    ['type' => $type, 'name' => $name],
                    ['sort_order' => $i + 1],
                );
            }
        }

        $counts = [];
        foreach (MarketType::cases() as $t) {
            $counts[] = $t->label() . ' ' . MarketReference::query()->ofType($t)->count();
        }
        $this->command?->info('Data Market: ' . implode(', ', $counts) . '.');
    }
}