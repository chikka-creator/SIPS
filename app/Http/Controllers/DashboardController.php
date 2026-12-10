<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Enums\UserRole;
use App\Models\Letter;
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
            'organizations' => $organizations,
        ]);
    }

    private function roleDescription(UserRole $role): string
    {
        return match ($role) {
            UserRole::Osis => 'Buat dan ajukan surat kegiatan OSIS, lalu pantau status persetujuannya.',
            UserRole::PembinaOsis => 'Tinjau surat OSIS yang diajukan: teruskan ke Waka, minta revisi, atau tolak.',
            UserRole::PembinaEkskul => 'Buat dan ajukan surat kegiatan ekskul yang Anda bina, langsung ke Waka Kesiswaan.',
            UserRole::WakaKesiswaan => 'Tinjau dan ACC surat masuk, kelola nomor surat, tanda tangan, dan pencetakan.',
            UserRole::KepalaSekolah => 'Beri ACC final atas surat yang diteruskan Waka Kesiswaan.',
            UserRole::Admin => 'Kelola akun, organisasi, jenis surat, dan pengaturan sekolah.',
        };
    }
}
