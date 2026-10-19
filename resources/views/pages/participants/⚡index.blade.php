<?php

use App\Models\Participant;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showForm = false;
    public ?int $participantId = null;

    public string $nim = '';
    public string $nama = '';
    public string $prodi = '';
    public string $email = '';

    // rules() dipakai karena aturan unique perlu ignore id saat edit
    protected function rules(): array
    {
        return [
            'nim' => ['required', 'string', 'max:20',
                Rule::unique('participants', 'nim')->ignore($this->participantId)],
            'nama' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'email.email' => 'Format email tidak valid.',
            'max' => ':attribute terlalu panjang (maksimal :max karakter).',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['nim' => 'NIM', 'nama' => 'Nama', 'prodi' => 'Prodi', 'email' => 'Email'];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function participants()
    {
        return Participant::query()
            ->withCount('events')
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('nim', 'like', "%{$this->search}%")
                      ->orWhere('nama', 'like', "%{$this->search}%")
                      ->orWhere('prodi', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $p = Participant::findOrFail($id);

        $this->resetForm();
        $this->participantId = $p->id;
        $this->nim = $p->nim;
        $this->nama = $p->nama;
        $this->prodi = $p->prodi;
        $this->email = $p->email;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $data = $this->validate();

        if ($this->participantId) {
            Participant::findOrFail($this->participantId)->update($data);
            $pesan = 'Peserta berhasil diperbarui.';
        } else {
            Participant::create($data);
            $pesan = 'Peserta berhasil ditambahkan.';
        }

        $this->tutupForm();
        session()->flash('sukses', $pesan);
    }

    public function hapus(int $id): void
    {
        Participant::findOrFail($id)->delete();
        session()->flash('sukses', 'Peserta berhasil dihapus.');
    }

    public function tutupForm(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->reset(['participantId', 'nim', 'nama', 'prodi', 'email']);
        $this->resetValidation();
    }
};
?>

<div class="space-y-4">
    <div class="flex flex-wrap gap-3 justify-between items-center">
        <h1 class="text-2xl font-bold">Daftar Peserta</h1>
        <button wire:click="create" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">
            + Tambah Peserta
        </button>
    </div>

    @if (session('sukses'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-2 rounded">
            {{ session('sukses') }}
        </div>
    @endif

    <input type="search" wire:model.live.debounce.300ms="search"
           placeholder="Cari NIM, nama, atau prodi..."
           class="w-full border rounded px-3 py-2">
    <div wire:loading wire:target="search" class="text-sm text-gray-500">Mencari...</div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 text-left">
                <tr>
                    <th class="p-3">NIM</th>
                    <th class="p-3">Nama</th>
                    <th class="p-3">Prodi</th>
                    <th class="p-3">Email</th>
                    <th class="p-3">Jumlah event</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->participants as $p)
                    <tr wire:key="peserta-{{ $p->id }}" class="border-t">
                        <td class="p-3">{{ $p->nim }}</td>
                        <td class="p-3 font-medium">{{ $p->nama }}</td>
                        <td class="p-3">{{ $p->prodi }}</td>
                        <td class="p-3">{{ $p->email }}</td>
                        <td class="p-3">{{ $p->events_count }}</td>
                        <td class="p-3 text-right space-x-2 whitespace-nowrap">
                            <button wire:click="edit({{ $p->id }})" class="text-amber-600 hover:underline">Edit</button>
                            <button wire:click="hapus({{ $p->id }})"
                                    wire:confirm="Hapus peserta '{{ $p->nama }}'? Pendaftarannya di semua event juga ikut terhapus."
                                    class="text-red-600 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">Belum ada peserta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $this->participants->links() }}

    @if ($showForm)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
            <form wire:submit="simpan" class="bg-white rounded-lg shadow-xl w-full max-w-lg p-6 space-y-4">
                <h2 class="text-xl font-bold">{{ $participantId ? 'Edit Peserta' : 'Tambah Peserta' }}</h2>

                <div>
                    <label class="block text-sm font-medium">NIM</label>
                    <input type="text" wire:model="nim" class="w-full border rounded px-3 py-2">
                    @error('nim') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Nama</label>
                    <input type="text" wire:model="nama" class="w-full border rounded px-3 py-2">
                    @error('nama') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Prodi</label>
                    <input type="text" wire:model="prodi" class="w-full border rounded px-3 py-2">
                    @error('prodi') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium">Email</label>
                    <input type="text" wire:model="email" class="w-full border rounded px-3 py-2">
                    @error('email') <p class="text-red-600 text-sm mt-1">{{ $message }}</p> @enderror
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