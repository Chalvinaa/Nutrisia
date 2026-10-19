@extends('layouts.petugasgizi')
@section('title', 'Edit Pasien')
@php $p = ['nama'=>$pasien->nama,'no_erm'=>\App\Models\Pasien::noRmeSementara($pasien->no_erm) ? '' : $pasien->no_erm,'erm_sementara'=>\App\Models\Pasien::noRmeSementara($pasien->no_erm) ? $pasien->no_erm : null,'nik'=>$pasien->nik,'jk'=>$pasien->jenis_kelamin,'umur'=>$pasien->umur,'tgl_lahir'=>$pasien->tanggal_lahir?->format('Y-m-d'),'bb'=>(float)$pasien->berat_badan,'tb'=>(float)$pasien->tinggi_badan,'aktivitas'=>$pasien->aktivitas,'penyakit_id'=>$pasien->id_penyakit,'alamat'=>$pasien->alamat,'rt'=>$pasien->rt,'rw'=>$pasien->rw,'kelurahan'=>$pasien->kelurahan,'kecamatan'=>$pasien->kecamatan]; @endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <button type="button" onclick="if(history.length>1){history.back()}else{window.location='{{ route('petugasgizi.pasien.index') }}'}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali
            </button>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">Data Pasien</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Edit Data Pasien</h2>
            <p class="text-sm text-[#64748b]">Perbarui data pasien bila ada perubahan.</p>
        </div>

        <form action="{{ route('petugasgizi.pasien.update', $pasien->getKey()) }}" method="POST">
            @csrf @method('PUT')
            @include('petugasgizi.pasien._form-fields', ['p' => $p])
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" onclick="if(history.length>1){history.back()}else{window.location='{{ route('petugasgizi.pasien.index') }}'}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan Perubahan</x-button>
            </div>
        </form>
    </div>
@endsection
