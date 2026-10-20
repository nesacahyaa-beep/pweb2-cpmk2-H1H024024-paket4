<?php

use App\Models\Event;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public Event $event;
    public string $search = '';

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    // Daftar peserta terdaftar (di-cache selama satu request oleh #[Computed])
    #[Computed]
    public function registrants()
    {
        return $this->event->participants()->orderBy('participants.nama')->get();
    }

    #[Computed]
    public function terdaftar(): int
    {
        return $this->registrants->count();
    }

    #[Computed]
    public function jumlahHadir(): int
    {
        return $this->registrants->filter(fn ($p) => $p->pivot->hadir)->count();
    }

    // T2: sisa kuota dan progress bar
    #[Computed]
    public function sisaKuota(): int
    {
        return max(0, $this->event->kuota - $this->terdaftar);
    }

    #[Computed]
    public function persenTerisi(): int
    {
        if ($this->event->kuota < 1) {
            return 0;
        }

        return (int) min(100, round($this->terdaftar / $this->event->kuota * 100));
    }

    #[Computed]
    public function idTerdaftar(): array
    {
        return $this->registrants->pluck('id')->all();
    }

    // T1: pencarian peserta (NIM / nama)
    #[Computed]
    public function hasilCari()
    {
        $kata = trim($this->search);

        if (mb_strlen($kata) < 2) {
            return collect();
        }

        return Participant::query()
            ->where(function ($q) use ($kata) {
                $q->where('nim', 'like', "%{$kata}%")
                  ->orWhere('nama', 'like', "%{$kata}%");
            })
            ->orderBy('nama')
            ->limit(8)
            ->get();
    }

    // T1 + T2: daftarkan peserta (tolak jika sudah terdaftar atau kuota penuh)
    public function daftarkan(int $participantId): void
    {
        $participant = Participant::findOrFail($participantId);

        $hasil = DB::transaction(function () use ($participant) {
            $event = Event::lockForUpdate()->findOrFail($this->event->id);

            if ($event->participants()->where('participants.id', $participant->id)->exists()) {
                return 'sudah';
            }

            if ($event->participants()->count() >= $event->kuota) {
                return 'penuh';
            }

            $event->participants()->syncWithoutDetaching([
                $participant->id => ['hadir' => false],
            ]);

            return 'ok';
        });

        match ($hasil) {
            'sudah' => session()->flash('error', "{$participant->nama} sudah terdaftar di event ini."),
            'penuh' => session()->flash('error', 'Pendaftaran ditolak: kuota event sudah penuh.'),
            default => session()->flash('success', "{$participant->nama} berhasil didaftarkan."),
        };

        $this->search = '';
        $this->refreshData();
    }

    // T1: batalkan pendaftaran
    public function batalkan(int $participantId): void
    {
        $this->event->participants()->detach($participantId);

        session()->flash('success', 'Pendaftaran peserta berhasil dibatalkan.');
        $this->refreshData();
    }

    // T3: toggle kehadiran satu peserta langsung ke pivot
    public function toggleHadir(int $participantId): void
    {
        $peserta = $this->event->participants()->where('participants.id', $participantId)->first();

        if (! $peserta) {
            return;
        }

        $this->event->participants()->updateExistingPivot($participantId, [
            'hadir' => ! $peserta->pivot->hadir,
        ]);

        $this->refreshData();
    }

    // T3: tandai semua hadir
    public function tandaiSemuaHadir(): void
    {
        foreach ($this->registrants as $p) {
            $this->event->participants()->updateExistingPivot($p->id, ['hadir' => true]);
        }

        session()->flash('success', 'Semua peserta ditandai hadir.');
        $this->refreshData();
    }

    // Hapus cache #[Computed] agar render berikutnya memakai data terbaru
    private function refreshData(): void
    {
        unset(
            $this->registrants,
            $this->terdaftar,
            $this->jumlahHadir,
            $this->sisaKuota,
            $this->persenTerisi,
            $this->idTerdaftar,
            $this->hasilCari,
        );
    }
};
?>

<div>
    <a href="{{ route('events.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar event</a>

    <div class="mt-2 mb-4">
        <h1 class="text-2xl font-bold">{{ $event->nama }}</h1>
        <p class="text-sm text-gray-600">
            {{ $event->tanggal->format('d/m/Y') }} &middot; {{ $event->lokasi }}
        </p>
        @if ($event->deskripsi)
            <p class="mt-1 text-gray-700">{{ $event->deskripsi }}</p>
        @endif
    </div>

    @include('partials.flash')

    {{-- T2: kuota + progress bar --}}
    <div class="mb-6 rounded bg-white p-4 shadow">
        <div class="mb-1 flex justify-between text-sm">
            <span>Terdaftar: <b>{{ $this->terdaftar }}</b> / {{ $event->kuota }}</span>
            <span>Sisa kuota: <b>{{ $this->sisaKuota }}</b></span>
        </div>
        <div class="h-3 w-full overflow-hidden rounded bg-gray-200">
            <div class="h-3 {{ $this->sisaKuota === 0 ? 'bg-red-500' : 'bg-indigo-600' }}"
                 style="width: {{ $this->persenTerisi }}%"></div>
        </div>
        @if ($this->sisaKuota === 0)
            <p class="mt-1 text-sm text-red-600">Kuota penuh, pendaftaran ditutup.</p>
        @endif
    </div>

    {{-- T1: cari dan daftarkan peserta --}}
    <div class="mb-6 rounded bg-white p-4 shadow">
        <h2 class="mb-2 font-semibold">Daftarkan Peserta</h2>
        <input type="text" wire:model.live.debounce.300ms="search"
               placeholder="Ketik minimal 2 huruf NIM / nama..."
               class="w-full max-w-md rounded border px-3 py-2">
        <span wire:loading wire:target="search" class="ml-2 text-sm text-gray-500">Mencari...</span>

        @if ($this->hasilCari->isNotEmpty())
            <ul class="mt-3 max-w-md divide-y rounded border">
                @foreach ($this->hasilCari as $p)
                    @php $sudah = in_array($p->id, $this->idTerdaftar); @endphp
                    <li wire:key="cari-{{ $p->id }}" class="flex items-center justify-between px-3 py-2 text-sm">
                        <span>{{ $p->nim }} &ndash; {{ $p->nama }}</span>
                        @if ($sudah)
                            <span class="text-gray-500">Sudah terdaftar</span>
                        @else
                            <button wire:click="daftarkan({{ $p->id }})"
                                    wire:loading.attr="disabled"
                                    @disabled($this->sisaKuota === 0)
                                    class="rounded bg-indigo-600 px-3 py-1 text-white disabled:opacity-40">
                                Daftarkan
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @elseif (mb_strlen(trim($search)) >= 2)
            <p class="mt-2 text-sm text-gray-500">Peserta tidak ditemukan.</p>
        @endif
    </div>

    {{-- T3: presensi --}}
    <div class="rounded bg-white p-4 shadow">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-semibold">
                Peserta Terdaftar ({{ $this->jumlahHadir }} hadir dari {{ $this->terdaftar }})
            </h2>
            <button wire:click="tandaiSemuaHadir"
                    wire:loading.attr="disabled"
                    @disabled($this->terdaftar === 0)
                    class="rounded bg-green-600 px-3 py-1 text-sm text-white disabled:opacity-40">
                Tandai Semua Hadir
            </button>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-600">
                <tr>
                    <th class="px-3 py-2">Hadir</th>
                    <th class="px-3 py-2">NIM</th>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Prodi</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->registrants as $p)
                    <tr wire:key="reg-{{ $p->id }}" class="border-t">
                        <td class="px-3 py-2">
                            <input type="checkbox" @checked($p->pivot->hadir)
                                   wire:change="toggleHadir({{ $p->id }})">
                        </td>
                        <td class="px-3 py-2">{{ $p->nim }}</td>
                        <td class="px-3 py-2">{{ $p->nama }}</td>
                        <td class="px-3 py-2">{{ $p->prodi }}</td>
                        <td class="px-3 py-2">
                            <button wire:click="batalkan({{ $p->id }})"
                                    wire:confirm="Batalkan pendaftaran {{ $p->nama }}?"
                                    class="text-red-600 hover:underline">Batalkan</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">Belum ada peserta terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>