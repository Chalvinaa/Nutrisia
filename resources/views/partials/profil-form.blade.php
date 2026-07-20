@props(['nama', 'username', 'peran'])
<x-page-header eyebrow="Akun" title="Profil Pengguna"/>
<div class="grid lg:grid-cols-2 gap-5 max-w-4xl">
  {{-- account info (read-only) --}}
  <x-card class="p-6">
    <div class="font-serif text-[18px] font-semibold mb-4">Informasi Akun</div>
    <div class="flex justify-between py-2.5 border-t border-linesoft text-[13.5px]"><span class="text-muted">Username</span><span class="font-medium">{{ $username }}</span></div>
    <div class="flex justify-between py-2.5 border-t border-linesoft text-[13.5px]"><span class="text-muted">Peran</span><span class="badge-ok">{{ $peran }}</span></div>
    <p class="text-[12px] text-muted mt-3">Username & peran tidak dapat diubah sendiri. Hubungi Operator bila perlu perubahan.</p>
  </x-card>

  {{-- change name --}}
  <x-card class="p-6">
    <div class="font-serif text-[18px] font-semibold mb-4">Ubah Nama</div>
    <form method="POST" action="#" class="flex flex-col gap-4">
      @csrf @method('PUT')
      <div><label class="label">Nama Lengkap</label><input name="nama" class="field" value="{{ $nama }}"></div>
      <button class="btn-gold self-start"><x-icon name="save" :w="15"/> Simpan Nama</button>
    </form>
  </x-card>

  {{-- change password --}}
  <x-card class="p-6 lg:col-span-2">
    <div class="font-serif text-[18px] font-semibold mb-4">Ubah Password</div>
    <form method="POST" action="#" class="grid md:grid-cols-3 gap-4">
      @csrf @method('PUT')
      <div><label class="label">Password Lama</label><input type="password" class="field"></div>
      <div><label class="label">Password Baru</label><input type="password" class="field"></div>
      <div><label class="label">Konfirmasi</label><input type="password" class="field"></div>
      <div class="md:col-span-3"><button class="btn-gold"><x-icon name="save" :w="15"/> Simpan Password</button></div>
    </form>
  </x-card>
</div>
