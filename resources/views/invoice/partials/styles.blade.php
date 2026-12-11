/* ================= SHARED STYLES UNTUK 15 TEMPLATE INVOICE HOTEL (WEB & DOMPDF) ================= */
.inv-page {
  background: #ffffff;
  color: #000000;
  box-sizing: border-box;
  position: relative;
  width: 100%;
  height: 274mm;
  line-height: 1.38;
}

.inv-footer-bottom {
  position: absolute;
  left: 8mm;
  right: 8mm;
  bottom: 4mm;
}

.inv-footer-bottom-tight {
  position: absolute;
  left: 6mm;
  right: 6mm;
  bottom: 3mm;
}

.inv-page table {
  width: 100%;
  border-collapse: collapse;
}

.inv-page td,
.inv-page th {
  vertical-align: top;
  padding: 0;
}

/* Font khusus per hotel */
.inv-font-sans {
  font-family: Calibri, Arial, Helvetica, sans-serif;
  font-size: 9.5pt;
}

.inv-font-arial {
  font-family: Arial, Helvetica, sans-serif;
  font-size: 9pt;
}

.inv-font-narrow {
  font-family: 'Arial Narrow', Arial, Helvetica, sans-serif;
  font-size: 9.5pt;
}

.inv-font-serif {
  font-family: 'Times New Roman', Times, serif;
  font-size: 10pt;
}

.inv-font-mono {
  font-family: 'Courier New', Courier, monospace;
  font-size: 9.2pt;
}

.inv-font-verdana {
  font-family: Verdana, Geneva, Tahoma, Arial, sans-serif;
  font-size: 8.3pt;
}

/* Utilitas tabel border */
.tbl-grid th,
.tbl-grid td {
  border: 1px solid #000000;
  padding: 3px 6px;
}

.tbl-grid-gray th,
.tbl-grid-gray td {
  border: 1px solid #bcbcbc;
  padding: 3px 6px;
}

.tbl-hline th {
  border-top: 1px solid #000000;
  border-bottom: 1px solid #000000;
  padding: 4px 5px;
}

.tbl-hline td {
  border-bottom: 1px solid #000000;
  padding: 4px 5px;
}

.text-right { text-align: right; }
.text-center { text-align: center; }
.text-left { text-align: left; }
.fw-bold { font-weight: bold; }
.fst-italic { font-style: italic; }
