/* Garuda Futsal — terhubung ke API & database booking_lap2 */
(function () {
  'use strict';

  /* ---------- Constants & Default Fallback ---------- */
  var SESSIONS = {
    Siang: { id_produk: 1, start: 8, end: 15, rate: 110000, label: '08.00 – 15.00' },
    Sore:  { id_produk: 2, start: 15, end: 22, rate: 130000, label: '15.00 – 22.00' }
  };
  var ACCOUNTS = [
    { bank: 'Bank BRI', num: '1234-01-567890-53-1', an: 'Budi Prasetyo' },
    { bank: 'DANA', num: '0878-0009-9855', an: 'Budi Prasetyo' }
  ];
  var KEEPER_WA = '0812-3456-7890';
  var KEEPER_WA_INTL = '6281234567890';
  var DP_PERCENT = 50;
  var DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  var MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var MON_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

  /* ---------- Helpers ---------- */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parseISO(s) { var p = String(s).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function todayISO() { return iso(new Date()); }
  function fmtLong(s) { var d = parseISO(s); return DAYS[d.getDay()] + ', ' + pad(d.getDate()) + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(); }
  function fmtShort(s) { var d = parseISO(s); return pad(d.getDate()) + ' ' + MON_SHORT[d.getMonth()] + ' ' + d.getFullYear(); }
  function fmtDayMon(s) { var d = parseISO(s); return pad(d.getDate()) + ' ' + MON_SHORT[d.getMonth()]; }
  function fmtDMY(s) { var d = parseISO(s); return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }
  function rp(n) { return 'Rp' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function hm(h) { var hh = Math.floor(h), mm = Math.round((h - hh) * 60); return pad(hh) + '.' + pad(mm); }
  function hmColon(h) { var hh = Math.floor(h), mm = Math.round((h - hh) * 60); return pad(hh) + ':' + pad(mm); }
  function parseTime(str) {
    var m = /^\s*(\d{1,2})[.:](\d{2})\s*$/.exec(str || '');
    if (!m) return null;
    var h = +m[1], mn = +m[2];
    if (h > 23 || mn > 59) return null;
    return h + mn / 60;
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function qs(name) { return new URLSearchParams(location.search).get(name); }
  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function sessionOf(start) { return start >= 15 ? 'Sore' : 'Siang'; }

  function toast(msg) {
    var t = $('.toast');
    if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._h);
    t._h = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }

  function apiGet(url) {
    return fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
      return r.json().then(function (data) {
        if (!r.ok) throw new Error(data.error || 'Gagal memuat data');
        return data;
      });
    });
  }

  function apiPost(url, payload) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }).then(function (r) {
      return r.json().then(function (data) {
        if (!r.ok) throw new Error(data.error || 'Gagal menyimpan data');
        return data;
      });
    });
  }

  function syncSessionsFromApi(sesiList) {
    if (!Array.isArray(sesiList)) return;
    sesiList.forEach(function (item, idx) {
      var key = idx === 0 ? 'Siang' : 'Sore';
      var bParts = String(item.jam_buka || '08:00:00').split(':');
      var tParts = String(item.jam_tutup || '15:00:00').split(':');
      var st = (+bParts[0]) + (+bParts[1] / 60);
      var en = (+tParts[0]) + (+tParts[1] / 60);
      SESSIONS[key] = {
        id_produk: +item.id_produk,
        start: st,
        end: en,
        rate: +item.harga,
        label: hm(st) + ' – ' + hm(en)
      };
    });
  }

  /* ---------- Shared chrome ---------- */
  var ICONS = {
    person: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.2"/><path d="M5 20v-1a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v1z"/></svg>',
    phone: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/><path d="M14.5 3.5a6 6 0 0 1 6 6M14.5 6.5a3 3 0 0 1 3 3"/></svg>',
    calendar: '<svg class="ico" viewBox="0 0 24 24" fill="currentColor"><path d="M7 2h2v2h6V2h2v2h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2V2zm-2 7v11h14V9H5z"/></svg>',
    chevron: '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px"><path d="M6 9l6 6 6-6"/></svg>',
    download: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0l-4-4m4 4l4-4M5 20h14"/></svg>',
    check: '<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#0f1b30" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.5l5.5 5.5L20 6.5"/></svg>'
  };

  function renderHeader(active) {
    var tabs = [
      ['jadwal', 'Jadwal', 'index.html'],
      ['booking', 'Booking', 'booking.html'],
      ['payment', 'Payment', 'payment.html'],
      ['kerusakan', 'Kerusakan', 'kerusakan.html']
    ];
    var h = '<header class="header">' +
      '<a class="brand" href="index.html"><img src="assets/logo.png" alt="Garuda Futsal" onerror="this.outerHTML=\'<div class=logo-ph></div>\'">' +
      '<div><div class="brand-title">Garuda Futsal</div><div class="brand-tag">Sistem Booking &amp; Operasional</div></div></a>' +
      '<nav class="tabs">' + tabs.map(function (t) {
        return '<a class="tab' + (t[0] === active ? ' active' : '') + '" href="' + t[2] + '">' + t[1] + '</a>';
      }).join('') + '</nav>' +
      '<a class="user-pill" href="../admin/login.php" style="text-decoration:none;color:inherit"><div class="avatar">B</div><span>Login . Admin</span></a></header>';
    var slot = $('#app-header');
    if (slot) slot.outerHTML = h;
  }

  function renderBall() {
    var el = document.createElement('div');
    el.className = 'ball';
    el.innerHTML = '<img src="assets/ball.png" alt="" onerror="this.outerHTML=\'<div class=ball-ph></div>\'">';
    document.body.appendChild(el);
  }

  function statusText(s) {
    var low = String(s || '').toLowerCase();
    if (low === 'lunas') return '<span class="st-lunas">Lunas</span>';
    if (low === 'dp') return '<span class="st-dp">DP</span>';
    if (low === 'pending') return '<span class="st-dp">Pending</span>';
    return '<span class="st-belum">Belum Lunas</span>';
  }

  /* ---------- Page: Jadwal ---------- */
  function pageJadwal() {
    var date = qs('date') || todayISO();
    $('#sub').textContent = fmtLong(date) + ' • Lapangan Garuda Futsal Purbalingga';
    $('#date-input').value = date;
    $('#date-input').addEventListener('change', function (e) {
      if (e.target.value) location.href = 'index.html?date=' + e.target.value;
    });

    apiGet('api/jadwal.php?tanggal=' + encodeURIComponent(date)).then(function (res) {
      syncSessionsFromApi(res.sesi);

      var subEl = $('.timeline-sub');
      if (subEl && res.sesi && res.sesi.length >= 2) {
        subEl.innerHTML =
          '<span>Siang pukul ' + SESSIONS.Siang.label + ' • ' + rp(SESSIONS.Siang.rate) + '/jam</span>' +
          '<span>|</span>' +
          '<span>Malam pukul ' + SESSIONS.Sore.label + ' • ' + rp(SESSIONS.Sore.rate) + '/jam</span>';
      }

      $('#stat-today').textContent = res.statistik.booking_hari_ini;
      $('#stat-open').textContent = res.statistik.slot_kosong;
      $('#stat-dp').textContent = res.statistik.dp_berjalan;
      $('#stat-dmg').textContent = res.statistik.laporan_baru ? res.statistik.laporan_baru + ' Baru' : '0';

      var merged = [];
      (res.slot || []).forEach(function (s) {
        var parts = s.jam.split(' - ');
        var startStr = parts[0];
        var endStr = parts[1];
        var prev = merged[merged.length - 1];
        if (s.terisi && prev && prev.terisi && prev.kode === s.kode) {
          prev.endStr = endStr;
          prev.dur += 1;
        } else {
          merged.push({
            terisi: s.terisi,
            startStr: startStr,
            endStr: endStr,
            dur: 1,
            kode: s.kode,
            nama: s.nama,
            no_telp: s.no_telp,
            status_bayar: s.status_bayar
          });
        }
      });

      var html = merged.map(function (item) {
        if (item.terisi) {
          return '<div class="slot"><div class="t">' + esc(item.startStr) + ' - ' + esc(item.endStr) + '</div>' +
            '<div class="who">' + esc(item.nama) + '<small>' + esc(item.kode) + '</small></div>' +
            '<span class="badge badge-belum">Terbooking</span></div>';
        } else {
          var startHour = parseInt(item.startStr.split('.')[0], 10);
          return '<div class="slot"><div class="t">' + esc(item.startStr) + ' - ' + esc(item.endStr) + '</div>' +
            '<div class="free">Kosong - slot tersedia</div>' +
            '<a class="slot-action" href="booking.html?date=' + date + '&start=' + startHour + '">Booking Slot Ini</a></div>';
        }
      }).join('');

      $('#timeline').innerHTML = html || '<div class="slot"><div class="free">Belum ada jadwal tersedia.</div></div>';
    }).catch(function (err) {
      toast(err.message);
    });
  }

  /* ---------- Page: Tambah Booking ---------- */
  function pageBooking() {
    var sel = 'Siang';
    var mainDate = qs('date') || '';
    var startQ = qs('start');
    $('#sub').textContent = fmtLong(todayISO()) + ' . Lapangan Garuda Futsal Purbalingga';
    $('#tgl-booking').value = fmtDMY(todayISO());
    if (mainDate) $('#tgl-main').value = mainDate;

    // Kunci kartu sesi agar tidak bisa diklik manual oleh user (otomatis dari sistem)
    $$('.session-card').forEach(function (c) {
      c.style.pointerEvents = 'none';
      c.style.cursor = 'default';
      c.setAttribute('aria-disabled', 'true');
    });

    function namaSesiTampil(key) {
      return key === 'Sore' ? 'malam' : 'siang';
    }

    function setSession(name) {
      sel = name;
      $$('.session-card').forEach(function (c) {
        c.classList.toggle('selected', c.dataset.s === name);
      });
      $('#sess-help').textContent = 'Harga mengikuti tabel produk; sesi terpilih: ' + namaSesiTampil(name) + ' (' + SESSIONS[name].label + ')';
    }

    function syncSessionByInputTime() {
      var s = parseTime($('#jam-mulai').value);
      if (s !== null) {
        var target = sessionOf(s);
        setSession(target);
      }
    }

    function calc() {
      var s = parseTime($('#jam-mulai').value), e = parseTime($('#jam-selesai').value);
      if (s === null || e === null || e <= s) return null;
      return { s: s, e: e, hours: e - s, total: (e - s) * SESSIONS[sel].rate };
    }

    function update() {
      syncSessionByInputTime();
      var c = calc();
      $('#est-amt').textContent = c ? rp(c.total) : 'Rp0';
      $('#est-formula').textContent = c ? '(' + (Math.round(c.hours * 100) / 100) + ' jam x ' + rp(SESSIONS[sel].rate) + ')' : '';
    }

    apiGet('api/jadwal.php').then(function (res) {
      syncSessionsFromApi(res.sesi);
      SESSIONS.Siang.start = 8;  SESSIONS.Siang.end = 15; SESSIONS.Siang.label = '08.00 – 15.00';
      SESSIONS.Sore.start  = 15; SESSIONS.Sore.end  = 22; SESSIONS.Sore.label  = '15.00 – 22.00';

      $$('.session-card').forEach(function (c) {
        var key = c.dataset.s;
        if (SESSIONS[key]) {
          var titleEl = $('.s-name, .sc-title', c);
          if (titleEl) titleEl.textContent = namaSesiTampil(key) + ' (' + SESSIONS[key].label + ')';
          var rateEl = $('.s-price, .sc-rate, .rate, small', c);
          if (rateEl) rateEl.textContent = rp(SESSIONS[key].rate) + ' / jam';
        }
      });

      if (startQ !== null) {
        sel = sessionOf(+startQ);
      }
      setSession(sel);
      update();
    }).catch(function () {});

    // Jam mulai & jam selesai terisi otomatis dari slot yang dipilih, tetap bisa diubah user
    if (startQ !== null) {
      $('#jam-mulai').value = hm(+startQ);
      $('#jam-selesai').value = hm(+startQ + 1);
      sel = sessionOf(+startQ);
    }

    ['#jam-mulai', '#jam-selesai'].forEach(function (id) {
      $(id).addEventListener('input', update);
      $(id).addEventListener('change', update);
    });
    setSession(sel);
    update();

    function invalid(id, msg) {
      var f = $(id).closest('.field');
      if (f) {
        f.classList.add('invalid');
        var errEl = $('.error-text', f);
        if (errEl) errEl.textContent = msg;
      } else {
        toast(msg);
      }
      return false;
    }
    $$('.input').forEach(function (i) {
      i.addEventListener('input', function () {
        var f = i.closest('.field');
        if (f) f.classList.remove('invalid');
      });
    });

    $('#btn-cancel').addEventListener('click', function () { location.href = 'index.html'; });
    $('#form-booking').addEventListener('submit', function (ev) {
      ev.preventDefault();
      $$('.field').forEach(function (f) { f.classList.remove('invalid'); });
      var ok = true;
      var name = $('#nama').value.trim();
      var phone = $('#telp').value.replace(/[\s-]/g, '').trim();
      var date = $('#tgl-main').value;

      if (!name) ok = invalid('#nama', 'Nama pelanggan wajib diisi');
      if (!/^\+?[0-9]{12,13}$/.test(phone)) ok = invalid('#telp', 'Nomor telepon harus 12-13 digit angka');
      if (!date) ok = invalid('#tgl-main', 'Pilih tanggal main');

      var c = calc();
      if (!c) {
        ok = invalid('#jam-mulai', 'Format jam HH.MM, jam selesai harus setelah jam mulai');
      } else {
        var S = SESSIONS[sel];
        var labelSesi = namaSesiTampil(sel);
        if (c.s < S.start || c.e > S.end) {
          ok = invalid('#jam-mulai', 'Jam selesai melebihi batas sesi ' + labelSesi + ' (' + S.label + ')');
        }
      }
      if (!ok) return;

      var btnSubmit = $('#form-booking button[type="submit"]');
      if (btnSubmit) btnSubmit.disabled = true;

      apiPost('api/booking_tambah.php', {
        nama: name,
        no_telp: phone,
        id_produk: SESSIONS[sel].id_produk,
        tanggal_main: date,
        jam_mulai: hmColon(c.s),
        jam_selesai: hmColon(c.e)
      }).then(function (res) {
        location.href = 'payment.html?id=' + res.id_booking;
      }).catch(function (err) {
        if (btnSubmit) btnSubmit.disabled = false;
        invalid('#jam-mulai', err.message);
        toast(err.message);
      });
    });
  }

  /* ---------- Page: Daftar Booking ---------- */
  function pageDaftar() {
    $('#sub').textContent = fmtLong(todayISO()) + ' . Lapangan Garuda Futsal Purbalingga';
    function render() {
      var q = $('#f-q').value.trim();
      var d = $('#f-date').value;
      var s = $('#f-sess').value;
      var stRaw = $('#f-status').value;
      var st = stRaw === 'lunas' ? 'Lunas' : stRaw === 'dp' ? 'DP' : stRaw === 'belum' ? 'Belum Lunas' : stRaw;

      var params = new URLSearchParams();
      if (q) params.set('q', q);
      if (d) params.set('tanggal', d);
      if (s) params.set('sesi', s);
      if (st) params.set('status', st);

      apiGet('api/booking_daftar.php?' + params.toString()).then(function (res) {
        var rows = res.data || [];
        $('#tbody').innerHTML = rows.length ? rows.map(function (b) {
          var linkTujuan = b.status_bayar === 'Lunas'
            ? 'terima-kasih.html?id=' + b.id_booking
            : (b.status_bayar === 'Pending' ? 'pending.html?id=' + b.id_booking : 'payment.html?id=' + b.id_booking);
          return '<tr>' +
            '<td><a href="' + linkTujuan + '" style="font-weight:700;color:#60a5fa;text-decoration:underline">' + esc(b.kode) + '</a></td>' +
            '<td>' + fmtDMY(b.tanggal_main) + '</td>' +
            '<td>' + esc(b.jam_mulai.replace(':', '.')) + '-' + esc(b.jam_selesai.replace(':', '.')) + '</td>' +
            '<td>' + esc(b.sesi) + '</td>' +
            '<td>' + fmtShort(b.tgl_booking) + '</td>' +
            '<td>' + statusText(b.status_bayar) + '</td>' +
          '</tr>';
        }).join('') : '<tr class="empty-row"><td colspan="6">Tidak ada booking yang cocok.</td></tr>';
      }).catch(function (err) {
        toast(err.message);
      });
    }
    ['#f-q', '#f-date', '#f-sess', '#f-status'].forEach(function (id) { $(id).addEventListener('input', render); });
    render();
  }

  /* ---------- Page: Payment ---------- */
  function pagePayment() {
    $('#accts').innerHTML = ACCOUNTS.map(function (a) {
      return '<div class="acct"><div class="bank">' + a.bank + '</div><div class="num">' + a.num + '</div><div class="an">a.n. ' + a.an + '</div></div>';
    }).join('');
    $('#wa-note').textContent = 'Setelah transfer, kirim bukti ke WhatsApp penjaga (' + KEEPER_WA + ') menyertakan kode booking.';

    var id = qs('id');

    // MODE 1: Dibuka dari tab navbar "Payment" -> hanya tampilkan rekening tujuan transfer
    if (!id) {
      var titleEl = $('.page-title');
      if (titleEl) titleEl.textContent = 'Informasi Pembayaran';
      var subEl = $('#sub, .subtitle');
      if (subEl) subEl.textContent = 'Transfer pembayaran booking lapangan ke salah satu rekening resmi Garuda Futsal.';

      var sumPanel = $('#s-name') ? $('#s-name').closest('.panel') : null;
      if (sumPanel) sumPanel.classList.add('hidden');

      var heading = $('.panel-heading');
      if (heading) heading.classList.add('hidden');

      if ($('#opt-dp')) $('#opt-dp').classList.add('hidden');
      if ($('#opt-lunas')) $('#opt-lunas').classList.add('hidden');
      if ($('#dp-card')) $('#dp-card').classList.add('hidden');
      if ($('#btn-done')) $('#btn-done').classList.add('hidden');

      if ($('#btn-back')) {
        $('#btn-back').textContent = 'Kembali ke Jadwal';
        $('#btn-back').addEventListener('click', function () {
          location.href = 'index.html';
        });
      }
      return;
    }

    if (qs('ditolak') === '1') {
      toast('Pembayaran sebelumnya ditolak admin. Silakan periksa kembali nominal & kirim ulang konfirmasi.');
    }

    // MODE 2: Dibuka setelah mengisi form booking (payment.html?id=...)
    var plan = 'dp';
    function setPlan(p) {
      plan = p;
      $('#opt-dp').classList.toggle('selected', p === 'dp');
      $('#opt-lunas').classList.toggle('selected', p === 'lunas');
      $('#dp-card').classList.toggle('hidden', p !== 'dp');
    }
    $('#opt-dp').addEventListener('click', function () { setPlan('dp'); });
    $('#opt-lunas').addEventListener('click', function () { setPlan('lunas'); });
    $('#dp-input').addEventListener('input', function (e) {
      var digits = e.target.value.replace(/\D/g, '');
      e.target.value = digits ? rp(+digits) : '';
      $('#dp-card').classList.remove('invalid');
    });
    setPlan('dp');

    $('#btn-back').addEventListener('click', function () {
      history.length > 1 ? history.back() : (location.href = 'booking.html');
    });

    apiGet('api/booking_detail.php?id=' + encodeURIComponent(id)).then(function (b) {
      if (b.status_bayar === 'Lunas' || b.sisa <= 0) {
        location.href = 'terima-kasih.html?id=' + b.id_booking;
        return;
      }
      if (b.status_bayar === 'Pending' && qs('ditolak') !== '1') {
        location.href = 'pending.html?id=' + b.id_booking;
        return;
      }

      // Tampilkan Kode Booking saja (tanpa nama & nomor telepon)
      $('#s-name').textContent = b.kode;
      $('#s-meta').innerHTML = fmtDayMon(b.tanggal_main) + ' ' + parseISO(b.tanggal_main).getFullYear() + ' · ' + esc(b.jam_mulai.replace(':', '.')) + '–' + esc(b.jam_selesai.replace(':', '.')) + ' · <span class="chip pagi-blue">' + esc(b.sesi) + '</span>';
      $('#s-total').textContent = 'Rp.' + rp(b.sisa).slice(2);

      var minDp = b.terbayar === 0 ? Math.ceil(b.total * DP_PERCENT / 100) : 1;
      if (minDp > b.sisa) minDp = b.sisa;

      $('#dp-input').value = rp(minDp);
      $('#opt-lunas-sub').textContent = 'Kirim ' + rp(b.sisa) + ' penuh sekarang .';
      $('#opt-dp-sub').textContent = 'DP minimal ' + DP_PERCENT + '% dari harga penuh';

      $('#btn-done').addEventListener('click', function () {
        var amt = 0;
        if (plan === 'dp') {
          amt = +($('#dp-input').value.replace(/\D/g, '') || 0);
          if (amt < minDp || amt > b.sisa) {
            $('#dp-card').classList.add('invalid');
            toast('DP minimal ' + rp(minDp) + ' dan maksimal ' + rp(b.sisa));
            return;
          }
        } else {
          amt = b.sisa;
        }

        $('#btn-done').disabled = true;
        apiPost('api/payment_simpan.php', {
          id_booking: b.id_booking,
          jenis_bayar: plan === 'dp' ? 'DP' : 'Lunas',
          jumlah_bayar: amt
        }).then(function () {
          location.href = 'pending.html?id=' + b.id_booking;
        }).catch(function (err) {
          $('#btn-done').disabled = false;
          toast(err.message);
        });
      });
    }).catch(function (err) {
      toast(err.message);
      location.href = 'index.html';
    });
  }

  /* ---------- Page: Pending (Ruang Tunggu Konfirmasi Transfer User) ---------- */
  function pagePending() {
    var id = qs('id');

    $('#p-accts').innerHTML = ACCOUNTS.map(function (a) {
      return '<div class="acct"><div class="bank">' + a.bank + '</div><div class="num">' + a.num + '</div><div class="an">a.n. ' + a.an + '</div></div>';
    }).join('');
    $('#p-wa-note').textContent = 'Setelah transfer, kirim bukti ke WhatsApp penjaga (' + KEEPER_WA + ') menyertakan kode booking.';

    function renderDetail(b, manualCheck) {
      $('#p-code').textContent = b.kode;
      // Tampilkan Kode Booking saja (tanpa nama & nomor telepon)
      if ($('#p-kode-detail')) $('#p-kode-detail').textContent = b.kode;
      if ($('#p-nama')) $('#p-nama').textContent = b.kode;
      $('#p-jadwal').textContent = fmtShort(b.tanggal_main) + ' • ' + b.jam_mulai.replace(':', '.') + '–' + b.jam_selesai.replace(':', '.');
      $('#p-total').textContent = rp(b.total);

      var nom = b.pending_bayar > 0 ? b.pending_bayar : (b.terbayar > 0 ? b.terbayar : b.sisa);
      $('#p-nominal').textContent = rp(nom);

      var waText = encodeURIComponent(
        'Halo Penjaga Garuda Futsal, saya sudah transfer pembayaran booking:\n' +
        'Kode Booking: ' + b.kode + '\n' +
        'Jadwal: ' + fmtDMY(b.tanggal_main) + ' (' + b.jam_mulai + '-' + b.jam_selesai + ')\n' +
        'Nominal Transfer: ' + rp(nom)
      );
      $('#btn-kirim-wa').href = 'https://wa.me/' + KEEPER_WA_INTL + '?text=' + waText;

      // 1. Admin menekan KONFIRMASI -> otomatis pindah ke halaman tiket/bukti (terima-kasih.html)
      if (b.status_bayar === 'Lunas' || (b.status_bayar === 'DP' && b.pending_bayar <= 0)) {
        location.href = 'terima-kasih.html?id=' + b.id_booking;
        return;
      }

      // 2. Admin menekan TOLAK -> otomatis kembali ke halaman payment.html
      if (b.status_bayar === 'Ditolak' || (b.status_bayar === 'Belum Lunas' && b.pending_bayar <= 0 && b.terbayar <= 0)) {
        location.href = 'payment.html?id=' + b.id_booking + '&ditolak=1';
        return;
      }

      if (manualCheck) {
        toast('Status masih Pending — menunggu konfirmasi admin.');
      }
    }

    function checkStatus(manualCheck) {
      if (id) {
        apiGet('api/booking_detail.php?id=' + encodeURIComponent(id)).then(function (b) {
          renderDetail(b, manualCheck);
        }).catch(function (err) {
          toast(err.message);
        });
      } else {
        apiGet('api/booking_daftar.php?status=Pending').then(function (res) {
          var list = res.data || [];
          if (!list.length) {
            toast('Tidak ada pembayaran berstatus Pending.');
            location.href = 'index.html';
            return;
          }
          id = list[0].id_booking;
          renderDetail(list[0], manualCheck);
        }).catch(function (err) {
          toast(err.message);
        });
      }
    }

    if ($('#btn-cek-sekarang')) {
      $('#btn-cek-sekarang').addEventListener('click', function () {
        checkStatus(true);
      });
    }

    checkStatus(false);
    setInterval(function () {
      if (!document.hidden) checkStatus(false);
    }, 3000);
  }

  /* ---------- Page: Terima Kasih / Tiket Terkonfirmasi ---------- */
  function pageThanks() {
    var id = qs('id');
    if (!id) { location.href = 'index.html'; return; }

    apiGet('api/booking_detail.php?id=' + encodeURIComponent(id)).then(function (b) {
      if (b.status_bayar === 'Pending') {
        location.href = 'pending.html?id=' + b.id_booking;
        return;
      }

      $('#t-no').textContent = 'No. Booking ' + b.no_booking;
      $('#t-code').textContent = b.kode;
      $('#t-date').textContent = fmtLong(b.tanggal_main);
      $('#t-time').textContent = b.jam_mulai.replace(':', '.') + ' - ' + b.jam_selesai.replace(':', '.') + ' (' + b.jumlah_jam + ' jam)';
      $('#t-sess').textContent = b.sesi + ' . ' + rp(b.harga_per_jam) + '/jam';
      $('#t-total').textContent = rp(b.total);
      $('#t-paid').textContent = rp(b.terbayar);
      $('#t-rest').textContent = rp(b.sisa);
      $('#t-alert').classList.toggle('hidden', b.sisa <= 0);

      $('#t-accts').innerHTML = ACCOUNTS.map(function (a) {
        return '<div class="acct-outline"><div class="bank">' + a.bank + '</div><div class="num">' + a.num + '</div><div class="an">a. n. ' + a.an + '</div></div>';
      }).join('');

      var dl = $('#btn-download');
      if (dl) dl.addEventListener('click', function () { window.print(); });
    }).catch(function (err) {
      toast(err.message);
      location.href = 'index.html';
    });
  }

  /* ---------- Page: Kerusakan ---------- */
  function pageKerusakan() {
    $('#sub-list').textContent = 'Riwayat laporan kerusakan fasilitas Garuda Futsal.';

    function renderList() {
      apiGet('api/kerusakan_daftar.php').then(function (res) {
        var rows = res.data || [];
        $('#damage-list').innerHTML = rows.length ? rows.map(function (d) {
          var b = d.booking;
          var rel = b ? ' · Terkait booking: ' + esc(b.nama) + ' (' + fmtDayMon(b.tanggal_main) + ', ' + esc(b.jam_mulai.replace(':', '.')) + '–' + esc(b.jam_selesai.replace(':', '.')) + ')' : '';
          return '<div class="damage-row"><div><div class="d-title">' + esc(d.barang) + '</div><div class="d-desc">' + esc(d.deskripsi) + rel + '</div></div><div class="d-date">' + fmtShort(d.tanggal_laporan) + '</div></div>';
        }).join('') : '<div class="damage-row">Belum ada laporan.</div>';
      }).catch(function (err) {
        toast(err.message);
      });
    }

    apiGet('api/booking_daftar.php').then(function (res) {
      var list = res.data || [];
      $('#sel-booking').innerHTML = list.map(function (b) {
        var label = b.nama + ' - ' + fmtDayMon(b.tanggal_main) + ' , ' + b.jam_mulai.replace(':', '.') + '-' + b.jam_selesai.replace(':', '.');
        return '<option value="' + b.id_booking + '">' + esc(label) + '</option>';
      }).join('');
    }).catch(function () {});

    $('#tgl-laporan').value = fmtDMY(todayISO());
    var form = $('#form-wrap'), openBtn = $('#btn-toggle');
    function setOpen(o) {
      form.classList.toggle('hidden', !o);
      openBtn.textContent = o ? 'Tutup Form' : '+ Tambah Laporan';
      $('#list-wrap').classList.toggle('hidden', o);
    }
    openBtn.addEventListener('click', function () { setOpen(form.classList.contains('hidden')); });
    $('#btn-cancel').addEventListener('click', function () { setOpen(false); });
    $$('.input', form).forEach(function (i) { i.addEventListener('input', function () { i.closest('.field').classList.remove('invalid'); }); });

    $('#form-damage').addEventListener('submit', function (e) {
      e.preventDefault();
      var item = $('#d-item').value.trim();
      var desc = $('#d-desc').value.trim();
      var idBooking = +$('#sel-booking').value;
      var ok = true;
      if (!item) { $('#d-item').closest('.field').classList.add('invalid'); ok = false; }
      if (!desc) { $('#d-desc').closest('.field').classList.add('invalid'); ok = false; }
      if (!idBooking) { toast('Pilih data booking terlebih dahulu'); ok = false; }
      if (!ok) return;

      apiPost('api/kerusakan_tambah.php', {
        barang: item,
        deskripsi: desc,
        id_booking: idBooking,
        tanggal_laporan: todayISO()
      }).then(function () {
        $('#d-item').value = '';
        $('#d-desc').value = '';
        renderList();
        setOpen(false);
        toast('Laporan kerusakan tersimpan ke database');
      }).catch(function (err) {
        toast(err.message);
      });
    });

    renderList();
    setOpen(false);
  }

  /* ---------- Boot ---------- */
  var page = document.body.dataset.page;
  renderHeader(document.body.dataset.tab);
  if (document.body.dataset.ball !== 'off') renderBall();
  $$('[data-icon]').forEach(function (el) { el.insertAdjacentHTML('beforeend', ICONS[el.dataset.icon] || ''); });
  var pages = {
    jadwal: pageJadwal,
    booking: pageBooking,
    daftar: pageDaftar,
    payment: pagePayment,
    pending: pagePending,
    thanks: pageThanks,
    kerusakan: pageKerusakan
  };
  if (pages[page]) pages[page]();
})();