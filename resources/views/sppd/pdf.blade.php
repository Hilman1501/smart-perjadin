<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>SPPD — {{ $sppd['maksud_tujuan'] ?? 'Surat Perjalanan Dinas' }}</title>
  <style>
    @page {
      size: A4 portrait;
      margin: 12mm 14mm;
    }

    body {
      font-family: Helvetica, Arial, sans-serif;
      font-size: 9.2pt;
      color: #000000;
      line-height: 1.38;
      margin: 0;
      padding: 0;
    }

    .page-break {
      page-break-after: always;
    }

    .spd-kop {
      text-align: center;
      font-weight: bold;
      font-size: 10.2pt;
      line-height: 1.35;
      margin-bottom: 10px;
    }

    .spd-header-meta {
      width: 100%;
      border-collapse: collapse;
      font-size: 8.2pt;
      margin-bottom: 10px;
    }

    .spd-title {
      text-align: center;
      font-weight: bold;
      font-size: 10.2pt;
      margin-bottom: 9px;
    }

    .spd-table {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #000000;
      font-size: 9pt;
    }

    .spd-table td {
      border: 1px solid #000000;
      padding: 5.5px 7px;
      vertical-align: top;
    }

    .col-no {
      width: 24px;
      text-align: center;
    }

    .col-label {
      width: 42%;
    }

    .spd-sign-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 14px;
      font-size: 9pt;
    }

    .visum-table {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #000000;
      font-size: 8.6pt;
    }

    .visum-cell {
      width: 50%;
      border: 1px solid #000000;
      padding: 7px 9px;
      vertical-align: top;
    }

    .visum-inner {
      width: 100%;
      border-collapse: collapse;
      font-size: 8.5pt;
    }

    .visum-inner td {
      padding: 1px 2px;
      vertical-align: top;
      border: none;
    }

    .visum-sign {
      text-align: center;
      margin-top: 4px;
      font-size: 8.5pt;
    }

    .bold { font-weight: bold; }
    .underline { text-decoration: underline; }
  </style>
</head>
<body>
@php
    $ppk = $sppd['ppk'];
    $totalPelaksana = count($sppd['pelaksana']);
@endphp

@foreach ($sppd['pelaksana'] as $pIdx => $pegawai)
  <!-- ==================== HALAMAN DEPAN SPD ==================== -->
  <div class="page-break">
    <div class="spd-kop">
      <div>KEMENTERIAN PERTANIAN</div>
      <div>DIREKTORAT JENDERAL LAHAN DAN IRIGASI PERTANIAN</div>
      <div>{{ mb_strtoupper($ppk['jabatan'], 'UTF-8') }}</div>
    </div>

    <table class="spd-header-meta">
      <tr>
        <td style="width: 60%;"></td>
        <td style="width: 15%;">Lembar</td>
        <td style="width: 2%;">:</td>
        <td style="width: 23%;">{{ $sppd['lembar_ke'] }}</td>
      </tr>
      <tr>
        <td></td>
        <td>Kode Nomor</td>
        <td>:</td>
        <td>{{ $sppd['kode_nomor'] }}</td>
      </tr>
      <tr>
        <td></td>
        <td>Nomor</td>
        <td>:</td>
        <td>{{ $pegawai['nomor_spd'] ?? $sppd['nomor_spd'] }}</td>
      </tr>
    </table>

    <div class="spd-title">SURAT PERJALANAN DINAS (SPD)</div>

    <table class="spd-table">
      <tr>
        <td class="col-no">1.</td>
        <td class="col-label">Pejabat Pembuat Komitmen</td>
        <td colspan="2"><span class="bold">{{ $ppk['nama'] }} / NIP. {{ $ppk['nip'] }}</span></td>
      </tr>
      <tr>
        <td class="col-no">2.</td>
        <td class="col-label">Nama/NIP Pegawai yang melaksanakan Perjalanan Dinas</td>
        <td colspan="2">{{ $pegawai['nama'] }} / NIP. {{ $pegawai['nip'] }}</td>
      </tr>
      <tr>
        <td class="col-no">3.</td>
        <td class="col-label">
          <div>a. Pangkat dan golongan</div>
          <div>b. Jabatan/Instansi</div>
          <div>c. Tingkat biaya perjalanan dinas</div>
        </td>
        <td colspan="2">
          <div>a. {{ $pegawai['pangkat_golongan'] }}</div>
          <div>b. {{ $pegawai['jabatan_instansi'] }}</div>
          <div>c. {{ $pegawai['tingkat_biaya'] }}</div>
        </td>
      </tr>
      <tr>
        <td class="col-no">4.</td>
        <td class="col-label">Maksud perjalanan dinas</td>
        <td colspan="2">{{ $sppd['maksud_tujuan'] }}</td>
      </tr>
      <tr>
        <td class="col-no">5.</td>
        <td class="col-label">Alat angkutan yang dipergunakan</td>
        <td colspan="2">{{ $sppd['alat_angkutan'] }}</td>
      </tr>
      <tr>
        <td class="col-no">6.</td>
        <td class="col-label">
          <div>a. Tempat berangkat</div>
          <div>b. Tempat tujuan</div>
        </td>
        <td colspan="2">
          <div>a. {{ $sppd['tempat_berangkat'] }}</div>
          <div>b. {{ $sppd['tempat_tujuan'] }}</div>
        </td>
      </tr>
      <tr>
        <td class="col-no">7.</td>
        <td class="col-label">
          <div>a. Lamanya perjalanan dinas</div>
          <div>b. Tanggal Berangkat</div>
          <div>c. Tanggal harus kembali</div>
        </td>
        <td colspan="2">
          <div>a. {{ $sppd['durasi_hari'] }} hari</div>
          <div>b. {{ $sppd['tanggal_berangkat'] }}</div>
          <div>c. {{ $sppd['tanggal_kembali'] }}</div>
        </td>
      </tr>
      <tr>
        <td class="col-no">8.</td>
        <td class="col-label">Pengikut &nbsp;&nbsp;:&nbsp;&nbsp; N a m a</td>
        <td style="width: 24%; text-align: center;">Tanggal Lahir</td>
        <td style="width: 30%; text-align: center;">Hubungan Keluarga/Keterangan</td>
      </tr>
      <tr>
        <td class="col-no"></td>
        <td class="col-label" style="line-height: 1.85;">
          <div>1.</div>
          <div>2.</div>
          <div>3.</div>
          <div>4.</div>
        </td>
        <td></td>
        <td></td>
      </tr>
      <tr>
        <td class="col-no">9.</td>
        <td class="col-label">
          <div>Pembebanan anggaran:</div>
          <div>a. Instansi</div>
          <div>b. Akun</div>
        </td>
        <td colspan="2">
          <div>&nbsp;</div>
          <div>a. {{ $sppd['instansi_anggaran'] }}</div>
          <div>b. {{ $sppd['akun_anggaran'] }}</div>
        </td>
      </tr>
      <tr>
        <td class="col-no">10.</td>
        <td class="col-label">Keterangan Lain-lain</td>
        <td colspan="2">{{ $sppd['keterangan_lain'] }}</td>
      </tr>
    </table>

    <table class="spd-sign-table">
      <tr>
        <td style="width: 48%;"></td>
        <td style="width: 52%;">
          <table style="width: 100%; border-collapse: collapse; margin-bottom: 4px;">
            <tr>
              <td style="width: 38%;">Dikeluarkan di</td>
              <td style="width: 4%;">:</td>
              <td>{{ $sppd['tempat_berangkat'] }}</td>
            </tr>
            <tr>
              <td>Tanggal</td>
              <td>:</td>
              <td>{{ $sppd['tanggal_dikeluarkan'] }}</td>
            </tr>
          </table>
          <div style="border-top: 1px solid #000000; margin: 4px 0 8px;"></div>
          <div style="text-align: center;">
            <div>Pejabat Pembuat Komitmen</div>
            <div>{{ $ppk['jabatan'] }}</div>
            <div style="height: 58px;"></div>
            <div class="bold">{{ $ppk['nama'] }}</div>
            <div>NIP. {{ $ppk['nip'] }}</div>
          </div>
        </td>
      </tr>
    </table>
  </div>

  <!-- ==================== HALAMAN BELAKANG SPD (VISUM I - VII) ==================== -->
  <div class="{{ $pIdx < $totalPelaksana - 1 ? 'page-break' : '' }}">
    <table class="visum-table">
      <tr>
        <td class="visum-cell"></td>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr>
              <td style="width: 14px;">I.</td>
              <td style="width: 96px;">Berangkat dari<br><span style="font-size: 7.5pt;">(Tempat kedudukan)</span></td>
              <td style="width: 8px;">:</td>
              <td>{{ $sppd['tempat_berangkat'] }}</td>
            </tr>
            <tr><td></td><td>Ke</td><td>:</td><td>{{ $sppd['tempat_tujuan'] }}</td></tr>
            <tr><td></td><td>Pada tanggal</td><td>:</td><td>{{ $sppd['tanggal_berangkat'] }}</td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 48px;"></div>
            <div class="bold underline">{{ $ppk['nama'] }}</div>
            <div>NIP. {{ $ppk['nip'] }}</div>
          </div>
        </td>
      </tr>

      <tr>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr><td style="width: 18px;">II.</td><td style="width: 82px;">Tiba di</td><td style="width: 8px;">:</td><td>{{ $sppd['tempat_tujuan'] }}</td></tr>
            <tr><td></td><td>Pada tanggal</td><td>:</td><td>{{ $sppd['tanggal_berangkat'] }}</td></tr>
            <tr><td></td><td>Jabatan</td><td>:</td><td>{{ $sppd['pejabat_tujuan_jabatan'] }}</td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 48px;"></div>
            <div>( {{ $sppd['pejabat_tujuan_nama'] ?: '...........................................' }} )</div>
            <div>NIP. {{ $sppd['pejabat_tujuan_nip'] }}</div>
          </div>
        </td>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr><td style="width: 96px;">Berangkat dari</td><td style="width: 8px;">:</td><td>{{ $sppd['tempat_tujuan'] }}</td></tr>
            <tr><td>Ke</td><td>:</td><td>{{ $sppd['tempat_berangkat'] }}</td></tr>
            <tr><td>Pada tanggal</td><td>:</td><td>{{ $sppd['tanggal_kembali'] }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>{{ $sppd['pejabat_tujuan_jabatan'] }}</td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 36px;"></div>
            <div>( {{ $sppd['pejabat_tujuan_nama'] ?: '...........................................' }} )</div>
            <div>NIP. {{ $sppd['pejabat_tujuan_nip'] }}</div>
          </div>
        </td>
      </tr>

      <tr>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr><td style="width: 18px;">III.</td><td style="width: 82px;">Tiba di</td><td style="width: 8px;">:</td><td></td></tr>
            <tr><td></td><td>Pada tanggal</td><td>:</td><td></td></tr>
            <tr><td></td><td>Jabatan</td><td>:</td><td></td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 48px;"></div>
            <div>( ........................................... )</div>
            <div style="text-align: left; padding-left: 28px;">NIP.</div>
          </div>
        </td>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr><td style="width: 96px;">Berangkat dari</td><td style="width: 8px;">:</td><td></td></tr>
            <tr><td>Ke</td><td>:</td><td></td></tr>
            <tr><td>Pada tanggal</td><td>:</td><td></td></tr>
            <tr><td>Jabatan</td><td>:</td><td></td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 36px;"></div>
            <div>( ........................................... )</div>
            <div style="text-align: left; padding-left: 28px;">NIP.</div>
          </div>
        </td>
      </tr>

      <tr>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr><td style="width: 18px;">IV.</td><td style="width: 82px;">Tiba di</td><td style="width: 8px;">:</td><td></td></tr>
            <tr><td></td><td>Pada tanggal</td><td>:</td><td></td></tr>
            <tr><td></td><td>Jabatan</td><td>:</td><td></td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 48px;"></div>
            <div>( ........................................... )</div>
            <div style="text-align: left; padding-left: 28px;">NIP.</div>
          </div>
        </td>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr><td style="width: 96px;">Berangkat dari</td><td style="width: 8px;">:</td><td></td></tr>
            <tr><td>Ke</td><td>:</td><td></td></tr>
            <tr><td>Pada tanggal</td><td>:</td><td></td></tr>
            <tr><td>Jabatan</td><td>:</td><td></td></tr>
          </table>
          <div class="visum-sign">
            <div style="height: 36px;"></div>
            <div>( ........................................... )</div>
            <div style="text-align: left; padding-left: 28px;">NIP.</div>
          </div>
        </td>
      </tr>

      <tr>
        <td class="visum-cell">
          <table class="visum-inner">
            <tr>
              <td style="width: 18px;">V.</td>
              <td style="width: 92px;">Tiba kembali di<br><span style="font-size: 7.5pt;">(Tempat kedudukan)</span></td>
              <td style="width: 8px;">:</td>
              <td>{{ $sppd['tempat_berangkat'] }}</td>
            </tr>
            <tr><td></td><td>Pada tanggal</td><td>:</td><td>{{ $sppd['tanggal_kembali'] }}</td></tr>
          </table>
          <div class="visum-sign">
            <div style="margin-top: 8px;">Pejabat Pembuat Komitmen</div>
            <div style="height: 48px;"></div>
            <div class="bold underline">{{ $ppk['nama'] }}</div>
            <div>NIP. {{ $ppk['nip'] }}</div>
          </div>
        </td>
        <td class="visum-cell">
          <div style="font-size: 8.3pt; line-height: 1.38; text-align: justify;">
            Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
          </div>
          <div class="visum-sign">
            <div style="margin-top: 10px;">Pejabat Pembuat Komitmen</div>
            <div style="height: 48px;"></div>
            <div class="bold underline">{{ $ppk['nama'] }}</div>
            <div>NIP. {{ $ppk['nip'] }}</div>
          </div>
        </td>
      </tr>

      <tr>
        <td class="visum-cell" style="padding: 5px 9px;">VI. Catatan Lain-lain</td>
        <td class="visum-cell" style="padding: 5px 9px;">{{ $sppd['keterangan_lain'] }}</td>
      </tr>

      <tr>
        <td colspan="2" class="visum-cell" style="padding: 7px 9px;">
          <div>VII. PERHATIAN</div>
          <div style="margin-top: 3px; padding-left: 18px; text-align: justify; font-size: 8.3pt; line-height: 1.38;">
            PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan keuangan negara, apabila negara menderita rugi akibat kesalahan, kelalaian dan kealpaannya.
          </div>
        </td>
      </tr>
    </table>
  </div>
@endforeach

</body>
</html>
