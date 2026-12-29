<?php

namespace Database\Seeders;

use App\Models\Growth\Vision;
use App\Models\User;
use App\Services\Growth\GrowthProgressService;
use App\Services\Growth\Mandala2027;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class HasanMandala2027Seeder extends Seeder
{
    private const OWNER = 'admin@synbarra.com';

    private const PLAN = [
        ['Global Career', 'Laptop', '#006557', 'Dapatkan kontrak remote internasional', [
            ['Professional English CV', 'Selesaikan CV bahasa Inggris standar internasional, ramah ATS, dengan hasil kerja terukur.', 1, 'CV', '01-15'],
            ['LinkedIn Optimization', 'Lengkapi headline, About, pengalaman, keahlian dan tautan portofolio dalam bahasa Inggris.', 1, 'profil', '01-20'],
            ['GitHub Portfolio', 'Publikasikan 3 proyek teknis dengan README, demo, pengujian dan penjelasan keputusan desain.', 3, 'proyek', '03-31'],
            ['International Remote Job Research', 'Catat 50 perusahaan internasional yang menerima pekerja remote dari Indonesia, beserta posisi dan kontak.', 50, 'perusahaan', '02-28'],
            ['Consistent Job Applications', 'Mulai Maret setelah CV, profil dan daftar perusahaan siap. Kirim 8–10 lamaran berkualitas per minggu. Hitung minggu dengan minimal 8 lamaran yang disesuaikan.', 44, 'minggu tercapai', '12-31', '03-01'],
            ['Technical Interview Preparation', 'Jalani 20 simulasi wawancara teknis. Catat umpan balik dan perbaiki jawaban setelah tiap sesi.', 20, 'simulasi'],
            ['International Networking', 'Bangun 50 koneksi profesional relevan dengan perekrut, engineer atau hiring manager internasional.', 50, 'koneksi'],
            ['International Job Offer', 'Dapatkan minimal satu penawaran kerja atau kontrak remote internasional tertulis.', 1, 'penawaran'],
        ]],
        ['English Mastery', 'MessageCircle', '#005C78', 'Pimpin percakapan profesional 30 menit dalam bahasa Inggris', [
            ['Daily Listening', 'Dengarkan podcast atau rekaman meeting 30 menit setiap hari. Catat akumulasi jam, 182,5 jam untuk 365 hari.', 182.5, 'jam'],
            ['Daily Speaking', 'Latih speaking 20 menit setiap hari. Hitung maksimal satu sesi per hari.', 365, 'sesi'],
            ['Technical Vocabulary', 'Pelajari 500 kata dan frasa profesional. Gunakan masing-masing dalam contoh kalimat teknis atau bisnis.', 500, 'kata dan frasa'],
            ['Shadowing Practice', 'Tirukan pengucapan dan intonasi penutur selama 15 menit setiap hari. Catat satu sesi per hari.', 365, 'sesi'],
            ['Grammar Improvement', 'Tuntaskan satu kursus grammar terstruktur beserta latihan dan evaluasi akhirnya.', 1, 'kursus', '06-30'],
            ['Technical Conversation', 'Jelaskan konsep pemrograman dalam bahasa Inggris 3 kali per minggu. Catat sesi dan umpan balik.', 156, 'sesi'],
            ['Mock Interview', 'Selesaikan minimal 2 simulasi wawancara bahasa Inggris per bulan. Catat hasil tiap sesi.', 24, 'simulasi'],
            ['English Assessment', 'Evaluasi listening dan speaking setiap bulan. Pada evaluasi terakhir, ikuti meeting profesional 30 menit dengan percaya diri.', 12, 'evaluasi bulanan'],
        ]],
        ['Technical Excellence', 'Code2', '#C6F1D3', 'Tingkatkan kualitas dan kemampuan pengiriman aplikasi', [
            ['Advanced Laravel', 'Terapkan dan uji 4 perbaikan Laravel: arsitektur, keamanan, queue dan performa. Dokumentasikan hasil tiap perbaikan.', 4, 'perbaikan'],
            ['Modern Frontend', 'Bangun satu fitur Vue.js dan satu fitur React dengan komponen teruji dan arsitektur frontend terdokumentasi.', 2, 'fitur'],
            ['React Native Development', 'Selesaikan, uji dan deploy aplikasi mobile Amtech EV. Verifikasi rilis pada perangkat pengguna.', 1, 'rilis'],
            ['System Design', 'Pelajari dan dokumentasikan 6 studi kasus system design beserta diagram, batasan dan alternatif desain.', 6, 'studi kasus'],
            ['Database Optimization', 'Dokumentasikan 3 latihan: optimasi SQL, indexing dan arsitektur database. Bandingkan hasil sebelum dan sesudah.', 3, 'latihan'],
            ['DevOps & Infrastructure', 'Lakukan 5 praktik terverifikasi: Linux, Docker, Nginx, CI/CD dan deployment dengan rollback.', 5, 'praktik'],
            ['AI Integration', 'Bangun 2 fitur aplikasi berbasis AI untuk kebutuhan pengguna nyata. Uji hasil dan biaya tiap fitur.', 2, 'fitur'],
            ['Engineering Documentation', 'Tulis 3 studi kasus teknis profesional dengan masalah, keputusan, implementasi dan metrik hasil.', 3, 'studi kasus'],
        ]],
        ['Synbarra Business', 'Building2', '#16458B', 'Omzet Rp250 juta dan 3–5 klien baru', [
            ['Client Acquisition', 'Dapatkan 3–5 klien baru dengan kebutuhan, anggaran dan kesepakatan kerja yang jelas. Target minimum 3.', 3, 'klien'],
            ['Client Retention', 'Hubungi klien aktif setiap bulan untuk meninjau kepuasan, kebutuhan lanjutan dan tindak lanjut layanan.', 12, 'bulan ditinjau'],
            ['Professional Portfolio', 'Publikasikan minimal 3 studi kasus bisnis dengan persetujuan klien dan dampak terukur.', 3, 'studi kasus'],
            ['Business Development', 'Adakan 10 meeting B2B berkualitas per bulan. Catat kebutuhan, pengambil keputusan dan langkah berikutnya.', 120, 'meeting'],
            ['Pricing Strategy', 'Tinjau harga proyek dan paket maintenance berulang berdasarkan biaya, margin dan cakupan layanan.', 2, 'kategori harga'],
            ['Business SOP', 'Dokumentasikan dan uji SOP penjualan, pengembangan, deployment dan maintenance.', 4, 'SOP'],
            ['Delegation', 'Delegasikan minimal satu tugas operasional berulang dengan panduan dan kriteria hasil yang jelas.', 1, 'tugas'],
            ['Revenue Tracking', 'Buat dashboard omzet, biaya dan laba bulanan. Perbarui tiap bulan dan catat omzet kumulatif 2027. Target Rp250.000.000.', 250000000, 'IDR'],
        ]],
        ['SaaS & Product', 'Building2', '#BDECE2', 'Validasi produk dengan 10 pelanggan berbayar', [
            ['Market Research', 'Teliti minimal 30 calon pelanggan bisnis. Catat segmen, masalah dan solusi yang digunakan sekarang.', 30, 'calon pelanggan'],
            ['Customer Interviews', 'Lakukan 15 wawancara penemuan kebutuhan, lalu rangkum masalah dan kesediaan membayar.', 15, 'wawancara'],
            ['Product Validation', 'Validasi satu produk SaaS dengan bukti transaksi dari pelanggan nyata, bukan hanya minat.', 1, 'produk tervalidasi'],
            ['MVP Development', 'Luncurkan satu MVP yang menyelesaikan masalah tervalidasi dan dapat digunakan pelanggan.', 1, 'MVP'],
            ['User Testing', 'Rekrut minimal 5 pengguna pilot aktif yang menyelesaikan alur utama dan memberi umpan balik.', 5, 'pengguna aktif'],
            ['SaaS Pricing Strategy', 'Uji minimal 3 paket harga SaaS. Bandingkan konversi dan alasan memilih paket.', 3, 'paket'],
            ['Product Marketing', 'Publikasikan landing page produk dan materi pemasaran yang menjelaskan manfaat serta cara mencoba.', 2, 'jenis materi'],
            ['Recurring Revenue', 'Dapatkan 10 pelanggan SaaS pertama dengan langganan berbayar aktif.', 10, 'pelanggan'],
        ]],
        ['Financial Freedom', 'Coins', '#C6F1B9', 'Dana darurat 6 bulan dan 3 sumber pendapatan', [
            ['Income Tracking', 'Catat semua pendapatan pribadi dan cocokkan dengan mutasi rekening setiap bulan.', 12, 'bulan tercatat'],
            ['Expense Control', 'Tinjau pengeluaran setiap minggu. Bandingkan dengan anggaran dan catat koreksi.', 52, 'review mingguan'],
            ['Emergency Fund', 'Hitung saldo dana darurat dibagi pengeluaran pokok bulanan. Target setara 6 bulan.', 6, 'bulan pengeluaran'],
            ['Debt Management', 'Perbarui rencana pelunasan, saldo dan jadwal pembayaran setiap bulan. Catat jika bebas utang.', 12, 'bulan ditinjau'],
            ['Asset Building', 'Bandingkan nilai aset produktif pribadi dengan posisi awal tahun. Catat kenaikan bersih dalam persen.', 5, 'persen kenaikan'],
            ['Investment Education', 'Selesaikan satu program edukasi investasi pribadi terstruktur dan rangkum risiko tiap instrumen.', 1, 'program'],
            ['Multiple Income Streams', 'Bangun minimal 3 sumber pendapatan berbeda yang sudah menghasilkan pemasukan.', 3, 'sumber'],
            ['Net Worth Tracking', 'Hitung aset dikurangi kewajiban pribadi setiap akhir bulan dan catat perubahan nilai bersih.', 12, 'bulan tercatat'],
        ]],
        ['Personal Branding', 'Users', '#C6F1D3', 'Bangun reputasi engineering lewat karya publik', [
            ['LinkedIn Content', 'Publikasikan 2 unggahan profesional per minggu tentang proyek, keputusan teknis atau pelajaran bisnis.', 104, 'unggahan'],
            ['Technical Writing', 'Publikasikan satu artikel teknis per bulan dengan contoh yang bisa diuji.', 12, 'artikel'],
            ['GitHub Activity', 'Buat minimal satu kontribusi bermutu per minggu berupa fitur, perbaikan, pengujian atau dokumentasi.', 52, 'minggu aktif'],
            ['Project Case Studies', 'Publikasikan 3 studi kasus proyek terperinci dengan peran pribadi, tantangan dan hasil.', 3, 'studi kasus'],
            ['Professional Networking', 'Bangun relasi dengan developer dan founder internasional melalui diskusi atau kolaborasi nyata.', 24, 'relasi'],
            ['Personal Website', 'Terbitkan situs portofolio profesional berisi profil, karya, studi kasus dan kontak.', 1, 'situs'],
            ['Knowledge Sharing', 'Bagikan pelajaran pengembangan praktis melalui demo, sesi komunitas atau tutorial setiap bulan.', 12, 'sesi'],
            ['Industry Authority', 'Publikasikan satu materi mendalam untuk tiap topik: Laravel, full-stack engineering dan software bisnis. Minta ulasan sejawat.', 3, 'topik'],
        ]],
        ['Health & Discipline', 'HeartPulse', '#D0F5B0', 'Jaga energi, fokus dan waktu keluarga', [
            ['Regular Exercise', 'Berolahraga minimal 3 kali per minggu. Catat jenis latihan dan durasi tiap sesi.', 156, 'sesi'],
            ['Sleep Quality', 'Tetapkan jadwal tidur dan bangun yang konsisten. Hitung minggu dengan minimal 5 malam sesuai jadwal.', 52, 'minggu tercapai'],
            ['Healthy Diet', 'Rencanakan menu seimbang dan berkelanjutan. Tinjau pola makan setiap akhir minggu.', 52, 'review mingguan'],
            ['Morning Routine', 'Susun prioritas setiap pagi kerja sebelum membuka pesan. Catat minggu dengan minimal 5 hari terlaksana.', 52, 'minggu tercapai'],
            ['Reading Habit', 'Baca minimal 15 menit setiap hari dan catat judul atau halaman terakhir.', 365, 'hari'],
            ['Time Management', 'Susun prioritas mingguan dan lindungi minimal 2 blok kerja fokus di kalender setiap minggu.', 52, 'minggu tercapai'],
            ['Family Time', 'Jadwalkan dan jalani waktu khusus bersama keluarga tanpa gangguan kerja setiap minggu.', 52, 'minggu tercapai'],
            ['Weekly Reflection', 'Tinjau capaian, hambatan dan prioritas berikutnya setiap Minggu.', 52, 'review hari Minggu'],
        ]],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $owner = User::where('email', self::OWNER)->lockForUpdate()->firstOrFail();
            $vision = Vision::firstOrCreate(['user_id' => $owner->id, 'year' => 2027], ['title' => Mandala2027::TITLE, 'is_active' => true]);
            $areas = $vision->mandalaAreas()->where('user_id', $owner->id)->lockForUpdate()->get();
            $slugs = array_map(fn ($area) => Str::slug($area[0]), self::PLAN);
            $legacy = collect(Mandala2027::areas())->keyBy('slug');
            if ($areas->pluck('slug')->duplicates()->isNotEmpty() || $areas->contains(fn ($a) => ! in_array($a->slug, [...$slugs, 'personal-family'], true))) {
                throw new RuntimeException('Area custom atau duplikat ditemukan. Periksa Mandala 2027 sebelum seeding.');
            }
            if ($areas->contains(fn ($a) => $a->actionGoalIds())) {
                $this->verify($vision, $slugs);
                return;
            }
            foreach ($areas as $area) {
                if ($area->actions !== null && $area->actions != ($legacy->get($area->slug)['actions'] ?? null)) {
                    throw new RuntimeException("Aksi {$area->name} sudah diedit. Seeder dibatalkan untuk menjaga data.");
                }
            }
            $vision->update(['title' => Mandala2027::TITLE]);
            $areas = $areas->keyBy('slug');
            foreach (self::PLAN as $index => [$name, $icon, $color, $annual_target, $items]) {
                $slug = $slugs[$index];
                $area = $areas->get($slug) ?? $vision->mandalaAreas()->make(['user_id' => $owner->id, 'slug' => $slug]);
                $area->fill(compact('name', 'icon', 'color', 'annual_target') + [
                    'position' => $index + 1, 'priority' => in_array($index, [0, 1, 3]) ? 1 : 2, 'status' => 'active',
                ])->save();
                $areas->put($slug, $area);
                $actions = [];
                foreach ($items as $item) {
                    [$title, $description, $target, $unit] = $item;
                    $goal = $area->goals()->firstOrCreate(['user_id' => $owner->id, 'vision_id' => $vision->id, 'title' => $title], [
                        'description' => $description, 'target_value' => $target, 'unit' => $unit,
                        'start_date' => '2027-'.($item[5] ?? '01-01'), 'due_date' => '2027-'.($item[4] ?? '12-31'),
                        'priority' => $area->priority === 1 ? 'high' : 'medium', 'status' => 'not_started',
                        'period_type' => 'yearly', 'goal_type' => 'measurable', 'progress_mode' => 'manual',
                        'current_value' => 0, 'progress_percentage' => 0,
                    ]);
                    if (! $goal->wasRecentlyCreated) {
                        throw new RuntimeException("Goal {$title} sudah ada. Periksa data sebelum seeding.");
                    }
                    $actions[] = $goal->mandalaAction();
                }
                $area->update(['actions' => $actions]);
                app(GrowthProgressService::class)->syncMandalaAreaProgress($area);
            }
            if ($family = $areas->get('personal-family')) {
                $health = $areas->get('health-discipline');
                $family->goals()->where('user_id', $owner->id)->update(['mandala_area_id' => $health->id]);
                $family->habits()->where('user_id', $owner->id)->update(['mandala_area_id' => $health->id]);
                $family->delete();
                app(GrowthProgressService::class)->syncMandalaAreaProgress($health);
            }
            $this->verify($vision, $slugs);
        });
    }

    private function verify(Vision $vision, array $slugs): void
    {
        $areas = $vision->mandalaAreas()->with('goals')->get();
        $ids = [];
        if ($areas->pluck('slug')->all() !== $slugs) {
            throw new RuntimeException('Susunan 8 area tidak sesuai.');
        }
        foreach ($areas as $area) {
            if (count($area->actions ?? []) !== 8 || $area->user_id !== $vision->user_id) {
                throw new RuntimeException('Jumlah aksi atau pemilik area tidak sesuai.');
            }
            foreach ($area->actions as $action) {
                $goal = $area->goals->find($action['goal_id'] ?? null);
                if (! $goal || $goal->user_id !== $vision->user_id || $goal->vision_id !== $vision->id || isset($ids[$goal->id])) {
                    throw new RuntimeException('Relasi aksi tidak valid atau duplikat.');
                }
                $ids[$goal->id] = true;
            }
        }
        $this->command?->info('Mandala 2027: 8 area, 64 aksi unik terverifikasi untuk '.self::OWNER);
    }
}