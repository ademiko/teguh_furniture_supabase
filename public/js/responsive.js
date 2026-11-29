/**
 * Teguh Furniture - helper responsif
 * Mengisi atribut data-label pada sel tabel dari teks header (<th>),
 * supaya tabel admin bisa tampil sebagai kartu di layar kecil (lihat responsive.css).
 */
(function () {
  'use strict';
  function labelTables() {
    document.querySelectorAll('.table-container table').forEach(function (table) {
      var heads = Array.prototype.map.call(
        table.querySelectorAll('thead th'),
        function (th) { return th.textContent.trim(); }
      );
      if (!heads.length) return;
      table.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
          if (td.tagName === 'TD' && heads[i] && !td.hasAttribute('data-label')) {
            td.setAttribute('data-label', heads[i]);
          }
        });
      });
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', labelTables);
  } else {
    labelTables();
  }
})();
