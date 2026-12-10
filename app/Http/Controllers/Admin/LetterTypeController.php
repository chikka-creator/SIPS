<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLetterTypeRequest;
use App\Http\Requests\UpdateLetterTypeRequest;
use App\Models\LetterType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LetterTypeController extends Controller
{
    /** Template bawaan yang tersedia untuk dipilih admin. */
    private const TEMPLATE_OPTIONS = [
        '' => '(Tanpa template — pakai generik)',
        'letters.templates.izin-kegiatan' => 'Surat Izin Kegiatan',
        'letters.templates.permohonan-dana' => 'Permohonan Dana / Fasilitas',
        'letters.templates.dispensasi-siswa' => 'Dispensasi Siswa',
        'letters.templates.undangan-pemberitahuan' => 'Undangan / Pemberitahuan',
        'letters.templates.generic' => 'Generik',
    ];

    public function index(): View
    {
        $this->authorize('viewAny', LetterType::class);

        $letterTypes = LetterType::query()
            ->withCount('letters')
            ->orderBy('name')
            ->get();

        return view('letter-types.index', [
            'letterTypes' => $letterTypes,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', LetterType::class);

        return view('letter-types.create', [
            'letterType' => new LetterType(['is_active' => true]),
            'templateOptions' => self::TEMPLATE_OPTIONS,
        ]);
    }

    public function store(StoreLetterTypeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $letterType = LetterType::query()->create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'template_view' => $validated['template_view'] ?? null,
            'form_schema' => $request->formSchema(),
            'requires_principal' => $validated['requires_principal'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('letter-types.index')
            ->with('status', "Jenis surat '{$letterType->name}' berhasil ditambahkan.");
    }

    public function edit(LetterType $letterType): View
    {
        $this->authorize('update', $letterType);

        return view('letter-types.edit', [
            'letterType' => $letterType,
            'templateOptions' => self::TEMPLATE_OPTIONS,
        ]);
    }

    public function update(UpdateLetterTypeRequest $request, LetterType $letterType): RedirectResponse
    {
        $validated = $request->validated();

        $letterType->update([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'template_view' => $validated['template_view'] ?? null,
            'form_schema' => $request->formSchema(),
            'requires_principal' => $validated['requires_principal'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('letter-types.index')
            ->with('status', "Jenis surat '{$letterType->name}' berhasil diperbarui.");
    }
}
