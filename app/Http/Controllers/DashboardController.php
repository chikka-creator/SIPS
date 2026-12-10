<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Enums\UserRole;
use App\Models\Letter;
use App\Models\LetterApproval;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        abort_unless($user->isActive(), 403, 'Akun Anda tidak aktif. Hubungi admin sekolah.');

        $counts = Letter::query()
            ->visibleTo($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = collect(LetterStatus::cases())->mapWithKeys(
            fn (LetterStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]
        );

        $recentLetters = Letter::query()
            ->visibleTo($user)
            ->with(['organization', 'letterType', 'creator'])
            ->latest()
            ->take(5)
            ->get();

        [$pendingStatuses, $pendingLabel, $pendingEmptyText] = $this->pendingFor($user->role);

        $pendingLetters = $pendingStatuses === []
            ? collect()
            : Letter::query()
                ->visibleTo($user)
                ->with(['organization', 'letterType', 'creator'])
                ->whereIn('status', array_map(fn (LetterStatus $s) => $s->value, $pendingStatuses))
                ->oldest()
                ->take(5)
                ->get();

        $recentActivity = LetterApproval::query()
            ->whereHas('letter', fn ($query) => $query->visibleTo($user))
            ->with(['actor', 'letter.organization'])
            ->latest()
            ->take(8)
            ->get();

        $organizations = $user->organizations()
            ->orderBy('name')
            ->get();

        return view('dashboard', [
            'user' => $user,
            'roleLabel' => $user->role->label(),
            'roleDescription' => $this->roleDescription($user->role),
            'statusCounts' => $statusCounts,
            'statuses' => LetterStatus::cases(),
            'recentLetters' => $recentLetters,
            'pendingLetters' => $pendingLetters,
            'pendingLabel' => $pendingLabel,
            'pendingEmptyText' => $pendingEmptyText,
            'pendingQueueStatus' => $pendingStatuses[0]?->value,
            'recentActivity' => $recentActivity,
            'organizations' => $organizations,
        ]);
    }

    /**
     * Surat yang menunggu tindakan pengguna berdasarkan role.
     *
     * @return array{0: list<LetterStatus>, 1: string, 2: string}
     */
    private function pendingFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::PembinaOsis => [
                [LetterStatus::DiajukanKePembina],
                'Menunggu ditinjau sebagai Pembina OSIS',
                'Tidak ada surat OSIS yang menunggu tindakan Anda.',
            ],
            UserRole::WakaKesiswaan => [
                [LetterStatus::DiajukanKeWaka],
                'Menunggu ditinjau sebagai Waka Kesiswaan',
                'Tidak ada surat yang menunggu tindakan Anda.',
            ],
            UserRole::KepalaSekolah => [
                [LetterStatus::DiajukanKeKepsek],
                'Menunggu ACC final sebagai Kepala Sekolah',
                'Tidak ada surat yang menunggu ACC final Anda.',
            ],
            UserRole::Osis, UserRole::PembinaEkskul => [
                [LetterStatus::Revisi],
                'Perlu diperbaiki',
                'Tidak ada surat Anda yang perlu direvisi.',
            ],
            UserRole::Admin => [
                [LetterStatus::DiajukanKePembina, LetterStatus::DiajukanKeWaka, LetterStatus::DiajukanKeKepsek],
                'Menunggu peninjauan',
                'Tidak ada surat yang sedang menunggu peninjauan.',
            ],
        };
    }

    private function roleDescription(UserRole $role): string
    {
        return match ($role) {
            UserRole::Osis => 'Buat dan ajukan surat kegiatan OSIS, lalu pantau status persetujuannya.',
            UserRole::PembinaOsis => 'Tinjau surat OSIS yang diajukan: teruskan ke Waka, minta revisi, atau tolak.',
            UserRole::PembinaEkskul => 'Buat dan ajukan surat kegiatan ekskul yang Anda bina, langsung ke Waka Kesiswaan.',
            UserRole::WakaKesiswaan => 'Tinjau dan ACC surat yang masuk, kelola nomor surat, tanda tangan, dan pencetakan.',
            UserRole::KepalaSekolah => 'Beri ACC final atas surat yang diteruskan Waka Kesiswaan.',
            UserRole::Admin => 'Kelola akun, organisasi, jenis surat, dan pengaturan sekolah.',
        };
    }
}
