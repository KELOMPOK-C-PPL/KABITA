@extends('layouts.dashboard')

@section('title', 'Edit Transportasi')
@section('page-title', 'Edit Moda & Rute Transportasi')

@section('content')
<div class="p-6 max-w-4xl">
    <div class="mb-6">
        <a href="{{ route('admin.transportasi.index') }}" class="text-xs text-gray-500 hover:text-primary transition-colors">
            ← Kembali ke Daftar Transportasi
        </a>
        <h2 class="text-xl font-bold text-gray-900 mt-2">Edit Data: {{ $transportasi->nama_moda }}</h2>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.transportasi.update', $transportasi->id) }}" class="space-y-6">
            @csrf
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-bold">Periksa kembali data transportasi.</p>
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="nama_moda" class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Moda Transportasi *</label>
                    <input type="text" id="nama_moda" name="nama_moda" maxlength="255" value="{{ is_string($input = old('nama_moda', $transportasi->nama_moda)) ? $input : '' }}" required
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">
                </div>

                <div>
                    <label for="tipe" class="block text-xs font-bold text-gray-700 uppercase mb-1">Jenis Moda *</label>
                    <select id="tipe" name="tipe" required class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none bg-white">
                        <option value="Bus" {{ old('tipe', $transportasi->tipe) == 'Bus' ? 'selected' : '' }}>Bus</option>
                        <option value="Angkot" {{ old('tipe', $transportasi->tipe) == 'Angkot' ? 'selected' : '' }}>Angkot</option>
                        <option value="Kereta" {{ old('tipe', $transportasi->tipe) == 'Kereta' ? 'selected' : '' }}>Kereta</option>
                        <option value="Feeder" {{ old('tipe', $transportasi->tipe) == 'Feeder' ? 'selected' : '' }}>Feeder</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="kode_trayek" class="block text-xs font-bold text-gray-700 uppercase mb-1">Kode Trayek *</label>
                    <input type="text" id="kode_trayek" name="kode_trayek" maxlength="100" value="{{ is_string($input = old('kode_trayek', $transportasi->kode_trayek)) ? $input : '' }}" required
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">
                </div>
                <div>
                    <label for="rute_asal" class="block text-xs font-bold text-gray-700 uppercase mb-1">Titik Awal (Asal) *</label>
                    <input type="text" id="rute_asal" name="rute_asal" maxlength="255" value="{{ is_string($input = old('rute_asal', $transportasi->rute_asal)) ? $input : '' }}" required
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">
                </div>
                <div>
                    <label for="rute_tujuan" class="block text-xs font-bold text-gray-700 uppercase mb-1">Titik Akhir (Tujuan) *</label>
                    <input type="text" id="rute_tujuan" name="rute_tujuan" maxlength="255" value="{{ is_string($input = old('rute_tujuan', $transportasi->rute_tujuan)) ? $input : '' }}" required
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">
                </div>
            </div>

            <div>
                <label for="titik_pemberhentian" class="block text-xs font-bold text-gray-700 uppercase mb-1">Titik Pemberhentian & Halte *</label>
                <p id="panduan-halte" class="mb-2 text-xs text-gray-600">Pisahkan dengan baris baru, koma, atau tanda hubung berspasi. Contoh: Kosambi - Alun-Alun.</p>
                <textarea id="titik_pemberhentian" name="titik_pemberhentian" aria-describedby="panduan-halte" rows="3" required
                          class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">{{ is_string($input = old('titik_pemberhentian', $transportasi->titik_pemberhentian)) ? $input : '' }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="jadwal_operasional" class="block text-xs font-bold text-gray-700 uppercase mb-1">Jadwal Operasional *</label>
                    <input type="text" id="jadwal_operasional" name="jadwal_operasional" maxlength="255" value="{{ is_string($input = old('jadwal_operasional', $transportasi->jadwal_operasional)) ? $input : '' }}" required
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">
                </div>
                <div>
                    <label for="tarif" class="block text-xs font-bold text-gray-700 uppercase mb-1">Tarif *</label>
                    <input type="text" id="tarif" name="tarif" maxlength="100" value="{{ is_string($input = old('tarif', $transportasi->tarif)) ? $input : '' }}" required
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">
                </div>
                <div>
                    <label for="status_operasional" class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Operasional *</label>
                    <select id="status_operasional" name="status_operasional" required class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none bg-white">
                        <option value="normal" {{ old('status_operasional', $transportasi->status_operasional) == 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="terkendala" {{ old('status_operasional', $transportasi->status_operasional) == 'terkendala' ? 'selected' : '' }}>Terkendala</option>
                        <option value="perbaikan" {{ old('status_operasional', $transportasi->status_operasional) == 'perbaikan' ? 'selected' : '' }}>Perbaikan / Pengalihan</option>
                        <option value="tidak_beroperasi" {{ old('status_operasional', $transportasi->status_operasional) == 'tidak_beroperasi' ? 'selected' : '' }}>Tidak Beroperasi</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="keterangan_operasional" class="block text-xs font-bold text-gray-700 uppercase mb-1">Keterangan / Catatan Operasional Terkini</label>
                <textarea id="keterangan_operasional" name="keterangan_operasional" rows="2"
                          class="w-full px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none">{{ is_string($input = old('keterangan_operasional', $transportasi->keterangan_operasional)) ? $input : '' }}</textarea>
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $transportasi->is_active)) class="rounded border-gray-300 text-primary focus:ring-primary">
                    <span class="text-sm text-gray-700">Tampilkan di daftar transportasi publik</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('admin.transportasi.index') }}" class="px-4 py-2.5 rounded-xl text-gray-600 text-xs font-semibold hover:bg-gray-100">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-bold shadow-sm transition-all">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
