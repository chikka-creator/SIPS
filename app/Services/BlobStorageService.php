<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyimpanan file ke Vercel Blob lewat REST API (Vercel Blob tidak
 * memiliki endpoint S3-compatible).
 *
 * - visibility 'private': token BLOB_READ_WRITE_TOKEN (store sips-uploads)
 * - visibility 'public':  token PUBLIC_BLOB_READ_WRITE_TOKEN (store sips-public)
 *
 * Bila token kosong (development lokal), service mengembalikan status
 * tidak terkonfigurasi dan pemanggil memakai disk Laravel lokal/public
 * seperti sebelumnya — format pathname yang disimpan di DB sama
 * (mis. letters/{id}/surat-{acak}.pdf), sehingga data lama tetap terbaca.
 */
class BlobStorageService
{
    private const API_BASE = 'https://vercel.com/api/blob';

    public function isConfigured(string $visibility = 'private'): bool
    {
        return $this->token($visibility) !== null;
    }

    /**
     * Unggah file dan kembalikan pathname-nya di store.
     *
     * @return array{pathname: string, url: string, downloadUrl: string, contentType: string, size: int}
     */
    public function putFile(string $visibility, string $pathname, UploadedFile|string $contents, ?string $mimeType = null): array
    {
        $token = $this->requireToken($visibility);
        $isFile = $contents instanceof UploadedFile;
        $body = $isFile ? fopen($contents->getRealPath(), 'rb') : $contents;
        $contentType = $mimeType ?? ($isFile ? ($contents->getMimeType() ?: 'application/octet-stream') : 'application/octet-stream');

        try {
            $response = Http::withHeaders($this->apiHeaders($token, [
                'x-vercel-blob-access' => $visibility,
                'x-content-type' => $contentType,
                'x-allow-overwrite' => '1',
            ]))
                ->withBody($body)
                ->put(self::API_BASE.'/?pathname='.urlencode($pathname));
        } finally {
            if (is_resource($body)) {
                fclose($body);
            }
        }

        if (! $response->successful()) {
            throw new RuntimeException('Vercel Blob upload gagal (HTTP '.$response->status().'): '.$response->body());
        }

        $json = $response->json();

        return [
            'pathname' => $json['pathname'] ?? $pathname,
            'url' => $json['url'] ?? '',
            'downloadUrl' => $json['downloadUrl'] ?? '',
            'contentType' => $json['contentType'] ?? $contentType,
            'size' => $isFile ? (int) $contents->getSize() : strlen((string) $contents),
        ];
    }

    public function getContents(string $visibility, string $pathnameOrUrl): ?string
    {
        $token = $this->token($visibility);

        if ($token === null) {
            return null;
        }

        $response = Http::withHeaders([
            'authorization' => 'Bearer '.$token,
        ])->get($this->downloadUrl($visibility, $pathnameOrUrl, $token));

        return $response->successful() ? $response->body() : null;
    }

    public function exists(string $visibility, string $pathnameOrUrl): bool
    {
        $token = $this->token($visibility);

        if ($token === null) {
            return false;
        }

        $response = Http::withHeaders($this->apiHeaders($token))
            ->get(self::API_BASE.'/?url='.urlencode($pathnameOrUrl));

        return $response->successful();
    }

    public function delete(string $visibility, string $pathnameOrUrl): void
    {
        $token = $this->token($visibility);

        if ($token === null || $pathnameOrUrl === '') {
            return;
        }

        Http::withHeaders($this->apiHeaders($token, ['content-type' => 'application/json']))
            ->post(self::API_BASE.'/delete', [
                'urls' => [$pathnameOrUrl],
            ]);
    }

    /**
     * URL yang bisa dipakai <img>/<a> di browser.
     * Publik: URL langsung store. Privat: URL konstruksi store (browser
     * tidak bisa mengirim header auth, jadi untuk privat pemanggil harus
     * memakai downloadResponse()). Bila Blob tidak terkonfigurasi,
     * fallback ke file disk public lokal (asset storage).
     */
    public function displayUrl(string $visibility, ?string $pathnameOrUrl): ?string
    {
        if (! $pathnameOrUrl) {
            return null;
        }

        if (str_starts_with($pathnameOrUrl, 'data:')) {
            return $pathnameOrUrl;
        }

        if (str_starts_with($pathnameOrUrl, 'http://') || str_starts_with($pathnameOrUrl, 'https://')) {
            return $pathnameOrUrl;
        }

        if ($this->isConfigured($visibility)) {
            return $this->exists($visibility, $pathnameOrUrl)
                ? $this->downloadUrl($visibility, $pathnameOrUrl, $this->requireToken($visibility))
                : null;
        }

        return Storage::disk('public')->exists($pathnameOrUrl)
            ? asset('storage/'.$pathnameOrUrl)
            : null;
    }

    /**
     * StreamedResponse unduhan dengan token (untuk blob privat).
     */
    public function downloadResponse(string $visibility, string $pathnameOrUrl, string $downloadName): ?StreamedResponse
    {
        $token = $this->token($visibility);

        if ($token === null) {
            return null;
        }

        $response = Http::withHeaders([
            'authorization' => 'Bearer '.$token,
        ])->get($this->downloadUrl($visibility, $pathnameOrUrl, $token));

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();
        $contentType = $response->header('Content-Type') ?: 'application/octet-stream';

        return response()->streamDownload(function () use ($body) {
            echo $body;
        }, $downloadName, [
            'Content-Type' => $contentType,
        ]);
    }

    private function token(string $visibility): ?string
    {
        $token = $visibility === 'public'
            ? (env('PUBLIC_BLOB_READ_WRITE_TOKEN') ?: env('BLOB_READ_WRITE_TOKEN'))
            : env('BLOB_READ_WRITE_TOKEN');

        return $token ? trim((string) $token) : null;
    }

    private function requireToken(string $visibility): string
    {
        return $this->token($visibility)
            ?? throw new RuntimeException("Token Vercel Blob ({$visibility}) belum diatur.");
    }

    private function storeIdFromToken(string $token): string
    {
        $parts = explode('_', $token);

        return $parts[3] ?? '';
    }

    /** @param array<string, string> $extra */
    private function apiHeaders(string $token, array $extra = []): array
    {
        return array_merge([
            'x-api-version' => '13',
            'x-vercel-blob-store-id' => $this->storeIdFromToken($token),
            'x-api-blob-request-id' => $this->storeIdFromToken($token).':'.time().':'.bin2hex(random_bytes(4)),
            'x-api-blob-request-attempt' => '0',
            'authorization' => 'Bearer '.$token,
        ], $extra);
    }

    private function downloadUrl(string $visibility, string $pathnameOrUrl, string $token): string
    {
        if (str_starts_with($pathnameOrUrl, 'http://') || str_starts_with($pathnameOrUrl, 'https://')) {
            return $pathnameOrUrl;
        }

        $storeId = $this->storeIdFromToken($token);
        $storeId = str_starts_with($storeId, 'store_') ? substr($storeId, 6) : $storeId;

        return "https://{$storeId}.{$visibility}.blob.vercel-storage.com/{$pathnameOrUrl}";
    }

    public function tokenStoreIdForDisplay(string $visibility): string
    {
        $token = $this->requireToken($visibility);
        $storeId = $this->storeIdFromToken($token);

        return str_starts_with($storeId, 'store_') ? substr($storeId, 6) : $storeId;
    }
}
