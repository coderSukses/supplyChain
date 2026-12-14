// Baris dinamis (tambah / hapus) untuk form RO, permintaan pengadaan, pemesanan
(function () {
  var tbl = document.getElementById('items'), add = document.getElementById('addRow');
  if (tbl && add) {
    add.addEventListener('click', function () {
      var body = tbl.tBodies[0], clone = body.rows[0].cloneNode(true);
      clone.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'harga[]' ? 0 : ''; });
      clone.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
      body.appendChild(clone);
    });
    tbl.addEventListener('click', function (e) {
      if (e.target.hasAttribute('data-del') && tbl.tBodies[0].rows.length > 1) e.target.closest('tr').remove();
    });
  }
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
})();
