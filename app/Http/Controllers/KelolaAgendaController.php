<?php

namespace App\Http\Controllers;

use App\Aktivitas;
use App\Http\Requests\AgendaRequest;
use App\Models\Agenda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelolaAgendaController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'in:terjadwal,batal,selesai'],
            'edit' => ['nullable', 'integer', 'min:1'],
            'baru' => ['nullable', 'boolean'],
        ]);

        $agenda = Agenda::query()
            ->when($filter['q'] ?? null, fn ($q, $keyword) => $q->where(function ($q) use ($keyword) {
                $q->whereLike('judul', "%{$keyword}%")
                    ->orWhereLike('lokasi', "%{$keyword}%")
                    ->orWhereLike('jenis_kegiatan', "%{$keyword}%");
            }))
            ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('mulai_pada')
            ->paginate(10)
            ->appends($request->only('q', 'status'));

        $item = new Agenda;

        if (! empty($filter['edit'])) {
            abort_unless($request->user()->can('data.update'), 403);
            $item = Agenda::findOrFail($filter['edit']);
        }
        if ($request->boolean('baru')) {
            abort_unless($request->user()->can('data.create'), 403);
        }

        return view('kelola.agenda.index', compact('agenda', 'item', 'filter'));
    }

    public function store(AgendaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $mulai = Carbon::parse($data['mulai_pada'], 'Asia/Makassar')->utc();
        $selesai = Carbon::parse($data['selesai_pada'], 'Asia/Makassar')->utc();

        if (! $request->boolean('abaikan_benturan')) {
            $benturan = Agenda::benturan($mulai, $selesai, $data['lokasi'])->get();
            if ($benturan->isNotEmpty()) {
                return back()->withInput()->withErrors([
                    'benturan' => 'Jadwal bentrok dengan: '.$benturan->pluck('judul')->join(', ')
                        .'. Centang "Tetap simpan" bila ingin melanjutkan.',
                ]);
            }
        }

        $data['mulai_pada'] = $mulai;
        $data['selesai_pada'] = $selesai;
        $data['status'] = 'terjadwal';
        $data['dibuat_oleh'] = $request->user()->getKey();
        unset($data['abaikan_benturan']);

        $agenda = DB::transaction(fn () => Agenda::create($data));
        Aktivitas::agenda($agenda, 'tambah');

        return to_route('kelola.agenda.index')->with('status', 'Agenda berhasil ditambahkan.');
    }

    public function update(AgendaRequest $request, Agenda $agenda): RedirectResponse
    {
        if (! $agenda->bisaDiubah()) {
            return back()->withErrors(['status' => 'Agenda yang sudah dibatalkan atau selesai tidak dapat diubah.']);
        }

        $data = $request->validated();
        $mulai = Carbon::parse($data['mulai_pada'], 'Asia/Makassar')->utc();
        $selesai = Carbon::parse($data['selesai_pada'], 'Asia/Makassar')->utc();

        if (! $request->boolean('abaikan_benturan')) {
            $benturan = Agenda::benturan($mulai, $selesai, $data['lokasi'], $agenda->getKey())->get();
            if ($benturan->isNotEmpty()) {
                return back()->withInput()->withErrors([
                    'benturan' => 'Jadwal bentrok dengan: '.$benturan->pluck('judul')->join(', ')
                        .'. Centang "Tetap simpan" bila ingin melanjutkan.',
                ]);
            }
        }

        $data['mulai_pada'] = $mulai;
        $data['selesai_pada'] = $selesai;
        unset($data['abaikan_benturan']);

        DB::transaction(fn () => $agenda->update($data));
        Aktivitas::agenda($agenda, 'ubah');

        return to_route('kelola.agenda.index')->with('status', 'Agenda berhasil diperbarui.');
    }

    public function batalkan(Request $request, Agenda $agenda): RedirectResponse
    {
        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['alasan_pembatalan' => 'alasan pembatalan']);

        if (! $agenda->bisaDiubah()) {
            return back()->withErrors(['status' => 'Hanya agenda berstatus terjadwal yang dapat dibatalkan.']);
        }

        $agenda->update([
            'status' => 'batal',
            'alasan_pembatalan' => $data['alasan_pembatalan'],
        ]);
        Aktivitas::agenda($agenda, 'batal', $data['alasan_pembatalan']);

        return to_route('kelola.agenda.index')->with('status', 'Agenda dibatalkan.');
    }

    public function selesai(Agenda $agenda): RedirectResponse
    {
        if (! $agenda->bisaDiubah()) {
            return back()->withErrors(['status' => 'Hanya agenda berstatus terjadwal yang dapat diselesaikan.']);
        }

        $agenda->update(['status' => 'selesai']);
        Aktivitas::agenda($agenda, 'selesai');

        return to_route('kelola.agenda.index')->with('status', 'Agenda ditandai selesai.');
    }
}