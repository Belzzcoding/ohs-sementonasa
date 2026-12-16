<?php

namespace App\Http\Controllers;

use App\Http\Requests\DokumenRequest;
use App\Models\Dokumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelolaDokumenController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'grup' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,arsip'],
            'edit' => ['nullable', 'integer', 'min:1'],
            'baru' => ['nullable', 'boolean'],
        ]);

        $arsip = ($filter['status'] ?? '') === 'arsip';

        if ($arsip) {
            abort_unless($request->user()->can('data.restore'), 403);
        }

        $dokumen = Dokumen::query()
            ->when($arsip, fn ($query) => $query->onlyTrashed())
            ->when($filter['grup'] ?? null, fn ($query, $grup) =>
                $query->where('grup', $grup)
            )
            ->when($filter['q'] ?? null, function ($query, $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('judul', "%{$keyword}%")
                        ->orWhereLike('deskripsi', "%{$keyword}%");
                });
            })

            ->orderBy('grup')
            ->orderBy('judul')
            ->orderBy('id_dokumen')
            ->paginate(10)
            ->appends($request->only('q', 'grup', 'status'));

        $grup = $arsip
            ? Dokumen::onlyTrashed()
                ->distinct()
                ->orderBy('grup')
                ->pluck('grup')
                ->all()
            : Dokumen::daftarGrup();

        $item = new Dokumen;

        if (! empty($filter['edit'])) {
            abort_unless($request->user()->can('data.update'), 403);
            $item = Dokumen::findOrFail($filter['edit']);
        }

        if ($request->boolean('baru')) {
            abort_unless($request->user()->can('data.create'), 403);
        }

        return view('kelola.dokumen.index', compact(
            'dokumen',
            'grup',
            'item',
            'arsip',
            'filter'
        ));
    }

    public function store(DokumenRequest $request): RedirectResponse
    {
        DB::transaction(
            fn () => Dokumen::create($request->validated())
        );

        return $this->success('Dokumen berhasil ditambahkan.');
    }

    public function update(
        DokumenRequest $request,
        Dokumen $dokumen
    ): RedirectResponse {
        $dokumen->update($request->validated());

        return $this->success('Dokumen berhasil diperbarui.');
    }

    public function destroy(Dokumen $dokumen): RedirectResponse
    {
        $dokumen->delete();

        return $this->success('Dokumen berhasil dihapus.');
    }

    public function restore(Dokumen $dokumen): RedirectResponse
    {
        abort_unless($dokumen->trashed(), 404);

        $dokumen->restore();

        return $this->success('Dokumen berhasil dipulihkan.');
    }

    private function success(string $message): RedirectResponse
    {
        return to_route('kelola.dokumen.index')
            ->with('status', $message);
    }
}
