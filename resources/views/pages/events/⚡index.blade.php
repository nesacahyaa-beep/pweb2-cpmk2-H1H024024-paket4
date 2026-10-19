<?php

use App\Models\Event;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showForm = false;
    public ?int $eventId = null;

    #[Validate('required|string|max:255')]
    public string $nama = '';

    #[Validate('nullable|string|max:2000')]
    public string $deskripsi = '';

    #[Validate('required|date')]
    public string $tanggal = '';

    #[Validate('required|string|max:255')]
    public string $lokasi = '';

    #[Validate('required|integer|min:1|max:10000')]
    public string $kuota = '';

    protected function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'nama.max' => 'Nama event maksimal :max karakter.',
            'lokasi.max' => 'Lokasi maksimal :max karakter.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'kuota.integer' => 'Kuota harus berupa angka bulat.',
            'kuota.min' => 'Kuota minimal :min.',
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
                // withCount bersyarat: hanya peserta yang hadir
                'participants as hadir_count' => fn ($q) => $q->where('event_participant.hadir', true),
            ])
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('nama', 'like', "%{$this->search}%")
                      ->orWhere('lokasi', 'like', "%{$this->search}%");
                });
            })
            ->latest('tanggal')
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

        $this->resetForm();
        $this->eventId = $event->id;
        $this->nama = $event->nama;
        $this->deskripsi = $event->deskripsi ?? '';
        $this->tanggal = $event->tanggal->format('Y-m-d\TH:i');
        $this->lokasi = $event->lokasi;
        $this->kuota = (string) $event->kuota;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $data = $this->validate();

        if ($this->eventId) {
            $event = Event::findOrFail($this->eventId);
            $jumlah = $event->participants()->count();

            // T2: kuota tidak boleh lebih kecil dari jumlah pendaftar
            if ((int) $data['kuota'] < $jumlah) {
                $this->addError('kuota', "Kuota tidak boleh lebih kecil dari jumlah pendaftar ($jumlah orang).");
                return;
            }

            $event->update($data);
            $pesan = 'Event berhasil diperbarui.';
        } else {
            Event::create($data);
            $pesan = 'Event berhasil ditambahkan.';
        }

        $this->tutupForm();
        session()->flash('sukses', $pesan);
    }

    public function hapus(int $id): void
    {
        Event::findOrFail($id)->delete();
        session()->flash('sukses', 'Event berhasil dihapus.');
    }

    public function tutupForm(): void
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

<div class="space-y-4">
    <div class="flex flex-wrap gap-3 justify-between items-center">
        <h1 class="text-2xl font-bold">Daftar Event</h1>
        <button wire:click="create" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">
            + Tambah Event
        </button>
    </div>

    @if (session('sukses'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-2 rounded">
            {{ session('sukses') }}
        </div>
    @endif

    <input type="search" wire:model.live.debounce.300ms="search"
           placeholder="Cari nama atau lokasi event..."
           class="w-full border rounded px-3 py-2">

    <div wire:loading wire:target="search" class="text-sm text-gray-500">Mencari...</div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 text-left">
                <tr>
                    <th class="p-3">Event</th>
                    <th class="p-3">Tanggal</th>
                    <th class="p-3">Lokasi</th>
                    <th class="p-3">Terdaftar</th>
                    <th class="p-3">Kehadiran</th>
                    <th class="p-3 text-right">Aksi</th>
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
                        <td class="p-3 font-medium">{{ $event->nama }}</td>
                        <td class="p-3">{{ $event->tanggal->translatedFormat('d M Y H:i') }}</td>
                        <td class="p-3">{{ $event->lokasi }}</td>
                        <td class="p-3">{{ $event->participants_count }} / {{ $event->kuota }}</td>
                        <td class="p-3">
                            <div class="flex items-center gap-2">
                                <div class="w-20 h-2 bg-gray-200 rounded">
                                    <div class="h-2 bg-green-500 rounded" style="width: {{ $persen }}%"></div>
                                </div>
                                <span>{{ $persen }}% ({{ $event->hadir_count }}/{{ $event->participants_count }})</span>
                            </div>
                        </td>
                        <td class="p-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('events.show', $event) }}" wire:navigate class="text-indigo-600 hover:underline">Detail</a>
                            <button wire:click="edit({{ $event->id }})" class="text-amber-600 hover:underline">Edit</button>
                            <button wire:click="hapus({{ $event->id }})"
                                    wire:confirm="Yakin ingin menghapus event '{{ $event->nama }}'?"
                                    class="text-red-600 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">Belum ada event.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $this->events->links() }}

    {{-- Modal form --}}
    @if ($showForm)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
            <form wire:submit="simpan" class="bg-white rounded-lg shadow-xl w-full max-w-lg p-6 space-y-4">
                <h2 class="text-xl font-bold">{{ $eventId ? 'Edit Event' : 'Tambah Event' }}</h2>

                <div>
                    <label class="block text-sm font-medium">Nama event</label>
                    <input type="text" wire:model="nama" class="w-full border rounded px-3 py-2">
                    @error('nama') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium">Deskripsi</label>
                    <textarea wire:model="deskripsi" rows="3" class="w-full border rounded px-3 py-2"></textarea>
                    @error('deskripsi') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium">Tanggal</label>
                        <input type="datetime-local" wire:model="tanggal" class="w-full border rounded px-3 py-2">
                        @error('tanggal') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Kuota</label>
                        <input type="number" wire:model="kuota" class="w-full border rounded px-3 py-2">
                        @error('kuota') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium">Lokasi</label>
                    <input type="text" wire:model="lokasi" class="w-full border rounded px-3 py-2">
                    @error('lokasi') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="tutupForm" class="px-4 py-2 border rounded">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                            class="px-4 py-2 bg-indigo-600 text-white rounded disabled:opacity-50">
                        <span wire:loading.remove wire:target="simpan">Simpan</span>
                        <span wire:loading wire:target="simpan">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>