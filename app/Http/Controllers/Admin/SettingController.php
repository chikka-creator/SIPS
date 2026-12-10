<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\BlobStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    /** @var list<string> */
    private array $textKeys = [
        'school_name',
        'school_address',
        'waka_name',
        'waka_nip',
        'kepsek_name',
        'kepsek_nip',
        'letter_number_format',
    ];

    /** field upload => kunci settings */
    private array $fileMap = [
        'kop_surat' => 'kop_surat_path',
        'waka_signature' => 'waka_signature_path',
        'kepsek_signature' => 'kepsek_signature_path',
    ];

    public function edit(): View
    {
        $this->authorize('update', Setting::class);

        $values = [];

        foreach (array_merge($this->textKeys, array_values($this->fileMap)) as $key) {
            $values[$key] = Setting::getValue($key);
        }

        return view('settings.edit', [
            'values' => $values,
            'fileMap' => $this->fileMap,
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach ($this->textKeys as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::setValue($key, $validated[$key] !== null ? (string) $validated[$key] : null);
            }
        }

        foreach ($this->fileMap as $field => $settingKey) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $file = $request->file($field);
            $oldPath = Setting::getValue($settingKey);
            $blob = app(BlobStorageService::class);

            if ($blob->isConfigured('public')) {
                $extension = strtolower($file->extension() ?: 'png');
                $newPath = 'settings/'.Str::random(40).".{$extension}";
                $blob->putFile('public', $newPath, $file, $file->getMimeType() ?: 'image/png');

                if ($oldPath && ! str_contains($oldPath, 'placeholder')) {
                    $blob->delete('public', $oldPath);
                }
            } else {
                $newPath = $file->store('settings', 'public');

                if ($oldPath && ! str_contains($oldPath, 'placeholder') && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            Setting::setValue($settingKey, $newPath);
        }

        return redirect()->route('settings.edit')
            ->with('status', 'Pengaturan berhasil disimpan.');
    }
}
