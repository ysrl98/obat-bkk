<?php
declare(strict_types=1);
?>
  </main>

  <footer class="user-footer">
    Kementerian Kesehatan RI &bull; Balai Kekarantinaan Kesehatan Kelas I Banjarmasin
  </footer>

<!-- Modal Preview Lampiran Identitas -->
<div class="modal-backdrop" id="ktpModal" role="dialog" aria-modal="true" aria-labelledby="ktpModalTitle">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="modal-title" id="ktpModalTitle">Lampiran Identitas (KTP)</h3>
      <button type="button" class="modal-close-btn" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body" style="text-align: center;">
      <img id="ktpModalImg" class="modal-ktp-img hidden" src="" alt="Preview Lampiran Identitas">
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
      <h3 class="modal-title" id="detailModalTitle">Detail Pengambilan Obat</h3>
      <button type="button" class="modal-close-btn" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-body">
      <div class="detail-list">
        <div class="detail-label">Hari, Tanggal, Tahun</div>
        <div class="detail-val" id="detailTanggal">-</div>

        <div class="detail-label">Nama Pemohon</div>
        <div class="detail-val" id="detailPeminta" style="font-weight: 700;">-</div>

        <div class="detail-label">Keluhan</div>
        <div class="detail-val" id="detailKeluhan">-</div>

        <div class="detail-label">Nama Obat</div>
        <div class="detail-val" id="detailObat" style="font-weight: 600;">-</div>

        <div class="detail-label">Jumlah &amp; Satuan</div>
        <div class="detail-val" id="detailJumlah">-</div>

        <div class="detail-label">Nama Pemberi Obat</div>
        <div class="detail-val" id="detailPemberi">-</div>

        <div class="detail-label">Identitas</div>
        <div class="detail-val" id="detailJenisNomor">-</div>

        <div class="detail-label">Waktu Tercatat</div>
        <div class="detail-val" id="detailDicatat">-</div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-navy btn-sm" data-close-modal>Tutup</button>
    </div>
  </div>
</div>

<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
