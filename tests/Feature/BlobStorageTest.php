<?php

namespace Tests\Feature;

use App\Enums\OrganizationPosition;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\Setting;
use App\Models\User;
use App\Services\BlobStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlobStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $_ENV['BLOB_READ_WRITE_TOKEN'] = 'vercel_blob_rw_privstore_secret';
        $_SERVER['BLOB_READ_WRITE_TOKEN'] = 'vercel_blob_rw_privstore_secret';
        putenv('BLOB_READ_WRITE_TOKEN=vercel_blob_rw_privstore_secret');

        $_ENV['PUBLIC_BLOB_READ_WRITE_TOKEN'] = 'vercel_blob_rw_pubstore_secret';
        $_SERVER['PUBLIC_BLOB_READ_WRITE_TOKEN'] = 'vercel_blob_rw_pubstore_secret';
        putenv('PUBLIC_BLOB_READ_WRITE_TOKEN=vercel_blob_rw_pubstore_secret');

        Http::fake(function (HttpRequest $request) {
            $url = $request->url();

            // API Blob (PUT upload, GET head, POST delete)
            if (str_contains($url, 'vercel.com/api/blob')) {
                if ($request->method() === 'PUT') {
                    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                    $pathname = $query['pathname'] ?? 'file.bin';
                    $access = $request->header('x-vercel-blob-access')[0] ?? 'private';
                    $store = $access === 'public' ? 'pubstore' : 'privstore';

                    return Http::response([
                        'pathname' => $pathname,
                        'url' => "https://{$store}.{$access}.blob.vercel-storage.com/{$pathname}",
                        'downloadUrl' => "https://{$store}.{$access}.blob.vercel-storage.com/{$pathname}?download=1",
                        'contentType' => $request->header('x-content-type')[0] ?? 'application/octet-stream',
                        'contentDisposition' => 'inline',
                        'etag' => 'etag-1',
                    ], 200);
                }

                if (str_contains($url, '/delete')) {
                    return Http::response([], 200);
                }

                // Head/metadata
                return Http::response([
                    'pathname' => 'x',
                    'url' => 'https://pubstore.public.blob.vercel-storage.com/x',
                    'downloadUrl' => 'https://pubstore.public.blob.vercel-storage.com/x?download=1',
                    'contentType' => 'image/png',
                    'contentDisposition' => 'inline',
                    'cacheControl' => 'public',
                    'size' => 10,
                    'uploadedAt' => now()->toJSON(),
                    'etag' => 'etag-1',
                ], 200);
            }

            // Unduhan privat langsung dari host store
            if (str_contains($url, 'private.blob.vercel-storage.com')) {
                return Http::response('isi-file-pdf', 200, ['Content-Type' => 'application/pdf']);
            }

            return Http::response([], 404);
        });
    }

    protected function tearDown(): void
    {
        unset($_ENV['BLOB_READ_WRITE_TOKEN'], $_SERVER['BLOB_READ_WRITE_TOKEN']);
        unset($_ENV['PUBLIC_BLOB_READ_WRITE_TOKEN'], $_SERVER['PUBLIC_BLOB_READ_WRITE_TOKEN']);
        putenv('BLOB_READ_WRITE_TOKEN');
        putenv('PUBLIC_BLOB_READ_WRITE_TOKEN');

        parent::tearDown();
    }

    public function test_service_puts_file_with_private_access_and_correct_store_headers(): void
    {
        $result = app(BlobStorageService::class)->putFile(
            'private',
            'letters/1/surat-abc.pdf',
            UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')
        );

        $this->assertSame('letters/1/surat-abc.pdf', $result['pathname']);

        Http::assertSent(function (HttpRequest $request) {
            return str_contains($request->url(), 'vercel.com/api/blob')
                && $request->method() === 'PUT'
                && $request->header('x-vercel-blob-access')[0] === 'private'
                && $request->header('x-vercel-blob-store-id')[0] === 'privstore'
                && $request->header('x-content-type')[0] === 'application/pdf'
                && $request->hasHeader('authorization');
        });
    }

    public function test_upload_letter_stores_main_file_to_private_blob(): void
    {
        $org = Organization::factory()->ekskul()->create();
        $type = LetterType::factory()->create();
        $pembina = User::factory()->pembinaEkskul()->create();
        $pembina->organizations()->attach($org, ['position' => OrganizationPosition::Pembina->value]);

        $this->actingAs($pembina)
            ->post(route('letters.store'), [
                'mode' => 'upload',
                'organization_id' => $org->id,
                'letter_type_id' => $type->id,
                'title' => 'Surat Blob',
                'content' => ['description' => 'Ringkasan surat blob.'],
                'file' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $letter = Letter::query()->where('title', 'Surat Blob')->firstOrFail();
        $this->assertStringStartsWith('letters/', $letter->file_path);
        Storage::disk('local')->assertMissing($letter->file_path);

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'pathname='.urlencode($letter->file_path)));

        // Unduh file asli: konten diambil dari host privat store.
        $response = $this->actingAs($pembina)->get(route('letters.file.download', $letter));
        $response->assertOk();
        $this->assertStringContainsString('isi-file-pdf', $response->streamedContent());
    }

    public function test_settings_kop_upload_uses_public_blob_and_preview_uses_direct_url(): void
    {
        $admin = User::factory()->admin()->create();
        Setting::setValue('school_name', 'SMKN 1 Surabaya');

        $this->actingAs($admin)
            ->put(route('settings.update'), [
                'school_name' => 'SMKN 1 Surabaya',
                'school_address' => 'Jl. Contoh',
                'letter_number_format' => '{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}',
                'kop_surat' => UploadedFile::fake()->image('kop.png'),
            ])
            ->assertRedirect(route('settings.edit'));

        $path = Setting::getValue('kop_surat_path');
        $this->assertStringStartsWith('settings/', $path);
        Storage::disk('public')->assertMissing($path);

        Http::assertSent(fn (HttpRequest $r) => ($r->header('x-vercel-blob-access')[0] ?? null) === 'public'
            && str_contains($r->url(), 'vercel.com/api/blob')
            && $r->method() === 'PUT');

        $this->actingAs($admin)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('https://pubstore.public.blob.vercel-storage.com/'.$path, false);
    }
}
