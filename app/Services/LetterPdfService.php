<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Render template Blade surat (mode form) menjadi PDF A4 dengan DomPDF.
 * Gambar kop/tanda tangan dari disk public diubah menjadi data URI
 * agar dapat dimuat DomPDF tanpa remote URL.
 * Surat mode upload tidak dirender di sini — file aslinya diunduh
 * lewat jalur Fase 4.
 */
class LetterPdfService
{
    /** @var list<string> */
    private array $imageSettingKeys = [
        'kop_surat_path',
        'waka_signature_path',
        'kepsek_signature_path',
    ];

    public function makePdf(Letter $letter): DomPdfInstance
    {
        $letter->loadMissing(['organization', 'letterType', 'creator', 'approver']);

        $template = $letter->letterType?->template_view;
        $templateView = $template && view()->exists($template)
            ? $template
            : 'letters.templates.generic';

        $body = view($templateView, [
            'letter' => $letter,
            'settings' => $this->settingsForPdf(),
        ])->render();

        // Halaman cetak terpisah: A4, margin 2,5 cm, font surat resmi.
        $html = '<html><head><meta charset="utf-8"><style>'
            .'@page { size: A4; margin: 2.5cm; }'
            .'body { font-family: "Times New Roman", Tinos, serif; font-size: 12pt; line-height: 1.5; color: #1D2528; }'
            .'</style></head><body>'.$body.'</body></html>';

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait');
    }

    public function downloadResponse(Letter $letter): Response
    {
        return $this->makePdf($letter)->download($this->filename($letter));
    }

    public function filename(Letter $letter): string
    {
        $base = $letter->letter_number
            ? str_replace('/', '-', $letter->letter_number)
            : 'surat-'.$letter->id;

        $safe = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $base) ?? 'surat';

        return trim($safe, '-').'.pdf';
    }

    /** @return array<string, ?string> */
    private function settingsForPdf(): array
    {
        $settings = Setting::query()->pluck('value', 'key')->all();

        $blob = app(BlobStorageService::class);

        foreach ($this->imageSettingKeys as $key) {
            $path = $settings[$key] ?? null;

            if (! $path || str_starts_with($path, 'data:')) {
                continue;
            }

            $contents = null;

            if ($blob->isConfigured('public') && ! str_starts_with($path, 'http')) {
                $contents = $blob->getContents('public', $path);
            } elseif (str_starts_with($path, 'http')) {
                $contents = Http::timeout(10)->get($path)->body() ?: null;
            } elseif (Storage::disk('public')->exists($path)) {
                $contents = Storage::disk('public')->get($path);
            }

            if ($contents === null || $contents === '') {
                continue;
            }

            $extension = strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));
            $mime = match ($extension) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                default => 'application/octet-stream',
            };

            $settings[$key] = 'data:'.$mime.';base64,'.base64_encode($contents);
        }

        return $settings;
    }
}
