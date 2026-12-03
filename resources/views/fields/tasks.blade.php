<x-layouts::app :title="'Tindakan '.$field->name">
    <div class="space-y-6 field-work-page">
        <x-ui.page-heading :title="'Tindakan untuk '.$field->name" description="Susun pekerjaan yang perlu dilakukan. Periksa saran AI sebelum menjadikannya tindakan di lahan." />
        <x-field-tabs :$field /><x-field-messages />
        <div class="field-work-layout">
            <x-ui.panel class="space-y-4">
                <h2 class="text-xl font-semibold">Tambah tindakan sendiri</h2>
                <form action="{{ route('petani.fields.tasks.store', $field) }}" method="POST" class="space-y-4">@csrf
                    <flux:textarea name="title" label="Apa yang perlu dilakukan?" rows="3" required maxlength="500" placeholder="Contoh: Periksa saluran air di sisi barat.">{{ old('title') }}</flux:textarea>
                    <flux:textarea name="reason" label="Alasan / catatan (opsional)" rows="2" maxlength="1000">{{ old('reason') }}</flux:textarea>
                    <flux:input type="date" name="due_on" label="Target tanggal (opsional)" :value="old('due_on')" description="Target ditampilkan di daftar ini. Tidak mengirim pesan atau notifikasi ke perangkat." />
                    <flux:button type="submit" variant="primary" class="min-h-11">Tambah tindakan</flux:button>
                </form>
                <a class="ht-link inline-flex min-h-11 items-center text-sm underline" href="{{ route('petani.fields.show', $field) }}#saran-ai">Lihat saran AI dari data lahan</a>
            </x-ui.panel>
            <section class="min-w-0 space-y-4" aria-label="Daftar tindakan lahan">
                @forelse($tasks as $task)
                    <article class="field-task-entry">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-primary-soft px-3 py-1 font-semibold">{{ $task->completed_at ? 'Selesai' : ($task->due_on && $task->due_on->isBefore(today()) ? 'Terlewat' : 'Belum selesai') }}</span>
                            @if($task->due_on)<span class="text-ink-muted">Target {{ $task->due_on->translatedFormat('j F Y') }}</span>@endif
                            @if($task->recommendation)<span class="text-ink-muted">Dari saran AI {{ $task->recommendation->generated_at->translatedFormat('j F Y') }}</span>@else<span class="text-ink-muted">Ditambahkan sendiri</span>@endif
                        </div>
                        <h2 class="mt-3 break-words text-lg font-semibold">{{ $task->title }}</h2>
                        @if($task->reason)<details class="mt-3"><summary class="min-h-11 cursor-pointer text-sm text-ink-muted">Lihat alasan dan konteks</summary><p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed">{{ $task->reason }}</p>
                            @if($task->recommendation)<p class="mt-3 text-xs text-ink-muted">Tanggal observasi: {{ $task->recommendation->context_snapshot['ndvi']['latest']['observed_on'] ?? 'belum ada' }}. Keyakinan AI: {{ $task->recommendation->confidenceLabel() }}. Saran berasal dari data saat dibuat dan mungkin perlu diperiksa ulang.</p>@endif</details>@endif
                        <div class="mt-4 flex flex-wrap items-end gap-3">
                            <form action="{{ route('petani.fields.tasks.update', [$field, $task]) }}" method="POST">@csrf @method('PATCH')<input type="hidden" name="completed" value="{{ $task->completed_at ? '0' : '1' }}"><flux:button type="submit" variant="primary" class="min-h-11">{{ $task->completed_at ? 'Buka kembali' : 'Tandai selesai' }}</flux:button></form>
                            <form action="{{ route('petani.fields.tasks.delete', [$field, $task]) }}" method="POST" onsubmit="return confirm('Hapus tindakan ini?')">@csrf @method('DELETE')<flux:button type="submit" class="min-h-11">Hapus</flux:button></form>
                        </div>
                        @if(! $task->completed_at)<details class="mt-3"><summary class="min-h-11 cursor-pointer text-sm text-ink-muted">Ubah target tanggal</summary><form action="{{ route('petani.fields.tasks.update', [$field, $task]) }}" method="POST" class="mt-2 flex flex-wrap items-end gap-3">@csrf @method('PATCH')<input type="hidden" name="completed" value="0"><flux:input name="due_on" type="date" label="Target tanggal" :value="$task->due_on?->toDateString()" /><flux:button type="submit" class="min-h-11">Simpan target</flux:button></form></details>@endif
                    </article>
                @empty
                    <x-ui.empty-state icon="clipboard-document-check" title="Belum ada tindakan" description="Tambahkan pekerjaan sendiri atau pilih satu saran AI pada ringkasan lahan." />
                @endforelse
                {{ $tasks->links() }}
            </section>
        </div>
    </div>
</x-layouts::app>
