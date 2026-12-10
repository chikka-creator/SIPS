<?php

namespace Database\Seeders;

use App\Enums\ApprovalAction;
use App\Enums\LetterMode;
use App\Enums\LetterStatus;
use App\Enums\LetterStep;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\LetterWorkflowNotification;
use App\Services\LetterNumberService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Data contoh realistis untuk pengembangan lokal (hanya environment local).
 * Berisi surat-surat pada berbagai status agar dashboard, antrean, detail,
 * dan daftar dapat diuji dengan konten nyata.
 */
class SampleLetterSeeder extends Seeder
{
    /** @var list<string> */
    private array $titles = [
        'Pensi Akhir Tahun',
        'Lomba Robotik Tingkat Kota',
        'Latihan Gabungan Basket',
        'Bakti Sosial OSIS',
        'Pelatihan Dasar Pemrograman',
        'Permohonan Dana Peralatan Basket',
        'Dispensasi Lomba Robotik',
        'Sewa Panggung Pensi Akhir Tahun',
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        if (Letter::query()->whereIn('title', $this->titles)->exists()) {
            return;
        }

        $osisOrg = Organization::query()->where('code', 'OSIS')->firstOrFail();
        $basketOrg = Organization::query()->where('code', 'BSK')->firstOrFail();
        $itOrg = Organization::query()->where('code', 'ITC')->firstOrFail();

        $izin = LetterType::query()->where('code', 'IZN')->firstOrFail();
        $dana = LetterType::query()->where('code', 'DANA')->firstOrFail();
        $dispensasi = LetterType::query()->where('code', 'DISP')->firstOrFail();
        $undangan = LetterType::query()->where('code', 'UND')->firstOrFail();

        $osis = User::query()->where('email', 'osis@sips.test')->firstOrFail();
        $pembinaOsis = User::query()->where('email', 'pembina.osis@sips.test')->firstOrFail();
        $pembinaEkskul = User::query()->where('email', 'pembina.ekskul@sips.test')->firstOrFail();
        $waka = User::query()->where('email', 'waka@sips.test')->firstOrFail();
        $kepsek = User::query()->where('email', 'kepsek@sips.test')->firstOrFail();

        $now = Carbon::now();

        // 1) Pensi Akhir Tahun — OSIS, menunggu Waka (IZN: perlu Kepsek setelah ACC Waka)
        $this->makeLetter([
            'organization_id' => $osisOrg->id,
            'letter_type_id' => $izin->id,
            'created_by' => $osis->id,
            'title' => 'Pensi Akhir Tahun',
            'content' => [
                'description' => 'Pagelaran seni akhir tahun berisi penampilan ekstrakurikuler dan kelas XII, terbuka untuk orang tua dan alumni.',
                'participants' => '±600 penonton',
                'person_in_charge' => 'Ketua Panitia Pensi',
            ],
            'activity_date_start' => $now->copy()->addDays(9)->toDateString(),
            'activity_date_end' => $now->copy()->addDays(9)->toDateString(),
            'location' => 'Lapangan Sekolah',
            'status' => LetterStatus::DiajukanKeWaka,
            'current_step' => LetterStep::Waka,
            'submitted_at' => $now->copy()->subDays(3),
        ], [
            [$osis, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKePembina, null, $now->copy()->subDays(3)],
            [$pembinaOsis, ApprovalAction::Forward, LetterStatus::DiajukanKePembina, LetterStatus::DiajukanKeWaka, 'Rundown dan daftar penampil sudah diperiksa.', $now->copy()->subDays(2)],
        ], [[$waka, 'Surat "Pensi Akhir Tahun" diajukan ke Waka Kesiswaan untuk ditinjau.', 'forwarded']]);

        // 2) Lomba Robotik — IT Club, menunggu Waka (langsung dari pembina ekskul)
        $this->makeLetter([
            'organization_id' => $itOrg->id,
            'letter_type_id' => $izin->id,
            'created_by' => $pembinaEkskul->id,
            'title' => 'Lomba Robotik Tingkat Kota',
            'content' => [
                'description' => 'Tim robotik mengikuti lomba line follower tingkat kota dengan membawa dua unit robot dan satu tim cadangan.',
                'participants' => '8 siswa, 1 guru pendamping',
                'person_in_charge' => 'Pembina IT Club',
            ],
            'activity_date_start' => $now->copy()->addDays(5)->toDateString(),
            'activity_date_end' => $now->copy()->addDays(6)->toDateString(),
            'location' => 'Gedung Balai Pemuda',
            'status' => LetterStatus::DiajukanKeWaka,
            'current_step' => LetterStep::Waka,
            'submitted_at' => $now->copy()->subDays(5),
        ], [
            [$pembinaEkskul, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKeWaka, null, $now->copy()->subDays(5)],
        ], [[$waka, 'Surat "Lomba Robotik Tingkat Kota" diajukan ke Waka Kesiswaan untuk ditinjau.', 'submitted']]);

        // 3) Latihan Gabungan Basket — draft
        $this->makeLetter([
            'organization_id' => $basketOrg->id,
            'letter_type_id' => $izin->id,
            'created_by' => $pembinaEkskul->id,
            'title' => 'Latihan Gabungan Basket',
            'content' => [
                'description' => 'Latihan bersama dengan tim basket sekolah lain sebagai persiapan kompetisi regional.',
                'participants' => '24 siswa',
                'person_in_charge' => 'Kapten Tim Basket',
            ],
            'activity_date_start' => $now->copy()->addDays(12)->toDateString(),
            'location' => 'Lapangan Basket Sekolah',
            'status' => LetterStatus::Draft,
        ], []);

        // 4) Bakti Sosial OSIS — direvisi pembina, kembali ke OSIS
        $this->makeLetter([
            'organization_id' => $osisOrg->id,
            'letter_type_id' => $undangan->id,
            'created_by' => $osis->id,
            'title' => 'Bakti Sosial OSIS',
            'content' => [
                'description' => 'Pembagian sembako kepada warga sekitar sekolah bekerja sama dengan kelurahan setempat.',
                'participants' => '150 paket sembako',
                'person_in_charge' => 'Sekretaris OSIS',
            ],
            'activity_date_start' => $now->copy()->addDays(15)->toDateString(),
            'location' => 'Balai Kelurahan',
            'status' => LetterStatus::Revisi,
            'current_step' => null,
            'submitted_at' => $now->copy()->subDays(6),
        ], [
            [$osis, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKePembina, null, $now->copy()->subDays(6)],
            [$pembinaOsis, ApprovalAction::Revise, LetterStatus::DiajukanKePembina, LetterStatus::Revisi, 'Lengkapi daftar penerima dan surat keterangan dari kelurahan.', $now->copy()->subDays(4)],
        ], [[$osis, 'Surat "Bakti Sosial OSIS" diminta revisi. Catatan: Lengkapi daftar penerima dan surat keterangan dari kelurahan.', 'revised']]);

        // 5) Pelatihan Dasar Pemrograman — disetujui Waka (UND: tanpa Kepsek)
        $pelatihan = $this->makeLetter([
            'organization_id' => $itOrg->id,
            'letter_type_id' => $undangan->id,
            'created_by' => $pembinaEkskul->id,
            'title' => 'Pelatihan Dasar Pemrograman',
            'content' => [
                'description' => 'Pelatihan dasar pemrograman Python untuk anggota baru IT Club dan siswa kelas X yang berminat.',
                'participants' => '40 siswa',
                'person_in_charge' => 'Ketua IT Club',
            ],
            'activity_date_start' => $now->copy()->addDays(3)->toDateString(),
            'location' => 'Lab Komputer 2',
            'status' => LetterStatus::Disetujui,
            'current_step' => null,
            'submitted_at' => $now->copy()->subDays(10),
            'approved_at' => $now->copy()->subDays(8),
            'approved_by' => $waka->id,
        ], [
            [$pembinaEkskul, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKeWaka, null, $now->copy()->subDays(10)],
            [$waka, ApprovalAction::Approve, LetterStatus::DiajukanKeWaka, LetterStatus::Disetujui, null, $now->copy()->subDays(8)],
        ]);

        $pelatihan->forceFill([
            'letter_number' => app(LetterNumberService::class)->generateFor($pelatihan, $now->copy()->subDays(8)),
        ])->saveQuietly();

        // 6) Permohonan Dana Peralatan Basket — menunggu Kepala Sekolah
        $this->makeLetter([
            'organization_id' => $basketOrg->id,
            'letter_type_id' => $dana->id,
            'created_by' => $pembinaEkskul->id,
            'title' => 'Permohonan Dana Peralatan Basket',
            'content' => [
                'description' => 'Pengadaan dua bola basket, jaring ring, dan perlengkapan latihan untuk persiapan kompetisi regional.',
                'amount' => 3500000,
                'person_in_charge' => 'Pembina Ekskul Basket',
            ],
            'activity_date_start' => $now->copy()->addDays(20)->toDateString(),
            'status' => LetterStatus::DiajukanKeKepsek,
            'current_step' => LetterStep::Kepsek,
            'submitted_at' => $now->copy()->subDays(9),
        ], [
            [$pembinaEkskul, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKeWaka, null, $now->copy()->subDays(9)],
            [$waka, ApprovalAction::Forward, LetterStatus::DiajukanKeWaka, LetterStatus::DiajukanKeKepsek, 'Kebutuhan sudah diverifikasi, diteruskan ke Kepala Sekolah.', $now->copy()->subDays(7)],
        ], [[$kepsek, 'Surat "Permohonan Dana Peralatan Basket" telah disetujui Waka Kesiswaan dan diteruskan ke Kepala Sekolah.', 'forwarded_to_kepsek']]);

        // 7) Dispensasi Lomba Robotik — sudah dicetak
        $dispensasiLetter = $this->makeLetter([
            'organization_id' => $itOrg->id,
            'letter_type_id' => $dispensasi->id,
            'created_by' => $pembinaEkskul->id,
            'title' => 'Dispensasi Lomba Robotik',
            'content' => [
                'description' => 'Dispensasi mengikuti lomba robotik tingkat kota pada jam pelajaran.',
                'students' => "Bima Prasetyo (XI RPL 1)\nSinta Maharani (XI RPL 2)\nRaka Aditya (X TKJ 1)",
                'person_in_charge' => 'Pembina IT Club',
            ],
            'activity_date_start' => $now->copy()->addDays(2)->toDateString(),
            'activity_date_end' => $now->copy()->addDays(3)->toDateString(),
            'location' => 'Gedung Balai Pemuda',
            'status' => LetterStatus::Dicetak,
            'current_step' => null,
            'submitted_at' => $now->copy()->subDays(12),
            'approved_at' => $now->copy()->subDays(11),
            'approved_by' => $waka->id,
            'printed_at' => $now->copy()->subDays(10),
        ], [
            [$pembinaEkskul, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKeWaka, null, $now->copy()->subDays(12)],
            [$waka, ApprovalAction::Approve, LetterStatus::DiajukanKeWaka, LetterStatus::Disetujui, null, $now->copy()->subDays(11)],
            [$waka, ApprovalAction::Print, LetterStatus::Disetujui, LetterStatus::Dicetak, null, $now->copy()->subDays(10)],
        ]);

        $dispensasiLetter->forceFill([
            'letter_number' => app(LetterNumberService::class)->generateFor($dispensasiLetter, $now->copy()->subDays(11)),
        ])->saveQuietly();

        // 8) Sewa Panggung — ditolak Waka (anggaran)
        $this->makeLetter([
            'organization_id' => $osisOrg->id,
            'letter_type_id' => $dana->id,
            'created_by' => $osis->id,
            'title' => 'Sewa Panggung Pensi Akhir Tahun',
            'content' => [
                'description' => 'Penyewaan panggung dan tata suara untuk pensi akhir tahun.',
                'amount' => 12500000,
                'person_in_charge' => 'Bendahara OSIS',
            ],
            'activity_date_start' => $now->copy()->addDays(9)->toDateString(),
            'location' => 'Lapangan Sekolah',
            'status' => LetterStatus::Ditolak,
            'current_step' => null,
            'submitted_at' => $now->copy()->subDays(14),
        ], [
            [$osis, ApprovalAction::Submit, LetterStatus::Draft, LetterStatus::DiajukanKePembina, null, $now->copy()->subDays(14)],
            [$pembinaOsis, ApprovalAction::Forward, LetterStatus::DiajukanKePembina, LetterStatus::DiajukanKeWaka, null, $now->copy()->subDays(13)],
            [$waka, ApprovalAction::Reject, LetterStatus::DiajukanKeWaka, LetterStatus::Ditolak, 'Biaya sewa melampaui anggaran kegiatan. Ajukan kembali dengan rincian yang lebih hemat.', $now->copy()->subDays(12)],
        ], [[$osis, 'Surat "Sewa Panggung Pensi Akhir Tahun" ditolak. Catatan: Biaya sewa melampaui anggaran kegiatan. Ajukan kembali dengan rincian yang lebih hemat.', 'rejected']]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array{0: User, 1: ApprovalAction, 2: LetterStatus, 3: LetterStatus, 4: ?string, 5: Carbon}>  $approvals
     * @param  list<array{0: User, 1: string, 2: string}>  $notifyUsers  [user, message, event]
     */
    private function makeLetter(array $attributes, array $approvals, array $notifyUsers = []): Letter
    {
        $letter = Letter::query()->create(array_merge([
            'mode' => LetterMode::Form,
        ], $attributes));

        foreach ($approvals as [$actor, $action, $from, $to, $note, $at]) {
            $approval = $letter->approvals()->create([
                'actor_id' => $actor->id,
                'action' => $action,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'note' => $note,
            ]);
            $approval->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        }

        if (! empty($attributes['submitted_at'])) {
            $letter->forceFill([
                'created_at' => $attributes['submitted_at'],
                'updated_at' => end($approvals)[5] ?? $attributes['submitted_at'],
            ])->saveQuietly();
        }

        foreach ($notifyUsers as [$user, $message, $event]) {
            $user->notify(new LetterWorkflowNotification(
                letterId: $letter->id,
                letterTitle: $letter->title,
                message: $message,
                status: $letter->status->value,
                event: $event,
            ));
        }

        return $letter;
    }
}
