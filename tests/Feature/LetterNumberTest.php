<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Models\LetterType;
use App\Models\Organization;
use App\Models\Setting;
use App\Services\LetterNumberService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterNumberTest extends TestCase
{
    use RefreshDatabase;

    private LetterNumberService $service;

    private Organization $osisOrg;

    private LetterType $izinType;

    private LetterType $danaType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(LetterNumberService::class);
        $this->osisOrg = Organization::factory()->osis(['code' => 'OSIS'])->create();
        $this->izinType = LetterType::factory()->create(['name' => 'Surat Izin Kegiatan', 'code' => 'IZN']);
        $this->danaType = LetterType::factory()->create(['name' => 'Surat Permohonan Dana', 'code' => 'DANA']);
    }

    private function letter(LetterType $type): Letter
    {
        return Letter::factory()->create([
            'organization_id' => $this->osisOrg->id,
            'letter_type_id' => $type->id,
        ]);
    }

    public function test_default_format_and_sequential_numbering_per_type_and_year(): void
    {
        $date = Carbon::parse('2026-12-10');

        $this->assertSame('001/IZN/OSIS/XII/2026', $this->service->generateFor($this->letter($this->izinType), $date));
        $this->assertSame('002/IZN/OSIS/XII/2026', $this->service->generateFor($this->letter($this->izinType), $date));

        // Jenis surat lain mulai lagi dari 001.
        $this->assertSame('001/DANA/OSIS/XII/2026', $this->service->generateFor($this->letter($this->danaType), $date));

        // Tahun lain mulai lagi dari 001.
        $this->assertSame('001/IZN/OSIS/I/2027', $this->service->generateFor($this->letter($this->izinType), Carbon::parse('2027-01-05')));
    }

    public function test_format_is_read_from_settings(): void
    {
        Setting::setValue('letter_number_format', '{kode_org}-{urut}-{tahun}');

        $this->assertSame(
            'OSIS-001-2026',
            $this->service->generateFor($this->letter($this->izinType), Carbon::parse('2026-02-01'))
        );
    }

    public function test_roman_months(): void
    {
        $expected = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        foreach ($expected as $month => $roman) {
            $this->assertSame($roman, LetterNumberService::romanMonth($month));
        }
    }

    public function test_sequence_number_expands_beyond_three_digits(): void
    {
        LetterNumberSequence::query()->create([
            'year' => 2026,
            'letter_type_id' => $this->izinType->id,
            'last_number' => 999,
        ]);

        $this->assertSame(
            '1000/IZN/OSIS/XII/2026',
            $this->service->generateFor($this->letter($this->izinType), Carbon::parse('2026-12-01'))
        );
    }

    public function test_generated_numbers_are_unique(): void
    {
        $date = Carbon::parse('2026-06-15');
        $numbers = [];

        for ($i = 0; $i < 25; $i++) {
            $numbers[] = $this->service->generateFor($this->letter($this->izinType), $date);
        }

        $this->assertCount(25, array_unique($numbers));
        $this->assertDatabaseHas('letter_number_sequences', [
            'year' => 2026,
            'letter_type_id' => $this->izinType->id,
            'last_number' => 25,
        ]);
    }
}
