<?php

use App\Models\Event;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;
    public ?int $eventId = null;

    public string $nama = '';
    public string $deskripsi = '';
    public string $tanggal = '';
    public string $lokasi = '';
    public ?int $kuota = null;

    protected function rules(): array
    {
        // T2: kuota tidak boleh lebih kecil dari jumlah pendaftar saat ini
        $minKuota = 1;
        if ($this->eventId) {
            $minKuota = max(1, Event::findOrFail($this->eventId)->participants()->count());
        }

        return [
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'tanggal' => ['required', 'date'],
            'lokasi' => ['required', 'string', 'max:150'],
            'kuota' => ['required', 'integer', 'min:' . $minKuota, 'max:10000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'nama.max' => 'Nama event maksimal :max karakter.',
            'deskripsi.max' => 'Deskripsi maksimal :max karakter.',
            'lokasi.max' => 'Lokasi maksimal :max karakter.',
            'kuota.min' => 'Kuota minimal :min (tidak boleh kurang dari jumlah pendaftar saat ini).',
            'kuota.max' => 'Kuota maksimal :max.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'nama' => 'Nama event',
            'deskripsi' => 'Deskripsi',
            'tanggal' => 'Tanggal',
            'lokasi' => 'Lokasi',
            'kuota' => 'Kuota',
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function events()
    {
        return Event::query()
            ->withCount([
                'participants',
                // T3: hitung yang hadir saja (withCount bersyarat pada kolom pivot)
                'participants as hadir_count' => fn ($q) => $q->where('event_participant.hadir', true),
            ])
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('nama', 'like', "%{$this->search}%")
                      ->orWhere('lokasi', 'like', "%{$this->search}%");
                });
            })
            ->orderByDesc('tanggal')
            ->paginate(8);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $event = Event::findOrFail($id);

        $this->resetValidation();
        $this->eventId = $event->id;
        $this->nama = $event->nama;
        $this->deskripsi = $event->deskripsi ?? '';
        $this->tanggal = $event->tanggal->format('Y-m-d');
        $this->lokasi = $event->lokasi;
        $this->kuota = $event->kuota;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->eventId) {
            Event::findOrFail($this->eventId)->update($data);
            session()->flash('success', 'Event berhasil diperbarui.');
        } else {
            Event::create($data);
            session()->flash('success', 'Event berhasil ditambahkan.');
        }

        $this->closeForm();
    }

    public function delete(int $id): void
    {
        Event::findOrFail($id)->delete();
        $this->resetPage();
        session()->flash('success', 'Event berhasil dihapus.');
    }

    public function closeForm(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->reset(['eventId', 'nama', 'deskripsi', 'tanggal', 'lokasi', 'kuota']);
        $this->resetValidation();
    }
};
?>

<div>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Daftar Event</h1>
        <button wire:click="create" class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
            + Tambah Event
        </button>
    </div>

    @include('partials.flash')

    <div class="mb-3 flex items-center gap-3">
        <input type="text" wire:model.live.debounce.300ms="search"
               placeholder="Cari nama / lokasi event..."
               class="w-full max-w-sm rounded border px-3 py-2">
        <span wire:loading wire:target="search" class="text-sm text-gray-500">Memuat...</span>
    </div>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-600">
                <tr>
                    <th class="px-4 py-2">Nama</th>
                    <th class="px-4 py-2">Tanggal</th>
                    <th class="px-4 py-2">Lokasi</th>
                    <th class="px-4 py-2">Terdaftar / Kuota</th>
                    <th class="px-4 py-2">Kehadiran</th>
                    <th class="px-4 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->events as $event)
                    @php
                        $persen = $event->participants_count > 0
                            ? round($event->hadir_count / $event->participants_count * 100)
                            : 0;
                    @endphp
                    <tr wire:key="event-{{ $event->id }}" class="border-t">
                        <td class="px-4 py-2 font-medium">{{ $event->nama }}</td>
                        <td class="px-4 py-2">{{ $event->tanggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-2">{{ $event->lokasi }}</td>
                        <td class="px-4 py-2">{{ $event->participants_count }} / {{ $event->kuota }}</td>
                        <td class="px-4 py-2">{{ $persen }}% ({{ $event->hadir_count }} hadir)</td>
                        <td class="space-x-2 px-4 py-2">
                            <a href="{{ route('events.show', $event) }}" wire:navigate class="text-indigo-600 hover:underline">Detail</a>
                            <button wire:click="edit({{ $event->id }})" class="text-amber-600 hover:underline">Edit</button>
                            <button wire:click="delete({{ $event->id }})"
                                    wire:confirm="Yakin menghapus event '{{ $event->nama }}'?"
                                    class="text-red-600 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada event.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $this->events->links() }}</div>

    @if ($showForm)
        <div class="fixed inset-0 z-10 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-lg font-semibold">{{ $eventId ? 'Edit Event' : 'Tambah Event' }}</h2>

                <form wire:submit="save" class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium">Nama Event</label>
                        <input type="text" wire:model="nama" class="mt-1 w-full rounded border px-3 py-2">
                        @error('nama') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium">Deskripsi</label>
                        <textarea wire:model="deskripsi" rows="3" class="mt-1 w-full rounded border px-3 py-2"></textarea>
                        @error('deskripsi') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium">Tanggal</label>
                            <input type="date" wire:model="tanggal" class="mt-1 w-full rounded border px-3 py-2">
                            @error('tanggal') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Kuota</label>
                            <input type="number" wire:model="kuota" class="mt-1 w-full rounded border px-3 py-2">
                            @error('kuota') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium">Lokasi</label>
                        <input type="text" wire:model="lokasi" class="mt-1 w-full rounded border px-3 py-2">
                        @error('lokasi') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <span wire:loading wire:target="save" class="text-sm text-gray-500">Menyimpan...</span>
                        <button type="button" wire:click="closeForm" class="rounded border px-4 py-2">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                                class="rounded bg-indigo-600 px-4 py-2 text-white disabled:opacity-50">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>