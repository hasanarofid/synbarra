<?php

namespace App\Services\Growth;

use App\Models\Growth\MandalaArea;
use App\Models\Growth\Vision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Mandala2027
{
    public const TITLE = 'Menjadi Global Software Engineer, Membangun Synbarra, dan Menuju Financial Freedom.';

    public static function areas(): array
    {
        $data = [
            ['Karier Global (Remote Job)', 'Laptop', '#C5F3A7', 'Kontrak remote luar negeri 2027', 'global-career', [
                'Perkuat backend & system design', 'Bangun 3–5 portofolio internasional', 'Aktif melamar & networking (LinkedIn, Wellfound)',
                'Latihan technical interview', 'Target kontrak luar negeri 2027',
                'Kuasai tools & workflow tim global', 'Bangun reputasi online (GitHub, LinkedIn)', 'Siapkan CV, cover letter & case study',
            ]],
            ['English', 'MessageCircle', '#BAF2EB', 'Percaya diri saat meeting & interview pada Juni 2027', 'english-mastery', [
                'Listening 30 menit/hari (podcast, meeting)', 'Speaking 20 menit/hari (practice & shadowing)', 'Vocabulary teknis & bisnis (IT, meeting, project)',
                'Ikut conversation class / mentor', 'Latihan presentasi & client meeting',
                'Buat daily log English (jurnal / rekaman)', 'Simulasi interview bahasa Inggris', 'Percaya diri meeting & interview (Juni 2027)',
            ]],
            ['Synbarra (Bisnis)', 'Building2', '#006557', 'Omzet Rp250 juta pada 2027', 'synbarra-business', [
                'Perkuat layanan utama (software, website, field service)', 'Dapatkan 5–10 klien baru (Indonesia & Malaysia)', 'Tingkatkan recurring revenue (maintenance, support)',
                'Validasi & kembangkan produk (Field Service / ProjectFlow)', 'Bangun tim / freelancer (Design, Dev, QA)',
                'Sistem operasional & penjualan (SOP, proposal, pipeline)', 'Target omzet Rp250 juta (2027)', 'Bangun brand & marketing (website, konten, studi kasus)',
            ]],
            ['Health & Energy', 'HeartPulse', '#D0F5B0', 'Lebih fit, fokus & produktif sepanjang 2027', 'health-discipline', [
                'Turunkan berat badan ≥ 5 kg (2 bulan)', 'Rutin olahraga (Pound Fit 2×/minggu, treadmill)', 'Jaga pola makan (IF 16:8, protein cukup, minim gula)',
                'Vitamin (D3, dll.) sesuai anjuran', 'Kelola stres & kualitas tidur (7–8 jam)',
                'Kontrol kesehatan rutin (asam urat, gula, kolesterol)', 'Konsisten skincare & perawatan diri', 'Lebih fit, fokus & produktif sepanjang 2027',
            ]],
            ['Financial Freedom', 'Coins', '#C6F1B9', 'Aset produktif & pendapatan pasif bertumbuh', 'financial-freedom', [
                'Buat anggaran bulanan & review rutin', 'Dana darurat ≥ 6 bulan pengeluaran', 'Tingkatkan pendapatan pribadi (≥ Rp20 juta/bulan)',
                'Pisahkan keuangan pribadi & bisnis', 'Investasi rutin (reksa dana, SBN, emas) sesuai profil risiko',
                'Kurangi utang konsumtif & kontrol pengeluaran', 'Bangun multiple income (gaji, remote, Synbarra, produk)', 'Aset produktif & pendapatan pasif bertumbuh',
            ]],
            ['Skills & Growth', 'Code2', '#C6F1D3', 'Naik level ke Senior / Lead pada 2027', 'technical-excellence', [
                'Perdalam arsitektur & scalability aplikasi', 'Pelajari & terapkan AI dalam workflow development', 'Kuasai Laravel, Vue/React, React Native & Docker',
                'Tingkatkan kualitas kode (clean, secure, maintainable)', 'Ikut kursus / sertifikasi relevan',
                'Pahami system design & performance (DB, caching, queue)', 'Bangun reusable module / library', 'Naik level ke Senior / Lead (2027)',
            ]],
            ['Personal & Family', 'Sprout', '#D0F5B0', 'Lebih tenang, sehat & bahagia', 'personal-family', [
                'Quality time dengan anak (Sybill & Barra)', 'Dukung pendidikan anak (Kumon, aktivitas positif)', 'Jaga keseimbangan kerja & keluarga',
                'Kelola waktu (time blocking, prioritas harian)', 'Perbanyak aktivitas positif (ngaji, belajar, beribadah)',
                'Ciptakan rumah yang nyaman & mendukung', 'Liburan keluarga minimal 1×/tahun', 'Menjadi lebih tenang, sehat & bahagia',
            ]],
            ['Networking & Opportunities', 'Users', '#C6F1B9', 'Lebih banyak peluang kerja, proyek & kolaborasi', 'personal-branding', [
                'Bangun relasi di komunitas IT lokal & global', 'Aktif di LinkedIn & komunitas developer', 'Ikut event / webinar teknologi & bisnis',
                'Bangun partnership (agency, konsultan, perusahaan)', 'Perluas pasar (Indonesia, Malaysia & internasional)',
                'Kumpulkan testimoni & case study klien', 'Bangun personal brand (Hasan Arofid) secara konsisten', 'Lebih banyak peluang kerja, proyek & kolaborasi',
            ]],
        ];

        $areas = [];
        foreach ($data as $i => [$name, $icon, $color, $annual_target, $slug, $labels]) {
            $areas[] = compact('name', 'icon', 'color', 'annual_target', 'slug') + [
                'position' => $i + 1,
                'actions' => array_map(fn ($title) => ['title' => $title, 'progress' => 0, 'note' => null], $labels),
            ];
        }

        return $areas;
    }

    public static function apply(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            User::lockForUpdate()->findOrFail($userId);
            if (Vision::onlyTrashed()->where('user_id', $userId)->where('year', 2027)->exists()) {
                throw ValidationException::withMessages(['template' => 'Visi 2027 diarsipkan. Pulihkan visi sebelum menerapkan template.']);
            }
            $vision = Vision::firstOrCreate(['user_id' => $userId, 'year' => 2027], [
                'title' => self::TITLE,
                'is_active' => ! Vision::where('user_id', $userId)->where('is_active', true)->exists(),
            ]);
            $vision = Vision::lockForUpdate()->findOrFail($vision->id);
            $existing = $vision->mandalaAreas()->where('user_id', $userId)->get();
            if ($existing->contains(fn ($area) => $area->actionGoalIds())) {
                throw ValidationException::withMessages(['template' => 'Mandala sudah terhubung ke goal. Template tidak dapat mengganti aksi.']);
            }
            $template = self::areas();
            $allowed = [...array_column($template, 'slug'), 'saas-product'];
            if ($existing->contains(fn ($area) => ! in_array($area->slug, $allowed, true))
                || $existing->pluck('slug')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['template' => 'Ada area khusus atau duplikat. Template tidak diterapkan agar data tetap aman.']);
            }

            $areas = $existing->keyBy('slug');
            foreach ($template as $data) {
                $area = $areas->get($data['slug']);
                if (! $area) {
                    $areas->put($data['slug'], $vision->mandalaAreas()->create($data + ['user_id' => $userId]));
                } elseif ($area->actions === null) {
                    $area->update($data);
                }
            }

            if ($saas = $areas->get('saas-product')) {
                $business = $areas->get('synbarra-business');
                $saas->goals()->where('user_id', $userId)->where('vision_id', $vision->id)->update(['mandala_area_id' => $business->id]);
                $saas->habits()->where('user_id', $userId)->update(['mandala_area_id' => $business->id]);
                $saas->delete();
                app(GrowthProgressService::class)->syncMandalaAreaProgress($business);
            }
        });
    }
}