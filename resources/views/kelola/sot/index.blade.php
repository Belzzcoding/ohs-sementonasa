@extends('layout.kelola', [
    'label' => 'SOT', 'icon' => 'clipboard-check', 'action' => 'Impor Excel', 'import' => true,
    'reportUrl' => route('sot', ['periode' => '2026-09', 'lokasi' => $loc, 'workgroup' => $wg, 'departemen' => $dept]),
])
@section('heading', 'Observasi per Workgroup')
@section('description')
    {{ $period }} · {{ $loc ? 'Lokasi '.$loc : 'Semua lokasi' }} · {{ number_format($safe + $unsafe, 0, ',', '.') }} temuan
@endsection
@section('content')
    <x-kelola-table :columns="['Workgroup', 'Aman', 'Tidak aman', 'Total temuan']" placeholder="Cari workgroup">
        @foreach ($list as $name => $values)
            <tr>
                <td>{{ $name }}</td>
                <td>{{ $values[0] }}</td>
                <td class="font-medium text-red-700">{{ $values[1] }}</td>
                <td>{{ $values[0] + $values[1] }}</td>
                <td><a href="{{ route('sot', ['periode' => '2026-09', 'lokasi' => $loc, 'workgroup' => $name, 'departemen' => $dept]) }}">Lihat temuan <i data-lucide="chevron-right"></i></a></td>
            </tr>
        @endforeach
    </x-kelola-table>
@endsection
