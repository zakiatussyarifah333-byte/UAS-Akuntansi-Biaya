// TOKO EMAS KIA - Interactive UI & Export Helpers

function toggleSidebar() {
  const sb = document.getElementById('appSidebar');
  if (sb) sb.classList.toggle('open');
}

function toggleNavGroup(btn) {
  const grp = btn.closest('.nav-group');
  if (grp) grp.classList.toggle('open');
}

function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}

document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-backdrop')) {
    e.target.classList.remove('open');
  }
});

// Format angka ke Rupiah untuk tampilan live
function formatRupiah(num) {
  const n = Math.round(Number(num) || 0);
  const neg = n < 0 ? '-' : '';
  return neg + 'Rp ' + Math.abs(n).toLocaleString('id-ID');
}

// Pencarian tabel client-side cepat
function filterTableByText(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  const q = input.value.toLowerCase();
  const rows = table.querySelectorAll('tbody tr');
  rows.forEach((tr) => {
    const txt = tr.innerText.toLowerCase();
    tr.style.display = txt.includes(q) ? '' : 'none';
  });
}

// Ekspor PDF laporan menggunakan html2pdf.js (fallback window.print jika offline)
function exportReportPDF(elementId, filename) {
  const target = document.getElementById(elementId);
  if (!target) {
    window.print();
    return;
  }
  if (typeof html2pdf === 'undefined') {
    window.print();
    return;
  }
  const letterhead = target.querySelector('.print-letterhead');
  if (letterhead) letterhead.style.display = 'block';
  const noPrints = target.querySelectorAll('.no-print');
  noPrints.forEach(el => el.style.display = 'none');

  const opt = {
    margin: [10, 10, 10, 10],
    filename: filename || 'laporan-toko-emas-kia.pdf',
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
  };

  html2pdf().set(opt).from(target).save().then(() => {
    if (letterhead) letterhead.style.display = '';
    noPrints.forEach(el => el.style.display = '');
  }).catch(() => {
    if (letterhead) letterhead.style.display = '';
    noPrints.forEach(el => el.style.display = '');
    window.print();
  });
}
