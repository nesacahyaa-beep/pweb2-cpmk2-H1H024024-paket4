<?php

use App\Models\Event;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Event $event;
    public string $cari = '';

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    // ---------- Computed (T2 + T1 + T3) ----------

    #[Computed]
    public function terdaftar()
    {
        return $this->event->participants()->orderBy('nama')->get();
    }

    #[Computed]
    public function jumlahTerdaftar(): int
    {
        return $this->terdaftar->count();
    }

    #[Computed]
    public function jumlahHadir(): int
    {
        return $this->terdaftar->where('pivot.hadir', true)->count();
    }

    #[Computed]
    public function sisaKuota(): int
    {
        return max(0, $this->event->kuota - $this->jumlahTerdaftar);
    }

    #[Computed]
    public function persenKuota(): int
    {
        return $this->event->kuota > 0
            ? (int) round($this->jumlahTerdaftar / $this->event->kuota * 100)
            : 0;
    }

    #[Computed]
    public function hasilCari()
    {
        $kata = trim($this->cari);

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

    // ---------- Actions ----------

    public function daftar(int $participantId): void
    {
        $hasil = DB::transaction(function () use ($participantId) {
            // kunci baris event agar dua pendaftaran bersamaan tidak melewati kuota
            $event = Event::whereKey($this->event->id)->lockForUpdate()->firstOrFail();

            if ($event->participants()->where('participants.id', $participantId)->exists()) {
                return 'Peserta sudah terdaftar di event ini.';
            }

            if ($event->participants()->count() >= $event->kuota) {
                return 'Pendaftaran ditolak: kuota event sudah penuh.';
            }

            $event->participants()->attach($participantId, ['hadir' => false]);

            return null;
        });

        $this->segarkan();

        if ($hasil) {
            session()->flash('galat', $hasil);
            return;
        }

        $this->cari = '';
        session()->flash('sukses', 'Peserta berhasil didaftarkan.');
    }

    public function batalkan(int $participantId): void
    {
        $this->event->participants()->detach($participantId);

        $this->segarkan();
        session()->flash('sukses', 'Pendaftaran peserta dibatalkan.');
    }

    // T3: checkbox langsung tersimpan ke pivot
    public function setHadir(int $participantId, bool $hadir): void
    {
        $this->event->participants()->updateExistingPivot($participantId, ['hadir' => $hadir]);

        $this->segarkan();
    }

    // T3: tombol "Tandai Semua Hadir"
    public function tandaiSemuaHadir(): void
    {
        DB::table('event_participant')
            ->where('event_id', $this->event->id)
            ->update(['hadir' => true, 'updated_at' => now()]);

        $this->segarkan();
        session()->flash('sukses', 'Semua peserta ditandai hadir.');
    }

    // hapus cache computed agar render berikutnya mengambil data terbaru
    private function segarkan(): void
    {
        unset(
            $this->terdaftar,
            $this->jumlahTerdaftar,
            $this->jumlahHadir,
            $this->sisaKuota,
            $this->persenKuota,
            $this->hasilCari,
        );
    }
};
?>

<div class="space-y-6">
    <a href="{{ route('events.index') }}" wire:navigate class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar event</a>

    @if (session('sukses'))
        <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-2 rounded">{{ session('sukses') }}</div>
    @endif
    @if (session('galat'))
        <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-2 rounded">{{ session('galat') }}</div>
    @endif

    {{-- Info event + kuota (T2) --}}
    <div class="bg-white rounded-lg shadow p-5 space-y-3">
        <h1 class="text-2xl font-bold">{{ $event->nama }}</h1>
        <p class="text-gray-600 text-sm">
            {{ $event->tanggal->translatedFormat('l, d F Y H:i') }} &middot; {{ $event->lokasi }}
        </p>
        @if ($event->deskripsi)
            <p>{{ $event->deskripsi }}</p>
        @endif

        <div>
            <div class="flex justify-between text-sm mb-1">
                <span>Terisi {{ $this->jumlahTerdaftar }} dari {{ $event->kuota }}</span>
                <span class="font-semibold">Sisa kuota: {{ $this->sisaKuota }}</span>
            </div>
            <div class="h-3 bg-gray-200 rounded">
                <div class="h-3 rounded {{ $this->persenKuota >= 100 ? 'bg-red-500' : 'bg-indigo-500' }}"
                     style="width: {{ min($this->persenKuota, 100) }}%"></div>
            </div>
        </div>
    </div>

    {{-- Pendaftaran lewat pencarian (T1) --}}
    <div class="bg-white rounded-lg shadow p-5 space-y-3">
        <h2 class="font-semibold">Daftarkan peserta</h2>
        <input type="search" wire:model.live.debounce.300ms="cari"
               placeholder="Ketik NIM atau nama (min. 2 karakter)..."
               class="w-full border rounded px-3 py-2">
        <div wire:loading wire:target="cari" class="text-sm text-gray-500">Mencari...</div>

        @if (mb_strlen(trim($cari)) >= 2)
            <ul class="divide-y">
                @forelse ($this->hasilCari as $p)
                    @php $sudah = $this->terdaftar->contains('id', $p->id); @endphp
                    <li wire:key="cari-{{ $p->id }}" class="py-2 flex justify-between items-center">
                        <span>{{ $p->nim }} &mdash; {{ $p->nama }} <span class="text-gray-500 text-sm">({{ $p->prodi }})</span></span>
                        @if ($sudah)
                            <span class="text-sm text-gray-500">Sudah terdaftar</span>
                        @elseif ($this->sisaKuota === 0)
                            <span class="text-sm text-red-600">Kuota penuh</span>
                        @else
                            <button wire:click="daftar({{ $p->id }})" wire:loading.attr="disabled"
                                    class="px-3 py-1 bg-indigo-600 text-white rounded text-sm disabled:opacity-50">
                                Daftarkan
                            </button>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-gray-500 text-sm">Tidak ada peserta yang cocok.</li>
                @endforelse
            </ul>
        @endif
    </div>

    {{-- Presensi (T3) --}}
    <div class="bg-white rounded-lg shadow p-5 space-y-3">
        <div class="flex flex-wrap justify-between items-center gap-2">
            <h2 class="font-semibold">
                Peserta terdaftar &middot; hadir {{ $this->jumlahHadir }}/{{ $this->jumlahTerdaftar }}
            </h2>
            <button wire:click="tandaiSemuaHadir"
                    wire:confirm="Tandai semua peserta hadir?"
                    @disabled($this->jumlahTerdaftar === 0)
                    class="px-3 py-1 bg-green-600 text-white rounded text-sm disabled:opacity-50">
                Tandai Semua Hadir
            </button>
        </div>

        <table class="w-full text-sm">
            <thead class="bg-gray-100 text-left">
                <tr>
                    <th class="p-2">Hadir</th>
                    <th class="p-2">NIM</th>
                    <th class="p-2">Nama</th>
                    <th class="p-2">Prodi</th>
                    <th class="p-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->terdaftar as $p)
                    <tr wire:key="peserta-{{ $p->id }}" class="border-t">
                        <td class="p-2">
                            <input type="checkbox"
                                   @checked($p->pivot->hadir)
                                   wire:change="setHadir({{ $p->id }}, $event.target.checked)">
                        </td>
                        <td class="p-2">{{ $p->nim }}</td>
                        <td class="p-2">{{ $p->nama }}</td>
                        <td class="p-2">{{ $p->prodi }}</td>
                        <td class="p-2 text-right">
                            <button wire:click="batalkan({{ $p->id }})"
                                    wire:confirm="Batalkan pendaftaran {{ $p->nama }}?"
                                    class="text-red-600 hover:underline">Batalkan</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-4 text-center text-gray-500">Belum ada peserta terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>