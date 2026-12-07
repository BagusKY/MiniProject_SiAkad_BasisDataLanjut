<?php
$isEdit = !empty($item);
$old = $old ?? [];
$value = static fn(string $key) => $old[$key] ?? ($item[$key] ?? '');
$originalNim = $old['original_nim'] ?? ($item['nim'] ?? '');
$subtitle = $isEdit ? 'Perbarui seluruh informasi mahasiswa. Perubahan NIM akan diterapkan juga pada seluruh relasi KRS secara transaksional.' : 'Masukkan informasi mahasiswa baru ke dalam sistem.';
require dirname(__DIR__) . '/components/page-header.php';
?>
<div class="form-layout">
  <div class="panel-card form-card">
    <div class="panel-toolbar">
      <div><h3>Informasi Mahasiswa</h3><p>Lengkapi data sesuai identitas akademik.</p></div>
      <span class="soft-badge">Data master</span>
    </div>
    <form method="post" action="<?= route_url('students',['action'=>$isEdit?'update':'store']) ?>" class="app-form needs-validation" novalidate>
      <?= csrf_field() ?>
      <?php if($isEdit): ?><input type="hidden" name="original_nim" value="<?= e($originalNim) ?>"><?php endif; ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nomor Induk Mahasiswa (NIM) <span class="required">*</span></label>
          <input name="nim" class="form-control" type="text" inputmode="numeric" autocomplete="off" maxlength="10" pattern="[0-9]{10}" required value="<?= e($value('nim')) ?>" placeholder="Contoh: 2401010002">
          <div class="form-hint"><?= $isEdit ? 'NIM dapat diubah. Sistem akan memperbarui seluruh relasi KRS secara otomatis dalam satu transaksi.' : 'Masukkan tepat 10 digit angka sesuai struktur database pada modul.' ?></div>
          <div class="invalid-feedback">NIM harus terdiri dari tepat 10 digit angka.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nama Lengkap <span class="required">*</span></label>
          <input name="nama" class="form-control" maxlength="50" required value="<?= e($value('nama')) ?>" placeholder="Nama mahasiswa">
          <div class="invalid-feedback">Nama wajib diisi (maksimal 50 karakter).</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Program Studi <span class="required">*</span></label>
          <input name="prodi" class="form-control" type="text" list="prodiOptions" maxlength="30" required value="<?= e($value('prodi')) ?>" placeholder="Contoh: Manajemen Informatika">
          <datalist id="prodiOptions"><?php foreach(($programs??[]) as $program): ?><option value="<?= e($program) ?>"><?php endforeach; ?><option value="Informatika"><option value="Sistem Informasi"><option value="Manajemen Informatika"></datalist>
          <div class="form-hint">Bisa memilih saran atau mengetik nama program studi sendiri (maksimal 30 karakter).</div>
          <div class="invalid-feedback">Program studi wajib diisi.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tahun Angkatan <span class="required">*</span></label>
          <input type="number" name="angkatan" class="form-control" min="2000" max="2100" required value="<?= e($value('angkatan')) ?>" placeholder="2024">
          <div class="invalid-feedback">Masukkan tahun angkatan yang valid.</div>
        </div>
      </div>
      <div class="form-actions">
        <a class="btn btn-light" href="<?= route_url('students') ?>">Batal</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i><?= $isEdit?'Simpan Perubahan':'Simpan Mahasiswa' ?></button>
      </div>
    </form>
  </div>
  <aside class="info-card">
    <div class="info-icon"><i class="bi bi-info-circle"></i></div>
    <h4>Catatan pengisian</h4>
    <p>NIM harus tepat 10 digit. Saat mengubah NIM yang sudah memiliki KRS, sistem memindahkan relasinya secara otomatis. Program studi dapat diketik sendiri selama maksimal 30 karakter.</p>
    <div class="info-line"><i class="bi bi-shield-check"></i> Validasi dilakukan kembali di server.</div>
  </aside>
</div>
