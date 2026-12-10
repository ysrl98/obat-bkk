(function () {
  'use strict';

  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  var BULAN = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  function formatTanggalIndo(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) {
      return '';
    }
    var parts = ymd.split('-');
    var y = parseInt(parts[0], 10);
    var m = parseInt(parts[1], 10) - 1;
    var d = parseInt(parts[2], 10);
    var dt = new Date(y, m, d);
    if (isNaN(dt.getTime())) {
      return '';
    }
    var dayName = HARI[dt.getDay()];
    var dd = String(d).padStart(2, '0');
    var monthName = BULAN[m] || '';
    return dayName + ', ' + dd + ' ' + monthName + ' ' + y;
  }

  function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  // 1. Mobile Sidebar Toggle
  var sidebar = document.getElementById('appSidebar');
  var sidebarBackdrop = document.getElementById('sidebarBackdrop');
  var menuToggle = document.getElementById('menuToggleBtn');

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
  }

  if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', function () {
      sidebar.classList.toggle('open');
      if (sidebarBackdrop) sidebarBackdrop.classList.toggle('show');
    });
  }
  if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', closeSidebar);
  }

  // 1b. Mobile Dropdown Toggle (Portal Pemohon)
  var userNavbar = document.getElementById('userNavbar');
  var userMenuToggleBtn = document.getElementById('userMenuToggleBtn');
  var userMobileMenu = document.getElementById('userMobileMenu');

  function setUserMenuOpen(isOpen) {
    if (!userMobileMenu || !userMenuToggleBtn) return;
    if (isOpen) {
      userMobileMenu.classList.add('open');
      userMenuToggleBtn.setAttribute('aria-expanded', 'true');
    } else {
      userMobileMenu.classList.remove('open');
      userMenuToggleBtn.setAttribute('aria-expanded', 'false');
    }
    var iconHamb = userMenuToggleBtn.querySelector('.icon-hamburger');
    var iconClose = userMenuToggleBtn.querySelector('.icon-close');
    if (iconHamb) iconHamb.classList.toggle('hidden', isOpen);
    if (iconClose) iconClose.classList.toggle('hidden', !isOpen);
  }

  if (userMenuToggleBtn && userMobileMenu) {
    userMenuToggleBtn.addEventListener('click', function () {
      var willOpen = !userMobileMenu.classList.contains('open');
      setUserMenuOpen(willOpen);
    });

    document.addEventListener('click', function (e) {
      if (userMobileMenu.classList.contains('open') && userNavbar && !userNavbar.contains(e.target)) {
        setUserMenuOpen(false);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && userMobileMenu.classList.contains('open')) {
        setUserMenuOpen(false);
      }
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 860 && userMobileMenu.classList.contains('open')) {
        setUserMenuOpen(false);
      }
    });
  }

  // 2. Password Toggle (Login Page)
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-toggle-password');
      var input = document.getElementById(targetId);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });

  // 3. Auto-dismiss Flash Alerts
  document.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity 0.3s ease';
      el.style.opacity = '0';
      setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 320);
    }, 5500);
  });

  document.querySelectorAll('.alert-close').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var alertEl = btn.closest('.alert');
      if (alertEl && alertEl.parentNode) {
        alertEl.parentNode.removeChild(alertEl);
      }
    });
  });

  // 4. Live Indonesian Date Display on Date Picker
  var dateInput = document.getElementById('tanggal_pengeluaran');
  var datePreview = document.getElementById('tanggal_indo_preview');

  function updateDatePreview() {
    if (!dateInput || !datePreview) return;
    var formatted = formatTanggalIndo(dateInput.value);
    if (formatted) {
      datePreview.textContent = formatted;
      datePreview.classList.remove('hidden');
    } else {
      datePreview.classList.add('hidden');
    }
  }

  if (dateInput && datePreview) {
    updateDatePreview();
    dateInput.addEventListener('change', updateDatePreview);
    dateInput.addEventListener('input', updateDatePreview);
  }

  // 5. Satuan Obat Dropdown ("Lainnya" Custom Input)
  var satuanSelect = document.getElementById('satuan_obat');
  var satuanCustomWrap = document.getElementById('satuan_custom_wrap');
  var satuanCustomInput = document.getElementById('satuan_custom');

  function toggleSatuanCustom() {
    if (!satuanSelect || !satuanCustomWrap || !satuanCustomInput) return;
    if (satuanSelect.value === '__LAINNYA__') {
      satuanCustomWrap.classList.remove('hidden');
      satuanCustomInput.required = true;
    } else {
      satuanCustomWrap.classList.add('hidden');
      satuanCustomInput.required = false;
    }
  }

  if (satuanSelect) {
    toggleSatuanCustom();
    satuanSelect.addEventListener('change', toggleSatuanCustom);
  }

  // 5b. Jenis Identitas Dropdown ("Lainnya" Custom Input)
  var jenisIdentitasSelect = document.getElementById('jenis_identitas');
  var jenisIdentitasCustomWrap = document.getElementById('jenis_identitas_custom_wrap');
  var jenisIdentitasCustomInput = document.getElementById('jenis_identitas_custom');

  function toggleJenisIdentitasCustom() {
    if (!jenisIdentitasSelect || !jenisIdentitasCustomWrap || !jenisIdentitasCustomInput) return;
    if (jenisIdentitasSelect.value === '__LAINNYA__') {
      jenisIdentitasCustomWrap.classList.remove('hidden');
      jenisIdentitasCustomInput.required = true;
    } else {
      jenisIdentitasCustomWrap.classList.add('hidden');
      jenisIdentitasCustomInput.required = false;
    }
  }

  if (jenisIdentitasSelect) {
    toggleJenisIdentitasCustom();
    jenisIdentitasSelect.addEventListener('change', toggleJenisIdentitasCustom);
  }

  // 6. Autocomplete Nama Obat dari Riwayat Input (api_obat.php) — mendukung single & multi-obat
  var daftarObatDatalist = document.getElementById('daftar-obat');
  var obatDebounceTimer = null;

  if (daftarObatDatalist) {
    document.addEventListener('input', function (e) {
      var target = e.target;
      if (!target || typeof target.matches !== 'function' || (!target.matches('#nama_obat') && !target.matches('.obat-name-input'))) {
        return;
      }
      clearTimeout(obatDebounceTimer);
      var q = target.value.trim();
      obatDebounceTimer = setTimeout(function () {
        fetch('api_obat.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
          .then(function (res) {
            return res.ok ? res.json() : [];
          })
          .then(function (items) {
            if (!Array.isArray(items) || items.length === 0) return;
            daftarObatDatalist.innerHTML = '';
            items.forEach(function (name) {
              var opt = document.createElement('option');
              opt.value = name;
              daftarObatDatalist.appendChild(opt);
            });
          })
          .catch(function () {
            // Datalist awal dari server tetap berfungsi penuh jika fetch gagal
          });
      }, 220);
    });
  }

  // 7. KTP Upload Live Preview & Kompresi Aman (Anti Race Condition & Konversi WebP/Kamera)
  var ktpInput = document.getElementById('ktp_file');
  var ktpDropzone = document.getElementById('ktpDropzone');
  var ktpPreviewBox = document.getElementById('ktpPreviewBox');
  var ktpPreviewName = document.getElementById('ktpPreviewName');
  var ktpPreviewSize = document.getElementById('ktpPreviewSize');
  var ktpPreviewImg = document.getElementById('ktpPreviewImg');
  var ktpPreviewPdf = document.getElementById('ktpPreviewPdf');
  var ktpErrorMsg = document.getElementById('ktpErrorMsg');
  var ktpClearBtn = document.getElementById('ktpClearBtn');
  var currentPdfObjectUrl = null;
  var isCompressingKtp = false;
  var ktpSelectionSeq = 0;
  var ktpForm = ktpInput ? ktpInput.closest('form') : null;

  function setKtpCompressingState(compressing) {
    isCompressingKtp = compressing;
    if (!ktpForm) return;
    ktpForm.querySelectorAll('button[type="submit"]').forEach(function (btn) {
      btn.disabled = compressing;
    });
  }

  if (ktpForm) {
    ktpForm.addEventListener('submit', function (e) {
      if (isCompressingKtp) {
        e.preventDefault();
      }
    });
  }

  function assignFileToKtpInput(file) {
    if (ktpInput && typeof DataTransfer !== 'undefined') {
      var dt = new DataTransfer();
      dt.items.add(file);
      ktpInput.files = dt.files;
    }
  }

  function resetKtpPreview() {
    ktpSelectionSeq++;
    setKtpCompressingState(false);
    if (currentPdfObjectUrl) {
      URL.revokeObjectURL(currentPdfObjectUrl);
      currentPdfObjectUrl = null;
    }
    if (ktpInput) ktpInput.value = '';
    if (ktpPreviewBox) ktpPreviewBox.classList.add('hidden');
    if (ktpPreviewImg) {
      ktpPreviewImg.src = '';
      ktpPreviewImg.classList.add('hidden');
    }
    if (ktpPreviewPdf) {
      ktpPreviewPdf.src = 'about:blank';
      ktpPreviewPdf.classList.add('hidden');
    }
    if (ktpErrorMsg) {
      ktpErrorMsg.textContent = '';
      ktpErrorMsg.classList.add('hidden');
    }
  }

  function showKtpError(msg) {
    resetKtpPreview();
    if (ktpErrorMsg) {
      ktpErrorMsg.textContent = msg;
      ktpErrorMsg.classList.remove('hidden');
    }
  }

  function handleKtpSelection(file, fromExternalSource) {
    if (!file) {
      resetKtpPreview();
      return;
    }

    var allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    var parts = file.name.split('.');
    var ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
    var isNativeImageExt = (ext === 'jpg' || ext === 'jpeg' || ext === 'png');
    var isImage = (isNativeImageExt || (file.type && file.type.indexOf('image/') === 0));

    if (!isImage && allowedExts.indexOf(ext) === -1) {
      showKtpError('Format file tidak didukung. Gunakan .jpg, .jpeg, .png, atau .pdf.');
      return;
    }

    if (!isImage && file.size > 5 * 1024 * 1024) {
      showKtpError('Ukuran file PDF melebihi batas maksimal 5 MB.');
      return;
    }

    if (ktpErrorMsg) ktpErrorMsg.classList.add('hidden');

    if (currentPdfObjectUrl) {
      URL.revokeObjectURL(currentPdfObjectUrl);
      currentPdfObjectUrl = null;
    }

    if (ext === 'pdf' || file.type === 'application/pdf') {
      if (fromExternalSource) {
        assignFileToKtpInput(file);
      }
      if (ktpPreviewName) ktpPreviewName.textContent = file.name;
      if (ktpPreviewSize) ktpPreviewSize.textContent = formatBytes(file.size) + ' (PDF)';
      if (ktpPreviewBox) ktpPreviewBox.classList.remove('hidden');
      if (ktpPreviewImg) ktpPreviewImg.classList.add('hidden');
      if (ktpPreviewPdf) {
        currentPdfObjectUrl = URL.createObjectURL(file);
        ktpPreviewPdf.src = currentPdfObjectUrl;
        ktpPreviewPdf.classList.remove('hidden');
      }
      return;
    }

    // Kompresi otomatis jika ukuran > 500 KB ATAU format gambar bukan jpg/jpeg/png (misal webp/heic)
    var originalSize = file.size;
    var needsConvertOrCompress = (originalSize > 500 * 1024) || !isNativeImageExt;

    if (needsConvertOrCompress) {
      setKtpCompressingState(true);
      if (ktpPreviewName) ktpPreviewName.textContent = file.name;
      if (ktpPreviewSize) ktpPreviewSize.textContent = 'Memproses & mengompresi foto... Mohon tunggu.';
      if (ktpPreviewBox) ktpPreviewBox.classList.remove('hidden');
      if (ktpPreviewImg) ktpPreviewImg.classList.add('hidden');
      if (ktpPreviewPdf) ktpPreviewPdf.classList.add('hidden');
    }

    var mySeq = ++ktpSelectionSeq;
    var reader = new FileReader();
    reader.onerror = function () {
      if (mySeq !== ktpSelectionSeq) return;
      showKtpError('Gagal membaca file gambar. Silakan pilih file lain.');
    };
    reader.onload = function (ev) {
      if (mySeq !== ktpSelectionSeq) return;
      var dataUrl = ev.target.result;
      if (!needsConvertOrCompress) {
        if (fromExternalSource) {
          assignFileToKtpInput(file);
        }
        if (ktpPreviewName) ktpPreviewName.textContent = file.name;
        if (ktpPreviewSize) ktpPreviewSize.textContent = formatBytes(originalSize);
        if (ktpPreviewBox) ktpPreviewBox.classList.remove('hidden');
        if (ktpPreviewPdf) ktpPreviewPdf.classList.add('hidden');
        if (ktpPreviewImg) {
          ktpPreviewImg.src = dataUrl;
          ktpPreviewImg.classList.remove('hidden');
        }
        return;
      }

      var img = new Image();
      img.onload = function () {
        if (mySeq !== ktpSelectionSeq) return;
        var maxDim = 1600;
        var w = img.width;
        var h = img.height;
        if (w > maxDim || h > maxDim) {
          if (w >= h) {
            h = Math.round((h * maxDim) / w);
            w = maxDim;
          } else {
            w = Math.round((w * maxDim) / h);
            h = maxDim;
          }
        }
        var canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, w, h);
        ctx.drawImage(img, 0, 0, w, h);

        canvas.toBlob(function (blob) {
          if (mySeq !== ktpSelectionSeq) return;
          if (!blob) {
            showKtpError('Gagal memproses foto. Silakan pilih foto lain.');
            return;
          }
          if (blob.size > 5 * 1024 * 1024) {
            showKtpError('Ukuran foto masih melebihi 5 MB setelah kompresi.');
            return;
          }
          var baseName = file.name.replace(/\.[^.]+$/, '') || 'ktp_foto';
          var compressedFile = new File([blob], baseName + '.jpg', { type: 'image/jpeg' });
          assignFileToKtpInput(compressedFile);
          setKtpCompressingState(false);

          if (ktpPreviewName) ktpPreviewName.textContent = compressedFile.name;
          if (ktpPreviewSize) {
            ktpPreviewSize.textContent =
              'Siap diunggah (JPG): ' + formatBytes(originalSize) + ' → ' + formatBytes(compressedFile.size);
          }
          if (ktpPreviewBox) ktpPreviewBox.classList.remove('hidden');
          if (ktpPreviewPdf) ktpPreviewPdf.classList.add('hidden');
          if (ktpPreviewImg) {
            ktpPreviewImg.src = canvas.toDataURL('image/jpeg', 0.82);
            ktpPreviewImg.classList.remove('hidden');
          }
        }, 'image/jpeg', 0.82);
      };
      img.onerror = function () {
        if (mySeq !== ktpSelectionSeq) return;
        showKtpError('File gambar tidak dapat dibaca atau format tidak didukung oleh browser.');
      };
      img.src = dataUrl;
    };
    reader.readAsDataURL(file);
  }

  var ktpCameraBtn = document.getElementById('ktpCameraBtn');
  var ktpCameraInput = document.getElementById('ktp_camera_input');
  if (ktpCameraBtn && ktpCameraInput) {
    ktpCameraBtn.addEventListener('click', function () {
      ktpCameraInput.click();
    });
    ktpCameraInput.addEventListener('change', function () {
      var file = ktpCameraInput.files && ktpCameraInput.files[0] ? ktpCameraInput.files[0] : null;
      if (file) {
        handleKtpSelection(file, true);
      }
      ktpCameraInput.value = '';
    });
  }

  if (ktpInput) {
    ktpInput.addEventListener('change', function () {
      var file = ktpInput.files && ktpInput.files[0] ? ktpInput.files[0] : null;
      handleKtpSelection(file, false);
    });
  }

  if (ktpClearBtn) {
    ktpClearBtn.addEventListener('click', resetKtpPreview);
  }

  if (ktpDropzone && ktpInput) {
    ktpDropzone.addEventListener('click', function () {
      ktpInput.click();
    });

    ktpDropzone.addEventListener('dragover', function (e) {
      e.preventDefault();
      ktpDropzone.classList.add('dragover');
    });

    ktpDropzone.addEventListener('dragleave', function () {
      ktpDropzone.classList.remove('dragover');
    });

    ktpDropzone.addEventListener('drop', function (e) {
      e.preventDefault();
      ktpDropzone.classList.remove('dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        handleKtpSelection(e.dataTransfer.files[0], true);
      }
    });
  }

  // 8. Shared Modal Controller (KTP Modal, Detail Modal, Delete Modal)
  function openModal(modalEl) {
    if (!modalEl) return;
    modalEl.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(modalEl) {
    if (!modalEl) return;
    modalEl.classList.remove('open');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) {
        closeModal(backdrop);
      }
    });
    backdrop.querySelectorAll('[data-close-modal]').forEach(function (closeBtn) {
      closeBtn.addEventListener('click', function () {
        closeModal(backdrop);
      });
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop.open').forEach(closeModal);
    }
  });

  // 8a. KTP Preview Modal (Sesudah Disimpan)
  var ktpModal = document.getElementById('ktpModal');
  var ktpModalTitle = document.getElementById('ktpModalTitle');
  var ktpModalImg = document.getElementById('ktpModalImg');
  var ktpModalPdf = document.getElementById('ktpModalPdf');
  var ktpModalNewTab = document.getElementById('ktpModalNewTab');
  var ktpModalDownload = document.getElementById('ktpModalDownload');

  function showKtpModal(id, namaPeminta, mime, jenis, customUrl, customDownloadUrl) {
    if (!ktpModal) return;
    var viewUrl = customUrl || ('ktp_view.php?id=' + encodeURIComponent(id));
    var downloadUrl = customDownloadUrl || ('ktp_view.php?id=' + encodeURIComponent(id) + '&download=1');

    if (ktpModalTitle) {
      ktpModalTitle.textContent = 'Lampiran Identitas (' + (jenis || 'Identitas') + ') — ' + (namaPeminta || 'Pasien');
    }
    if (ktpModalNewTab) ktpModalNewTab.href = viewUrl;
    if (ktpModalDownload) ktpModalDownload.href = downloadUrl;

    if (mime === 'application/pdf') {
      if (ktpModalImg) {
        ktpModalImg.src = '';
        ktpModalImg.classList.add('hidden');
      }
      if (ktpModalPdf) {
        ktpModalPdf.src = viewUrl;
        ktpModalPdf.classList.remove('hidden');
      }
    } else {
      if (ktpModalPdf) {
        ktpModalPdf.src = 'about:blank';
        ktpModalPdf.classList.add('hidden');
      }
      if (ktpModalImg) {
        ktpModalImg.src = viewUrl;
        ktpModalImg.classList.remove('hidden');
      }
    }

    openModal(ktpModal);
  }

  document.addEventListener('click', function (e) {
    var ktpBtn = e.target.closest('[data-ktp-modal]');
    if (ktpBtn) {
      showKtpModal(
        ktpBtn.getAttribute('data-id'),
        ktpBtn.getAttribute('data-nama'),
        ktpBtn.getAttribute('data-mime'),
        ktpBtn.getAttribute('data-jenis'),
        ktpBtn.getAttribute('data-url'),
        ktpBtn.getAttribute('data-download-url')
      );
      return;
    }

    var detailBtn = e.target.closest('[data-detail-modal]');
    if (detailBtn) {
      var detailModal = document.getElementById('detailModal');
      if (!detailModal) return;

      var setTxt = function (id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val || '-';
      };

      var id = detailBtn.getAttribute('data-id');
      var nama = detailBtn.getAttribute('data-nama');
      var mime = detailBtn.getAttribute('data-mime');
      var jenis = detailBtn.getAttribute('data-jenis') || 'Identitas';
      var nomor = detailBtn.getAttribute('data-nomor') || '';
      var hasKtp = detailBtn.getAttribute('data-has-ktp') === '1';

      setTxt('detailKode', detailBtn.getAttribute('data-kode'));
      setTxt('detailTanggal', detailBtn.getAttribute('data-tanggal'));
      setTxt('detailPeminta', nama);
      setTxt('detailKategori', detailBtn.getAttribute('data-kategori'));
      setTxt('detailLokasi', detailBtn.getAttribute('data-lokasi'));
      setTxt('detailKeluhan', detailBtn.getAttribute('data-keluhan'));
      setTxt('detailObat', detailBtn.getAttribute('data-obat'));
      setTxt('detailJumlah', detailBtn.getAttribute('data-jumlah') + ' ' + detailBtn.getAttribute('data-satuan'));
      setTxt('detailPemberi', detailBtn.getAttribute('data-pemberi'));
      setTxt('detailJenisNomor', nomor ? (jenis + ' — ' + nomor) : jenis);
      setTxt('detailDicatat', detailBtn.getAttribute('data-created'));

      var detailKtpWrap = document.getElementById('detailKtpWrap');
      var detailKtpBtn = document.getElementById('detailKtpBtn');
      var detailKtpEmpty = document.getElementById('detailKtpEmpty');
      if (hasKtp && detailKtpBtn && detailKtpWrap && detailKtpEmpty) {
        detailKtpWrap.classList.remove('hidden');
        detailKtpEmpty.classList.add('hidden');
        detailKtpBtn.setAttribute('data-id', id);
        detailKtpBtn.setAttribute('data-nama', nama);
        detailKtpBtn.setAttribute('data-mime', mime);
        detailKtpBtn.setAttribute('data-jenis', jenis);
        detailKtpBtn.textContent = 'Lihat Lampiran ' + jenis;
      } else if (detailKtpWrap && detailKtpEmpty) {
        detailKtpWrap.classList.add('hidden');
        detailKtpEmpty.classList.remove('hidden');
      }

      openModal(detailModal);
      return;
    }

    var deleteBtn = e.target.closest('[data-delete-id]');
    if (deleteBtn) {
      var deleteModal = document.getElementById('deleteModal');
      if (!deleteModal) return;
      var delIdInput = document.getElementById('deleteRecordId');
      var delSummary = document.getElementById('deleteRecordSummary');
      if (delIdInput) delIdInput.value = deleteBtn.getAttribute('data-delete-id') || '';
      if (delSummary) {
        delSummary.textContent =
          (deleteBtn.getAttribute('data-delete-nama') || '-') +
          ' — ' +
          (deleteBtn.getAttribute('data-delete-obat') || '-');
      }
      openModal(deleteModal);
    }
  });

  // 9. Dynamic Multi-Obat Rows (Form Input Pengeluaran & Proses Pengajuan)
  var obatRowsContainer = document.getElementById('obatRowsContainer');
  var addObatRowBtn = document.getElementById('addObatRowBtn');

  function syncObatRemoveButtons() {
    if (!obatRowsContainer) return;
    var rows = obatRowsContainer.querySelectorAll('.obat-row');
    var showRemove = rows.length > 1;
    rows.forEach(function (row) {
      var btn = row.querySelector('.remove-obat-row-btn');
      if (btn) {
        if (showRemove) {
          btn.classList.remove('hidden');
        } else {
          btn.classList.add('hidden');
        }
      }
    });
  }

  if (obatRowsContainer) {
    obatRowsContainer.addEventListener('change', function (e) {
      var sel = e.target.closest('.satuan-row-select');
      if (!sel) return;
      var row = sel.closest('.obat-row');
      if (!row) return;
      var customInput = row.querySelector('.satuan-row-custom');
      if (!customInput) return;
      if (sel.value === '__LAINNYA__') {
        customInput.classList.remove('hidden');
        customInput.required = true;
      } else {
        customInput.classList.add('hidden');
        customInput.required = false;
        customInput.value = '';
      }
    });

    obatRowsContainer.addEventListener('click', function (e) {
      var remBtn = e.target.closest('.remove-obat-row-btn');
      if (!remBtn) return;
      var rows = obatRowsContainer.querySelectorAll('.obat-row');
      if (rows.length <= 1) return;
      var row = remBtn.closest('.obat-row');
      if (row && row.parentNode) {
        row.parentNode.removeChild(row);
        syncObatRemoveButtons();
      }
    });

    if (addObatRowBtn) {
      addObatRowBtn.addEventListener('click', function () {
        var firstRow = obatRowsContainer.querySelector('.obat-row');
        if (!firstRow) return;
        var clone = firstRow.cloneNode(true);
        clone.querySelectorAll('input').forEach(function (inp) {
          inp.value = '';
          if (inp.classList.contains('satuan-row-custom')) {
            inp.classList.add('hidden');
            inp.required = false;
          }
        });
        clone.querySelectorAll('select').forEach(function (sel) {
          sel.selectedIndex = 0;
        });
        obatRowsContainer.appendChild(clone);
        syncObatRemoveButtons();
        var firstInput = clone.querySelector('.obat-name-input');
        if (firstInput) firstInput.focus();
      });
    }

    syncObatRemoveButtons();
  }

  // 10. Quick Complaint Chips (Form Pengajuan Pemohon)
  var keluhanTextarea = document.getElementById('keluhan');
  document.querySelectorAll('[data-keluhan-chip]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      if (!keluhanTextarea) return;
      var text = chip.getAttribute('data-keluhan-chip') || '';
      if (!text) return;
      var curr = keluhanTextarea.value.trim();
      var parts = curr ? curr.split(/\s*,\s*/).filter(Boolean) : [];
      var idx = parts.indexOf(text);
      if (idx === -1) {
        parts.push(text);
        chip.classList.add('active');
      } else {
        parts.splice(idx, 1);
        chip.classList.remove('active');
      }
      keluhanTextarea.value = parts.join(', ');
      keluhanTextarea.focus();
    });
  });

  // 11. Auto-Refresh Status Pengajuan (Beranda Pemohon)
  var pollEl = document.getElementById('userDashboardPoll');
  if (pollEl) {
    var initialSig = pollEl.getAttribute('data-status-sig') || '';
    var hasActive = pollEl.getAttribute('data-has-active') === '1';
    if (hasActive && initialSig !== '') {
      setInterval(function () {
        if (document.hidden) return;
        fetch('api_user_status.php', { credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (data) {
            if (data && typeof data.signature === 'string' && data.signature !== initialSig) {
              window.location.reload();
            }
          })
          .catch(function () {});
      }, 20000);
    }
  }

  // 12. Normalisasi Input NIK (izinkan paste berspasi/strip, bersihkan jadi maks 16 digit)
  document.querySelectorAll('[data-nik-input]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var cleaned = inp.value.replace(/\D/g, '').slice(0, 16);
      if (inp.value !== cleaned) {
        inp.value = cleaned;
      }
    });
  });

  // 13. Cari NIK Terdaftar (Opsional Auto-Fill di Form Input Pengeluaran Obat)
  var lookupNikInput = document.getElementById('lookup_nik_input');
  var lookupNikBtn = document.getElementById('lookupNikBtn');
  var lookupNikResult = document.getElementById('lookupNikResult');

  function runNikLookup() {
    if (!lookupNikInput || !lookupNikResult) return;
    var nik = lookupNikInput.value.replace(/\D/g, '').slice(0, 16);
    lookupNikInput.value = nik;

    if (nik.length !== 16) {
      lookupNikResult.className = 'alert alert-error';
      lookupNikResult.style.marginBottom = '0';
      lookupNikResult.textContent = 'Masukkan tepat 16 digit NIK KTP untuk mencari akun terdaftar.';
      return;
    }

    if (lookupNikBtn) lookupNikBtn.disabled = true;
    lookupNikResult.className = 'alert alert-info';
    lookupNikResult.style.marginBottom = '0';
    lookupNikResult.textContent = 'Mencari data NIK di database...';

    fetch('api_user_lookup.php?nik=' + encodeURIComponent(nik), { credentials: 'same-origin' })
      .then(function (res) {
        return res.json();
      })
      .then(function (data) {
        if (lookupNikBtn) lookupNikBtn.disabled = false;
        if (data && data.found && data.user) {
          var namaEl = document.getElementById('nama_peminta');
          var katEl = document.getElementById('kategori_pemohon');
          var jenisEl = document.getElementById('jenis_identitas');
          var nomorEl = document.getElementById('nomor_identitas');

          if (namaEl) namaEl.value = data.user.nama_lengkap || '';
          if (katEl && data.user.kategori_pemohon) {
            katEl.value = data.user.kategori_pemohon;
          }
          if (jenisEl) {
            var targetJenis = data.user.jenis_identitas || 'KTP';
            var hasOpt = Array.prototype.some.call(jenisEl.options, function (opt) {
              return opt.value === targetJenis;
            });
            jenisEl.value = hasOpt ? targetJenis : 'KTP';
            jenisEl.dispatchEvent(new Event('change'));
          }
          if (nomorEl) nomorEl.value = data.user.nomor_identitas || nik;

          lookupNikResult.className = 'alert alert-success';
          lookupNikResult.style.marginBottom = '0';
          lookupNikResult.textContent = data.message || 'Akun terdaftar ditemukan dan data berhasil diisi otomatis.';
        } else {
          var nomorEl2 = document.getElementById('nomor_identitas');
          if (nomorEl2 && !nomorEl2.value.trim()) {
            nomorEl2.value = nik;
          }
          lookupNikResult.className = 'alert alert-info';
          lookupNikResult.style.marginBottom = '0';
          lookupNikResult.textContent =
            (data && data.message) ||
            'NIK belum terdaftar di sistem. Anda tetap aman melanjutkan input sebagai pasien walk-in.';
        }
      })
      .catch(function () {
        if (lookupNikBtn) lookupNikBtn.disabled = false;
        lookupNikResult.className = 'alert alert-error';
        lookupNikResult.style.marginBottom = '0';
        lookupNikResult.textContent = 'Gagal menghubungi server untuk pencarian NIK.';
      });
  }

  if (lookupNikBtn && lookupNikInput) {
    lookupNikBtn.addEventListener('click', runNikLookup);
    lookupNikInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        runNikLookup();
      }
    });
  }
})();
