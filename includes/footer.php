<?php
declare(strict_types=1);
?>
    </main>
  </div>
</div>

<!-- Modal Preview Lampiran Identitas -->
<div class="modal-backdrop" id="ktpModal" role="dialog" aria-modal="true" aria-labelledby="ktpModalTitle">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title" id="ktpModalTitle">Lampiran Identitas Pasien</h3>
      <button type="button" class="modal-close-btn" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body" style="text-align: center;">
      <img id="ktpModalImg" class="modal-ktp-img hidden" src="" alt="Preview Lampiran Identitas Pasien">
      <iframe id="ktpModalPdf" class="modal-ktp-frame hidden" src="about:blank" title="Preview Dokumen PDF Identitas"></iframe>
    </div>
    <div class="modal-footer">
      <a id="ktpModalNewTab" href="#" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka di Tab Baru</a>
      <a id="ktpModalDownload" href="#" class="btn btn-primary btn-sm">Unduh Lampiran</a>
      <button type="button" class="btn btn-navy btn-sm" data-close-modal>Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Detail Transaksi -->
<div class="modal-backdrop" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailModalTitle">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title" id="detailModalTitle">Detail Pengeluaran Obat</h3>
      <button type="button" class="modal-close-btn" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body">
      <div class="detail-list">
        <div class="detail-label">Kode Kunjungan</div>
        <div class="detail-val" id="detailKode" style="font-weight: 700;">-</div>

        <div class="detail-label">Hari, Tanggal, Tahun</div>
        <div class="detail-val" id="detailTanggal">-</div>

        <div class="detail-label">Nama Peminta Obat</div>
        <div class="detail-val" id="detailPeminta" style="font-weight: 700;">-</div>

        <div class="detail-label">Kategori Pemohon</div>
        <div class="detail-val" id="detailKategori">-</div>

        <div class="detail-label">Lokasi Pelayanan / Wilker</div>
        <div class="detail-val" id="detailLokasi">-</div>

        <div class="detail-label">Keluhan</div>
        <div class="detail-val" id="detailKeluhan">-</div>

        <div class="detail-label">Nama Obat</div>
        <div class="detail-val" id="detailObat" style="font-weight: 600;">-</div>

        <div class="detail-label">Jumlah &amp; Satuan</div>
        <div class="detail-val" id="detailJumlah">-</div>

        <div class="detail-label">Nama Pemberi Obat</div>
        <div class="detail-val" id="detailPemberi">-</div>

        <div class="detail-label">Jenis &amp; Nomor Identitas</div>
        <div class="detail-val" id="detailJenisNomor">-</div>

        <div class="detail-label">Lampiran Identitas</div>
        <div class="detail-val">
          <span id="detailKtpWrap" class="hidden">
            <button type="button" id="detailKtpBtn" class="btn btn-outline btn-sm" data-ktp-modal data-id="" data-nama="" data-mime="" data-jenis="">
              Lihat Lampiran Identitas
            </button>
          </span>
          <span id="detailKtpEmpty" class="badge badge-muted">Tidak ada lampiran file</span>
        </div>

        <div class="detail-label">Waktu Input Sistem</div>
        <div class="detail-val" id="detailDicatat">-</div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-navy btn-sm" data-close-modal>Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
  <div class="modal-dialog modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="deleteModalTitle">Konfirmasi Hapus Data</h3>
      <button type="button" class="modal-close-btn" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form action="pengeluaran_hapus.php" method="post" style="margin: 0;">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="deleteRecordId" value="">
      <div class="modal-body">
        <p style="margin: 0 0 10px;">Apakah Anda yakin ingin menghapus catatan pengeluaran obat berikut?</p>
        <div style="padding: 10px 12px; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 8px; font-weight: 600; color: #991B1B;" id="deleteRecordSummary">-</div>
        <p style="margin: 10px 0 0; font-size: 0.84rem; color: #64748B;">Lampiran identitas pasien (jika ada) juga akan dihapus permanen.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline btn-sm" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus Data</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
