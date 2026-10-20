<?php

use App\Models\Participant;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;
    public ?int $participantId = null;

    public string $nim = '';
    public string $nama = '';
    public string $prodi = '';
    public string $email = '';

    protected function rules(): array
    {
        return [
            'nim' => ['required', 'string', 'max:20', Rule::unique('participants', 'nim')->ignore($this->participantId)],
            'nama' => ['required', 'string', 'max:100'],
            'prodi' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar, gunakan NIM lain.',
            'nim.max' => 'NIM maksimal :max karakter.',
            'nama.max' => 'Nama maksimal :max karakter.',
            'prodi.max' => 'Prodi maksimal :max karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal :max karakter.',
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
                      ->orWhere('nama', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(8);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $p = Participant::findOrFail($id);

        $this->resetValidation();
        $this->participantId = $p->id;
        $this->nim = $p->nim;
        $this->nama = $p->nama;
        $this->prodi = $p->prodi;
        $this->email = $p->email;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->participantId) {
            Participant::findOrFail($this->participantId)->update($data);
            session()->flash('success', 'Peserta berhasil diperbarui.');
        } else {
            Participant::create($data);
            session()->flash('success', 'Peserta berhasil ditambahkan.');
        }

        $this->closeForm();
    }

    public function delete(int $id): void
    {
        Participant::findOrFail($id)->delete();
        $this->resetPage();
        session()->flash('success', 'Peserta berhasil dihapus.');
    }

    public function closeForm(): void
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

<div>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Daftar Peserta</h1>
        <button wire:click="create" class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
            + Tambah Peserta
        </button>
    </div>

    @include('partials.flash')

    <div class="mb-3 flex items-center gap-3">
        <input type="text" wire:model.live.debounce.300ms="search"
               placeholder="Cari NIM / nama..."
               class="w-full max-w-sm rounded border px-3 py-2">
        <span wire:loading wire:target="search" class="text-sm text-gray-500">Memuat...</span>
    </div>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-600">
                <tr>
                    <th class="px-4 py-2">NIM</th>
                    <th class="px-4 py-2">Nama</th>
                    <th class="px-4 py-2">Prodi</th>
                    <th class="px-4 py-2">Email</th>
                    <th class="px-4 py-2">Jumlah Event</th>
                    <th class="px-4 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->participants as $p)
                    <tr wire:key="participant-{{ $p->id }}" class="border-t">
                        <td class="px-4 py-2">{{ $p->nim }}</td>
                        <td class="px-4 py-2 font-medium">{{ $p->nama }}</td>
                        <td class="px-4 py-2">{{ $p->prodi }}</td>
                        <td class="px-4 py-2">{{ $p->email }}</td>
                        <td class="px-4 py-2">{{ $p->events_count }}</td>
                        <td class="space-x-2 px-4 py-2">
                            <button wire:click="edit({{ $p->id }})" class="text-amber-600 hover:underline">Edit</button>
                            <button wire:click="delete({{ $p->id }})"
                                    wire:confirm="Yakin menghapus peserta '{{ $p->nama }}'? Pendaftarannya di semua event ikut terhapus."
                                    class="text-red-600 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada peserta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $this->participants->links() }}</div>

    @if ($showForm)
        <div class="fixed inset-0 z-10 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-lg bg-white p-6 shadow">
                <h2 class="mb-4 text-lg font-semibold">{{ $participantId ? 'Edit Peserta' : 'Tambah Peserta' }}</h2>

                <form wire:submit="save" class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium">NIM</label>
                        <input type="text" wire:model="nim" class="mt-1 w-full rounded border px-3 py-2">
                        @error('nim') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Nama</label>
                        <input type="text" wire:model="nama" class="mt-1 w-full rounded border px-3 py-2">
                        @error('nama') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Prodi</label>
                        <input type="text" wire:model="prodi" class="mt-1 w-full rounded border px-3 py-2">
                        @error('prodi') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Email</label>
                        <input type="text" wire:model="email" class="mt-1 w-full rounded border px-3 py-2">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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