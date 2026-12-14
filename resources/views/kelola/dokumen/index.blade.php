@extends('layout.kelola', [
    'label' => 'Dokumen', 'icon' => 'folder-open', 'action' => 'Tambah dokumen', 'import' => false,
    'filterKey' => 'grup',
    'reportUrl' => route('dokumen', request()->only('grup')),
])
@section('heading', 'Katalog dokumen')
@section('description')
    {{ $total }} dokumen dalam {{ count($groups) }} grup
@endsection
@section('content')
    <x-kelola-table :columns="['Nama dokumen', 'Grup', 'Urutan', 'Tautan']" placeholder="Cari dokumen atau grup">
        @foreach ($groups as $group => $items)
            @foreach ($items as $doc)
                @php
                    $url = $doc['url'] ?? '';
                    $valid = str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL);
                @endphp
                <tr>
                    <td>{{ $doc['title'] }}<small class="mt-1 block font-normal text-slate-500">{{ $doc['desc'] }}</small></td>
                    <td>{{ $group }}</td>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $valid ? 'Tersedia' : 'Belum tersedia' }}</td>
                    <td>
                        @if($valid)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">Buka <i data-lucide="external-link"></i></a>
                        @else
                            –
                        @endif
                    </td>
                </tr>
            @endforeach
        @endforeach
    </x-kelola-table>
@endsection
@section('fields')
    <label>Nama dokumen<input name="nama" maxlength="150" required></label>
    <label>Grup<input name="grup" list="doc-groups" required maxlength="100"></label>
    <datalist id="doc-groups">
        @foreach (array_keys($groups) as $name)
            <option value="{{ $name }}"></option>
        @endforeach
    </datalist>
    <label>Deskripsi<textarea name="deskripsi" rows="3" maxlength="500"></textarea></label>
    <label>URL dokumen<input type="url" name="url" required pattern="https://.+" placeholder="https://"></label>
@endsection
