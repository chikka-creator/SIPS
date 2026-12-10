<aside class="sticky top-20 hidden lg:block" aria-label="Pratinjau surat">
    <p class="mb-2 text-sm font-medium text-muted">Pratinjau</p>
    <div class="border border-line bg-surface p-8 font-letter text-sm leading-relaxed text-ink" x-show="mode === 'form'">
        <div class="border-b-[3px] border-double border-brand pb-3 text-center">
            <p class="text-base font-bold uppercase">{{ \App\Models\Setting::getValue('school_name', 'SMKN 1 Surabaya') }}</p>
            <p class="mt-0.5 text-xs text-muted">{{ \App\Models\Setting::getValue('school_address', '') }}</p>
        </div>

        <p class="mt-5 text-center font-bold underline" x-text="letterTypeLabel || 'Jenis surat'">Jenis surat</p>
        <p class="mt-1 text-center text-xs text-muted">Nomor surat diterbitkan setelah disetujui</p>

        <dl class="mt-5 space-y-1">
            <div><span class="text-muted">Organisasi:</span> <span x-text="organizationLabel || '-'"></span></div>
            <div><span class="text-muted">Kegiatan:</span> <span x-text="title || '-'"></span></div>
            <div><span class="text-muted">Tanggal:</span> <span x-text="activity_date_start || '-'"></span><span x-show="activity_date_end && activity_date_end !== activity_date_start"> s.d. <span x-text="activity_date_end"></span></span></div>
            <div><span class="text-muted">Tempat:</span> <span x-text="location || '-'"></span></div>
            <div><span class="text-muted">Penanggung jawab:</span> <span x-text="person_in_charge || '-'"></span></div>
        </dl>

        <p class="mt-4 whitespace-pre-line text-justify" x-text="description || 'Deskripsi kegiatan akan tampil di sini.'"></p>
        <p class="mt-3" x-show="participants"><span class="text-muted">Peserta:</span> <span x-text="participants"></span></p>
        <p class="mt-3" x-show="amount"><span class="text-muted">Jumlah anggaran:</span> Rp<span x-text="amount"></span></p>
        <div class="mt-3" x-show="students">
            <p class="text-muted">Daftar siswa:</p>
            <p class="whitespace-pre-line" x-text="students"></p>
        </div>

        <div class="mt-10">
            <p>Waka Kesiswaan,</p>
            <div class="h-14"></div>
            <p class="font-bold underline">{{ \App\Models\Setting::getValue('waka_name') ?: 'Waka Kesiswaan' }}</p>
        </div>
    </div>

    <div class="border border-line bg-surface p-8 text-sm text-muted" x-show="mode === 'upload'" x-cloak>
        <p class="font-medium text-ink">Mode unggah file</p>
        <p class="mt-2">Pratinjau isi tidak ditampilkan. File asli (<span x-text="title || 'surat'"></span>) akan diperiksa peninjau dari file yang diunggah.</p>
    </div>
</aside>
