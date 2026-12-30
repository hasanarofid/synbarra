<?php

namespace App\Services\EnglishCoach;

final class MandalaMaterials
{
    public static function for(string $key): ?array
    {
        $lessons = match ($key) {
            'vocabulary' => [
                ['deploy', 'Merilis kode ke lingkungan tujuan. Jelaskan kapan tim akan merilis fitur baru.', 'We will deploy the search feature after the tests pass.'],
                ['roll back', 'Mengembalikan sistem ke versi sebelumnya. Jelaskan tindakan saat rilis bermasalah.', 'If payments fail, we will roll back the update.'],
                ['reproduce', 'Memunculkan kembali masalah. Tanyakan cara mengulangi bug.', 'Can you reproduce the error on a new account?'],
                ['workaround', 'Solusi sementara. Beri tahu pengguna cara mengatasi masalah ekspor.', 'As a workaround, you can export one month at a time.'],
                ['bottleneck', 'Hambatan yang memperlambat proses. Sebutkan penyebab laporan lambat.', 'The database query is the main bottleneck.'],
                ['scope', 'Cakupan pekerjaan. Jelaskan fitur yang tidak termasuk rilis pertama.', 'Offline access is outside the scope of this release.'],
                ['estimate', 'Perkiraan. Minta perkiraan waktu untuk memperbaiki bug.', 'Can you give me a time estimate for the fix?'],
                ['follow up', 'Menindaklanjuti. Janjikan kabar terbaru kepada klien.', 'I will follow up with you tomorrow after our review.'],
                ['trade-off', 'Kompromi antara dua pilihan. Jelaskan dampak kompresi gambar.', 'The trade-off is faster loading but lower image quality.'],
                ['handover', 'Serah terima pekerjaan. Jelaskan isi catatan untuk tim berikutnya.', 'The handover notes include open issues and next steps.'],
            ],
            'technical' => [
                ['How does your API handle invalid input?', 'Jelaskan apa yang terjadi jika alamat email kosong.', 'The API checks the input before saving it. If the email is missing, it returns a 422 response with a message for that field.'],
                ['When would you use a database index?', 'Berikan contoh pencarian dan biaya tambahan saat menulis data.', 'We often search for orders by customer ID. An index can speed up that search, but it takes space and adds work when we insert orders.'],
                ['How do you prevent duplicate orders?', 'Jelaskan cara menangani permintaan yang dikirim ulang.', 'The client sends a unique key for each checkout. If the same request arrives twice, the server returns the original order instead of creating another one.'],
                ['Why cache a product list?', 'Jelaskan manfaat dan risiko data lama.', 'A cache lets us serve repeated requests without querying the database each time. We refresh it when prices change so customers see current prices.'],
                ['What happens when a background job fails?', 'Jelaskan batas percobaan ulang dan cara memberi tahu tim.', 'We retry temporary failures up to three times. If the job still fails, we log the error and alert the team.'],
                ['How do you test a payment form?', 'Bandingkan skenario sukses dan gagal.', 'I test a successful payment first. Then I simulate a declined card and check that the user sees a clear message and no order is marked as paid.'],
            ],
            'interview' => [
                ['Tell me about a difficult bug you fixed.', 'Gunakan urutan situasi, tugas, tindakan, hasil. Sesuaikan contoh dengan pengalamanmu.', 'Customers sometimes saw two orders after a timeout. I traced the retries, added a unique checkout key, and verified that repeated requests created only one order.'],
                ['How do you handle conflicting deadlines?', 'Sebutkan prioritas, alasan, dan cara menyampaikan perubahan.', 'I compare the impact of each task with the team. Last week, we fixed a payment issue first and agreed on a new date for the dashboard update.'],
                ['Describe a trade-off you made in a recent project.', 'Bandingkan dua opsi dan jelaskan keputusanmu.', 'We chose a simple search filter instead of a custom search engine. It covered our main use case and let us launch sooner, but it did not support spelling corrections.'],
                ['Tell me about a disagreement with a teammate.', 'Jelaskan cara mendengar pendapat rekan dan mencapai kesepakatan.', 'My teammate wanted to rewrite the whole form. I suggested testing the slowest part first. We measured it together and agreed to replace only the validation step.'],
                ['What did you learn from a missed deadline?', 'Akui kesalahan dan jelaskan perubahan kebiasaan.', 'I underestimated the time needed for integration testing. Now I check external dependencies early and include time for testing in my estimates.'],
                ['Why are you interested in this role?', 'Hubungkan kebutuhan tim dengan pengalamanmu.', 'I enjoy building tools that make support teams faster. Your team works on customer service software, and I have experience simplifying ticket workflows.'],
            ],
            'grammar' => [
                ['1. Present simple', 'Kebiasaan: tambahkan -s untuk he, she, it. Lengkapi: Our service ___ (send) a report every Friday.', 'Our service sends a report every Friday.'],
                ['2. Present continuous', 'Kegiatan sekarang: am/is/are + verb-ing. Lengkapi: We ___ (test) the new form right now.', 'We are testing the new form right now.'],
                ['3. Past simple', 'Kejadian selesai pada waktu tertentu. Lengkapi: Yesterday, I ___ (find) a bug in checkout.', 'Yesterday, I found a bug in checkout.'],
                ['4. Present perfect', 'Hasil yang relevan sekarang: have/has + past participle. Lengkapi: The team ___ (fix) the bug, so you can try again.', 'The team has fixed the bug, so you can try again.'],
                ['5. First conditional', 'Kemungkinan masa depan: if + present simple, will + verb. Lengkapi: If the tests ___ (pass), we ___ (release) the update.', 'If the tests pass, we will release the update.'],
                ['6. Polite requests', 'Gunakan could + subjek + kata kerja dasar. Ubah menjadi permintaan sopan: Send me the logs.', 'Could you send me the logs, please?'],
                ['7. Evaluasi akhir', 'Tulis tiga kalimat: apa yang tim lakukan kemarin, apa yang sedang diuji, dan apa yang akan dilakukan jika tes berhasil. Periksa bentuk kata kerja.', 'We fixed the login bug yesterday. We are testing the fix now. If the tests pass, we will deploy it tonight.'],
            ],
            'assessment' => [
                ['Jadwal demo klien', 'Dengarkan tanpa teks. Kapan demo diadakan? Apa tugas tim support? Lalu rekam konfirmasi jadwal dan permintaan bantuan dalam bahasa Inggris.', 'Wednesday at ten. The support team should prepare common questions. “Our demo is on Wednesday at ten. Could you prepare a list of common questions?”', 'meeting'],
                ['Rilis tertunda', 'Dengarkan tanpa teks. Mengapa rilis ditunda? Apa yang perlu diuji ulang? Rekam penjelasan singkat untuk klien.', 'The payment form has an issue. The team must retest checkout. “We found a payment issue, so we need to test checkout again before release.”', 'release'],
                ['Wawancara kerja', 'Dengarkan tanpa teks. Apa dua hal yang ingin diketahui pewawancara tentang keputusanmu? Rekam jawaban 60 detik tentang pengalamanmu.', 'How you chose a priority and which option you rejected. “I fixed checkout first because customers could not pay. I postponed the redesign and checked the payment success rate.”', 'interview'],
            ],
            default => null,
        };

        if ($lessons === null) {
            return null;
        }

        return array_map(function ($lesson) {
            [$title, $task, $answer] = $lesson;

            return ['title' => $title, 'task' => $task, 'answer' => $answer, 'clip' => $lesson[3] ?? null];
        }, $lessons);
    }
}