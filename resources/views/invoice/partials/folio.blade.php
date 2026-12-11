@php
  $hk = $invoice['hotel_kode'];
  $hotel = $invoice['hotel'];
  $logos = $invoice['logos'] ?? [];
@endphp

{{-- =========================================================================
     1 & 3. HOTEL SANTIKA BLITAR & HOTEL SANTIKA GARUT
     ========================================================================= --}}
@if (in_array($hk, ['santika_blitar', 'santika_garut'], true))
  <div class="inv-font-sans" style="padding: 6mm 8mm 4mm 8mm;">
    <table style="margin-bottom: 14px;">
      <tr>
        <td style="width: 62%; padding-top: 22px;">
          <div style="font-size: 10pt; font-weight: bold;">
            No. : <span style="font-size: 12pt;">{{ $folio['invoice_no'] }}</span>
          </div>
          <div style="font-size: 10.5pt; font-weight: bold; margin-top: 2px; letter-spacing: 0.2px;">
            CHECKOUT FOLIO
          </div>
        </td>
        <td style="width: 38%; text-align: right;">
          @if (!empty($logos['main']))
            @if ($hk === 'santika_blitar')
              <img src="{{ $logos['main'] }}" alt="{{ $hotel['nama'] }}" style="width: 116px; height: 116px;">
            @else
              <img src="{{ $logos['main'] }}" alt="{{ $hotel['nama'] }}" style="width: 155px; height: auto; margin-top: 6px;">
            @endif
          @endif
        </td>
      </tr>
    </table>

    <table style="margin-bottom: 24px; font-size: 9.5pt;">
      <tr>
        <td style="width: 62%; line-height: 1.42;">
          <div>{{ $folio['title'] }}. {{ $folio['guest_name'] }}</div>
          @if (!empty($folio['secondary_guest']))
            <div>{{ $folio['secondary_title'] }}. {{ $folio['secondary_guest'] }}</div>
          @endif
          <div>Kementerian Pertanian</div>
          <div>Jakarta</div>
        </td>
        <td style="width: 38%;">
          <table style="font-size: 9.5pt;">
            <tr>
              <td style="width: 42%; font-weight: bold; padding: 1px 0;">Room</td>
              <td style="width: 6%; padding: 1px 0;">:</td>
              <td style="width: 52%; padding: 1px 0;">{{ $folio['room_no'] }}</td>
            </tr>
            <tr>
              <td style="font-weight: bold; padding: 1px 0;">Folio</td>
              <td style="padding: 1px 0;">:</td>
              <td style="padding: 1px 0;">{{ $folio['folio_no'] }}</td>
            </tr>
            <tr>
              <td style="font-weight: bold; padding: 1px 0;">Arrival</td>
              <td style="padding: 1px 0;">:</td>
              <td style="padding: 1px 0;">{{ $folio['arr_santika'] }}</td>
            </tr>
            <tr>
              <td style="font-weight: bold; padding: 1px 0;">Departure</td>
              <td style="padding: 1px 0;">:</td>
              <td style="padding: 1px 0;">{{ $folio['dep_santika'] }}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="font-size: 9.5pt;">
      <thead>
        <tr>
          <th style="width: 12%; border-top: 3px double #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left;">No.</th>
          <th style="width: 34%; border-top: 3px double #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left;">Date</th>
          <th style="width: 34%; border-top: 3px double #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left;">Description</th>
          <th style="width: 20%; border-top: 3px double #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: right;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="padding: 3px 4px;">{{ $n['no'] }}.</td>
            <td style="padding: 3px 4px;">{{ $n['date_santika'] }}</td>
            <td style="padding: 3px 4px;">Room Charge</td>
            <td style="padding: 3px 4px; text-align: right;">{{ number_format($n['rate'], 0, '.', ',') }}.</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="4" style="height: 185px;">&nbsp;</td>
        </tr>
      </tbody>
    </table>

    <table style="border-top: 1px solid #000; font-size: 9.5pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 60%;"></td>
        <td style="width: 20%; padding: 5px 4px; border-bottom: 1px solid #000;">Total</td>
        <td style="width: 20%; padding: 5px 4px; border-bottom: 1px solid #000; text-align: right; font-weight: bold;">
          {{ number_format($folio['total_amount'], 0, '.', ',') }}
        </td>
      </tr>
      <tr>
        <td></td>
        <td style="padding: 5px 4px;">Balance</td>
        <td style="padding: 5px 4px; text-align: right; font-weight: bold;">
          {{ number_format($folio['total_amount'], 0, '.', ',') }}
        </td>
      </tr>
      <tr>
        <td colspan="3" style="text-align: right; padding-top: 14px; font-size: 7.5pt; font-weight: bold; line-height: 1.4;">
          * All charges include tax and service<br>
          * All currency in Indonesia Rupiah
        </td>
      </tr>
    </table>

    <div class="inv-footer-bottom">
      <table style="font-size: 9pt; margin-bottom: 8px; margin-left: 16px; width: 65%;">
        <tr>
          <td style="width: 22%; padding: 1px 0;">PRINTED</td>
          <td style="width: 4%; padding: 1px 0;">:</td>
          <td style="width: 74%; padding: 1px 0;">{{ $folio['printed_santika'] }}</td>
        </tr>
        <tr>
          <td style="padding: 1px 0;">CHARGE TO</td>
          <td style="padding: 1px 0;">:</td>
          <td style="padding: 1px 0;"></td>
        </tr>
        <tr>
          <td style="padding: 1px 0;">CASHIER</td>
          <td style="padding: 1px 0;">:</td>
          <td style="padding: 1px 0;">{{ $folio['cashier'] }}</td>
        </tr>
      </table>

      <div style="border: 1px solid #000; padding: 8px 12px; position: relative; margin-bottom: 14px;">
        <table>
          <tr>
            <td style="width: 68%; font-size: 8.5pt; line-height: 1.45;">
              I AGREE THAT MY LIABILITY FOT THIS BILL IS NOT WAIVED AND AGREE TO<br>
              BE HELD PERSONALY LIABLE IN THE EVENT THAT THE INDICATED<br>
              PERSON COMPANY, OR ASSOCOATION FAILS TO PAY FOR ANY PART OR<br>
              THE FULL AMOUNT OF THESE CHARGES
            </td>
            <td style="width: 32%; vertical-align: bottom; text-align: center; padding-top: 26px; position: relative;">
              @if ($hk === 'santika_garut' && !empty($logos['stamp']))
                <img src="{{ $logos['stamp'] }}" alt="Stamp" style="width: 135px; height: auto; position: absolute; right: 24px; bottom: 14px;">
              @endif
              <div style="border-top: 1px solid #000; width: 86%; margin: 0 auto; padding-top: 3px; font-size: 9pt;">
                SIGNATURE
              </div>
            </td>
          </tr>
        </table>
      </div>

      <div style="text-align: center; color: #707070; font-size: 8.5pt; line-height: 1.45;">
        {{ $hotel['alamat'] }}. Telp: {{ $hotel['telepon'] }}<br>
        Email: {{ $hotel['email'] }}, <strong>{{ $hotel['website'] }}</strong>
      </div>
    </div>
  </div>

{{-- =========================================================================
     2. SWISS-BELINN MALANG
     ========================================================================= --}}
@elseif ($hk === 'swiss_belinn_malang')
  <div class="inv-font-arial" style="padding: 4mm 7mm; font-size: 8.2pt;">
    <div>
      @if (!empty($logos['main']))
        <img src="{{ $logos['main'] }}" alt="Swiss-Belinn Malang" style="height: 68px;">
      @endif
    </div>

    <div style="text-align: center; font-size: 16pt; font-weight: bold; margin: 4px 0 12px 0;">
      Guest Folio
    </div>

    <table style="margin-bottom: 8px; font-size: 8pt;">
      <tr>
        <td style="width: 55%;">
          <table>
            <tr>
              <td style="width: 26%; padding-bottom: 5px;">Nama<br><em>Name</em></td>
              <td style="width: 4%;">:</td>
              <td style="width: 70%;">{{ $folio['guest_name'] }} , {{ $folio['title'] }}</td>
            </tr>
            <tr>
              <td style="padding-bottom: 5px;">Pemesan<br><em>Contact</em></td>
              <td>:</td>
              <td>Kementerian Pertanian</td>
            </tr>
            <tr>
              <td style="padding-bottom: 5px;">Alamat<br><em>Address</em></td>
              <td>:</td>
              <td>Jl. Harsono RM. No.3 Ragunan<br>Gedung D lantai 2, Pasar Minggu</td>
            </tr>
            <tr>
              <td style="padding-bottom: 5px;">Kota/Negara<br><em>City/State</em></td>
              <td>:</td>
              <td>INA</td>
            </tr>
            <tr>
              <td>Kode Pos<br><em>Zip</em></td>
              <td>:</td>
              <td></td>
            </tr>
          </table>
        </td>
        <td style="width: 45%;">
          <table>
            <tr>
              <td style="width: 48%; padding-bottom: 5px;">Tanggal Kedatangan<br><em>Arrival Date</em></td>
              <td style="width: 4%;">:</td>
              <td style="width: 48%; text-align: right;">{{ $folio['arr_swiss'] }}</td>
            </tr>
            <tr>
              <td style="padding-bottom: 5px;">Tanggal Keberangkatan<br><em>Departure Date</em></td>
              <td>:</td>
              <td style="text-align: right;">{{ $folio['dep_swiss'] }}</td>
            </tr>
            <tr>
              <td style="padding-bottom: 5px;">Nomor Folio<br><em>Folio Number</em></td>
              <td>:</td>
              <td style="text-align: right;">{{ $folio['folio_no'] }}</td>
            </tr>
            <tr>
              <td style="padding-bottom: 5px;">Nomor Kamar<br><em>Room Number</em></td>
              <td>:</td>
              <td style="text-align: right;">{{ $folio['room_no'] }}</td>
            </tr>
            <tr>
              <td style="padding-bottom: 4px;">Harga Kamar<br><em>Room Rate</em></td>
              <td>:</td>
              <td></td>
            </tr>
            <tr>
              <td colspan="3" style="padding-top: 2px; text-align: center;">
                Print No: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; User ID : {{ $folio['cashier'] }}
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="font-size: 8pt;">
      <thead>
        <tr>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 2px; text-align: left; font-weight: normal;">
            Tanggal<br><em>Activity Date</em>
          </th>
          <th style="width: 21%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 2px; text-align: left; font-weight: normal;">
            Transaksi<br><em>Transaction</em>
          </th>
          <th style="width: 23%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 2px; text-align: left; font-weight: normal;">
            Keterangan<br><em>Description</em>
          </th>
          <th style="width: 16%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 2px;"></th>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 2px; text-align: right; font-weight: normal;">
            Debit<br><em>Charges</em>
          </th>
          <th style="width: 12%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 2px; text-align: right; font-weight: normal;">
            Kredit<br><em>Credits</em>
          </th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="padding: 3px 2px;">{{ $n['date_swiss'] }}</td>
            <td style="padding: 3px 2px;">Room Charge</td>
            <td style="padding: 3px 2px;">Room Charge</td>
            <td style="padding: 3px 2px;">Room # {{ $folio['room_no'] }}</td>
            <td style="padding: 3px 2px; text-align: right;">{{ number_format($n['rate'], 0, ',', '.') }}</td>
            <td style="padding: 3px 2px;"></td>
          </tr>
        @endforeach
        <tr>
          <td colspan="6" style="height: 205px;">&nbsp;</td>
        </tr>
      </tbody>
    </table>

    <div style="font-size: 7.8pt; line-height: 1.45; margin-bottom: 4px;">
      Nikmati diskon 20-35% untuk kamar dan F&amp;B dengan menjadi anggota SBEC!<br>
      Tanyakan kepada tim hotel kami!<br>
      Enjoy 20-35% OFF rooms and F&amp;B by joining SBEC! Ask our hotel team!
    </div>

    <div class="inv-footer-bottom-tight">
      <div style="border-top: 3.5px solid #000; padding-top: 3px; margin-bottom: 10px;">
        <table>
          <tr>
            <td style="width: 58%;">
              <div style="font-size: 7.8pt; margin-bottom: 4px;">Page 1 of 1</div>
              <div style="border: 1px solid #000; padding: 5px 7px; font-size: 7.3pt; line-height: 1.32;">
                <div style="font-style: italic; margin-bottom: 4px;">
                  Saya menyetujui kewajiban saya atas tagihan ini dan bertanggung jawab secara pribadi dan penuh dalam hal orang, perusahaan atau asosiasi yang menangani reservasi ini tidak membayar sebagian atau semua tagihan ini.
                </div>
                <div>
                  I agree that my liability for this bill is not waived and agree to be held personally liable if the indicated person, companny or association fails to pay for any part on the full amount of these charges.
                </div>
              </div>
            </td>
            <td style="width: 10%;"></td>
            <td style="width: 32%;">
              <table style="margin-bottom: 34px;">
                <tr>
                  <td style="width: 35%; font-size: 7.8pt;">Saldo<br><em>Balance</em></td>
                  <td style="width: 65%; border-bottom: 1.5px solid #000; text-align: right; font-size: 9.5pt; font-weight: bold; vertical-align: middle;">
                    {{ number_format($folio['total_amount'], 2, ',', '.') }}
                  </td>
                </tr>
              </table>
              <table>
                <tr>
                  <td style="width: 42%; font-size: 7.6pt;">Tanda Tangan<br><em>Signature</em></td>
                  <td style="width: 58%; border-bottom: 1.5px solid #000;">&nbsp;</td>
                </tr>
              </table>
            </td>
          </tr>
        </table>
      </div>

      <div style="text-align: center; font-size: 7.4pt; line-height: 1.35;">
        Jl. Veteran No.8A, Penanggungan, Kec. Klojen, Kota<br>
        Malang, Jawa Timur, Indonesia<br>
        Tel: (62-341) 323 888 MP: <u>+62341550368</u><br>
        E-mail: <u>{{ $hotel['email'] }}</u><br>
        <span style="color: #0033cc;"><u>{{ $hotel['website'] }}</u></span>
        @if (!empty($logos['footer']))
          <div style="margin-top: 6px;">
            <img src="{{ $logos['footer'] }}" alt="Swiss-Belhotel International" style="height: 22px;">
          </div>
        @endif
      </div>
    </div>
  </div>

{{-- =========================================================================
     4. ASTON PEKALONGAN SYARIAH HOTEL & CONFERENCE CENTER
     ========================================================================= --}}
@elseif ($hk === 'aston_pekalongan')
  <div class="inv-font-arial" style="padding: 6mm 6mm; font-size: 9pt;">
    <table style="margin-bottom: 28px;">
      <tr>
        <td style="width: 60%;">
          @if (!empty($logos['main']))
            <div style="margin-bottom: 10px; padding-left: 8px;">
              <img src="{{ $logos['main'] }}" alt="ASTON Pekalongan" style="height: 56px;">
            </div>
          @endif
          <div style="font-size: 8pt; line-height: 1.32;">
            Jl. Imam Bonjol No.53, Pabean, Kec.<br>
            Pekalongan Utara, Kota Pekalongan, Jawa<br>
            Tengah 51146<br>
            t: +62 285 443 9999<br>
            e: <u>pekalonganinfo@astonhotelsinternational.com</u>
          </div>
        </td>
        <td style="width: 40%; padding-top: 12px;">
          <div style="font-size: 13pt; font-weight: bold; margin-bottom: 6px;">INVOICE</div>
          <table style="font-size: 8.8pt;">
            <tr><td style="width: 44%; padding: 1.5px 0;">Invoice No.</td><td style="width: 6%;">:</td><td>{{ $folio['invoice_no'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Type</td><td>:</td><td>Summary</td></tr>
            <tr><td style="padding: 1.5px 0;">Invoice Date</td><td>:</td><td>{{ $folio['arr_slash4'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Printed At</td><td>:</td><td>{{ $folio['dep_slash4'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Printed By</td><td>:</td><td>{{ $folio['cashier'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Res Code</td><td>:</td><td>{{ $folio['res_code'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Page Of</td><td>:</td><td>1 / 1</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="border-bottom: 1px solid #000; margin-bottom: 10px;">
      <tr>
        <td style="font-size: 10pt; font-weight: bold; padding-bottom: 12px;">{{ $folio['guest_name'] }}</td>
        <td style="font-size: 10pt; font-weight: bold; text-align: right; padding-bottom: 12px;">., KEMENTAN</td>
      </tr>
    </table>

    <table style="margin-bottom: 14px; font-size: 9pt;">
      <tr>
        <td style="width: 20%; padding: 1.5px 0;">Room Number</td>
        <td style="width: 35%; padding: 1.5px 0;">: {{ $folio['room_no'] }}</td>
        <td style="width: 22%; padding: 1.5px 0;">Arrival Date</td>
        <td style="width: 5%; padding: 1.5px 0;">:</td>
        <td style="width: 18%; padding: 1.5px 0; text-align: right;">{{ $folio['arr_slash4'] }}</td>
      </tr>
      <tr>
        <td style="padding: 1.5px 0;">Adults/Child</td>
        <td style="padding: 1.5px 0;">: -guest</td>
        <td style="padding: 1.5px 0;">Departure Date</td>
        <td style="padding: 1.5px 0;">:</td>
        <td style="padding: 1.5px 0; text-align: right;">{{ $folio['dep_slash4'] }}</td>
      </tr>
    </table>

    <table class="tbl-grid" style="font-size: 8pt; margin-bottom: 18px;">
      <thead>
        <tr>
          <th style="width: 12%; text-align: center; font-weight: normal;">Date</th>
          <th style="width: 58%; text-align: center; font-weight: normal;">Description/Voucher</th>
          <th style="width: 30%; text-align: center; font-weight: normal;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="text-align: center;">{{ $n['date_slash4'] }}</td>
            <td>ROOM CHARGE</td>
            <td style="text-align: center;">{{ number_format($n['rate'], 0, ',', '.') }}.00</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="2" style="text-align: right; padding-right: 6px;">Balance</td>
          <td style="text-align: center;">{{ number_format($folio['total_amount'], 0, ',', '.') }}.00</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom-tight">
      <div style="font-size: 7.6pt; font-weight: bold; font-style: italic; line-height: 1.35; width: 72%; margin-bottom: 24px;">
        I acknowledge that I am personally responsible for the payment of the charges outlined above.<br>
        If the person, company, or association I have identified as responsible for payment fails to do so,<br>
        I understand that my responsibility for payment is joint and several with the aforementioned party.
      </div>

      <table>
        <tr>
          <td style="width: 68%;"></td>
          <td style="width: 32%;">
            <div style="font-weight: bold; font-size: 9.5pt; margin-bottom: 58px;">Signature</div>
            <div style="border-bottom: 1px solid #000;">&nbsp;</div>
          </td>
        </tr>
      </table>

      <div style="border: 1px dashed #000; padding: 10px 14px; text-align: center; font-size: 7.8pt; margin-top: 18px; line-height: 1.4;">
        Please check to ensure you have not left any valuables in the safe and kindly return your key cards.<br>
        Thank you for choosing to stay with us.
      </div>
    </div>
  </div>

{{-- =========================================================================
     5. THE ALANA HOTEL & CONFERENCE CENTER - SENTUL CITY
     ========================================================================= --}}
@elseif ($hk === 'the_alana_sentul')
  <div class="inv-font-arial" style="padding: 5mm 6mm; font-size: 8.8pt;">
    <table style="margin-bottom: 24px;">
      <tr>
        <td style="width: 60%;">
          @if (!empty($logos['main']))
            <div style="margin-bottom: 36px;">
              <img src="{{ $logos['main'] }}" alt="The Alana Sentul" style="height: 48px;">
            </div>
          @endif
          <div style="font-size: 7.8pt; line-height: 1.4;">
            Jl. Ir.H.Juanda No 76 Sentul City, Bogor 16810 , INDONESIA<br>
            <u>sentulinfo@alanahotels.com</u>
          </div>
        </td>
        <td style="width: 40%;">
          <div style="font-size: 13pt; letter-spacing: 0.3px; margin-bottom: 4px;">PROFORMA INVOICE</div>
          <table style="font-size: 8pt;">
            <tr><td style="width: 45%; padding: 1.5px 0;">Proforma No.</td><td style="width: 5%;">:</td><td>{{ $folio['invoice_no'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Type</td><td>:</td><td>Summary</td></tr>
            <tr><td style="padding: 1.5px 0;">Proforma Date</td><td>:</td><td>{{ $folio['arr_eng_space'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Printed At</td><td>:</td><td>{{ $folio['printed_alana'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Printed By</td><td>:</td><td>{{ $folio['cashier'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Reservation Code</td><td>:</td><td>{{ $folio['res_code'] }}</td></tr>
            <tr><td style="padding: 1.5px 0;">Page Of</td><td>:</td><td>1 / 1</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="border-bottom: 1px dashed #000; margin-bottom: 6px;">
      <tr>
        <td style="width: 58%; font-weight: bold; font-size: 9.2pt; padding-bottom: 20px;">{{ $folio['guest_name'] }}</td>
        <td style="width: 42%; font-weight: bold; font-size: 9.2pt; padding-bottom: 20px;">KEMENTERIAN PERTANIAN RI</td>
      </tr>
    </table>

    <div style="font-size: 8.5pt; line-height: 1.38; margin-bottom: 12px;">
      Dear Sir/Madam,<br>
      Thank you for choosing The Alana Hotel Sentul - please find enclosed the following invoice:
    </div>

    <table class="tbl-grid" style="font-size: 8pt; margin-bottom: 18px;">
      <thead>
        <tr>
          <th style="width: 15%; text-align: left;">Arrival</th>
          <th style="width: 15%; text-align: left;">Departure</th>
          <th style="width: 28%; text-align: left;">Guest Name</th>
          <th style="width: 10%; text-align: center;">Night</th>
          <th style="width: 11%; text-align: left;">Room No</th>
          <th style="width: 21%; text-align: right;">Amount (Rp)</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['guest_rows'] as $gr)
          <tr>
            <td>{{ $gr['arrival'] }}</td>
            <td>{{ $gr['departure'] }}</td>
            <td>{{ $gr['guest_name'] }}</td>
            <td style="text-align: center;">{{ $gr['nights'] }}</td>
            <td>{{ $gr['room_no'] }}</td>
            <td style="text-align: right;">{{ number_format($gr['amount'], 2, '.', ',') }}</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="5" style="font-weight: bold;">TOTAL CHARGES (Rp):</td>
          <td style="text-align: right; font-weight: bold;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        </tr>
        <tr>
          <td colspan="5" style="font-weight: bold;">Remaining to Pay (Rp):</td>
          <td style="text-align: right; font-weight: bold;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom-tight">
      <div style="font-size: 7.5pt; font-weight: bold; font-style: italic; line-height: 1.32; width: 56%;">
        Our BANK ACCOUNT a/n<br>
        SARASWANTI GRAHA INDAH<br>
        BANK MANDIRI<br>
        IDR Acc &nbsp;&nbsp;: 142.003.081.881.8<br><br>
        I acknowledge that I am personally responsible for the payment of the charges outlined above.<br>
        If the person, company, or association I have identified as responsible for payment fails to do so,<br>
        I understand that my responsibility for payment is joint and several with the aforementioned party.
      </div>

      <table style="margin-top: 12px;">
        <tr>
          <td style="width: 60%;"></td>
          <td style="width: 40%;">
            <div style="font-weight: bold; font-size: 9pt; border-bottom: 1px solid #000; padding-bottom: 4px;">Signature</div>
          </td>
        </tr>
      </table>

      <div style="border: 1px dashed #000; padding: 9px 14px; text-align: center; font-size: 7.6pt; margin-top: 16px; line-height: 1.4;">
        Please check to ensure you have not left any valuables in the safe and kindly return your key cards.<br>
        Thank you for choosing to stay with us.
      </div>
    </div>
  </div>

{{-- =========================================================================
     6. PRIMEBIZ TEGAL
     ========================================================================= --}}
@elseif ($hk === 'primebiz_tegal')
  <div class="inv-font-sans" style="padding: 8mm 8mm; font-size: 9.5pt;">
    @if (!empty($logos['main']))
      <div style="margin-bottom: 6px;">
        <img src="{{ $logos['main'] }}" alt="PrimeBiz Tegal" style="height: 82px;">
      </div>
    @endif

    <div style="color: #16757D; font-weight: bold; font-size: 9pt; line-height: 1.5; margin-bottom: 6px;">
      Alamat: Jl. Mayjend Sutoyo No.25, Pekauman, Kec. Tegal Barat,<br>
      Kota Tegal, Jawa Tengah 52113<br>
      Telepon: (0283) 323222
    </div>

    <div style="text-align: right; color: #1A7780; font-size: 28pt; letter-spacing: 1px; font-family: 'Trebuchet MS', Calibri, Arial, sans-serif; margin-bottom: 24px;">
      INVOICE
    </div>

    <div style="font-weight: bold; font-size: 9.2pt; line-height: 1.55; margin-bottom: 22px;">
      Guest Name: {{ $folio['title'] }}. {{ $folio['guest_name'] }}<br>
      Date: {{ $folio['dep_indo_full'] }}<br>
      Room Number : {{ $folio['room_no'] }}
    </div>

    <div style="position: relative;">
      @if (!empty($logos['stamp']))
        <img src="{{ $logos['stamp'] }}" alt="Payment Received" style="width: 240px; height: auto; position: absolute; right: 6px; top: 8px;">
      @endif

      <table style="font-size: 9.2pt;">
        <thead>
          <tr>
            <th style="width: 34%; color: #16757D; font-weight: bold; padding: 6px 8px 18px 18px; text-align: left;">DESCRIPTION</th>
            <th style="width: 24%; color: #16757D; font-weight: bold; padding: 6px 8px 18px 8px; text-align: center;">DATE</th>
            <th style="width: 20%; color: #16757D; font-weight: bold; padding: 6px 8px 18px 8px; text-align: center;">RATE</th>
            <th style="width: 22%; color: #16757D; font-weight: bold; padding: 6px 14px 18px 8px; text-align: right;">AMOUNT</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($folio['nights'] as $n)
            <tr>
              <td style="padding: 14px 8px 18px 46px;">{{ $folio['room_type'] ?: 'Deluxe' }}</td>
              <td style="padding: 14px 8px 18px 8px; text-align: center;">{{ $n['date_dash_num'] }}</td>
              <td style="padding: 14px 8px 18px 8px; text-align: center;">{{ number_format($n['rate'], 0, '.', ',') }},-</td>
              <td style="padding: 14px 18px 18px 8px; text-align: right;">{{ number_format($n['rate'], 0, '.', ',') }},-</td>
            </tr>
          @endforeach
          <tr>
            <td colspan="4" style="border-bottom: 1.2px solid #000; height: 22px;">&nbsp;</td>
          </tr>
          <tr>
            <td colspan="2"></td>
            <td style="padding: 10px 8px; text-align: center; font-weight: bold;">TOTAL</td>
            <td style="padding: 10px 18px; text-align: right; font-weight: bold;">{{ number_format($folio['total_amount'], 0, '.', ',') }},-</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

{{-- =========================================================================
     7. ALHAMBRA HOTEL & CONVENTION (TASIKMALAYA)
     ========================================================================= --}}
@elseif ($hk === 'alhambra_tasikmalaya')
  <div class="inv-font-serif" style="padding: 6mm 5mm; font-size: 10pt;">
    @if (!empty($logos['main']))
      <div style="margin-bottom: 8px;">
        <img src="{{ $logos['main'] }}" alt="Alhambra Hotel & Convention" style="height: 64px;">
      </div>
    @endif

    <table style="margin-bottom: 4px;">
      <tr>
        <td style="width: 50%; vertical-align: bottom; font-size: 10.2pt;">
          {{ $folio['guest_name'] }}
        </td>
        <td style="width: 50%; text-align: right;">
          <div style="font-size: 14.5pt; font-weight: bold;">Guest Folio</div>
          <div style="font-size: 10.5pt;">ALHAMBRA HOTEL &amp; CONVENTION</div>
        </td>
      </tr>
    </table>

    <div style="font-size: 9.6pt; line-height: 1.34; margin-bottom: 6px;">
      Room Number : {{ $folio['room_no'] }}<br>
      Guest Name : {{ $folio['guest_name'] }}<br>
      Adults/Child : {{ $folio['adults'] }}/0<br>
      Arrival Date : {{ $folio['arr_slash2'] }}<br>
      Departure Date : {{ $folio['dep_slash2'] }}<br>
      Payment : Cash Basis<br>
      Bill No : {{ $folio['invoice_no'] }}
    </div>

    <table class="tbl-grid-gray" style="font-size: 9.6pt;">
      <thead>
        <tr>
          <th style="width: 20%; text-align: center; font-weight: normal;">Date</th>
          <th style="width: 31%; text-align: center; font-weight: normal;">Description</th>
          <th style="width: 13%; text-align: center; font-weight: normal;">Qt</th>
          <th style="width: 16%; text-align: center; font-weight: normal;">RmNo</th>
          <th style="width: 20%; text-align: center; font-weight: normal;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="text-align: center;">{{ $n['date_slash2'] }}</td>
            <td>ROOM CHARGE</td>
            <td style="text-align: center;">1</td>
            <td style="text-align: center;">{{ $folio['room_no'] }}</td>
            <td style="text-align: right;">{{ number_format($n['rate'], 2, ',', '.') }}</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="4" style="border-left: none; text-align: right; font-weight: bold; padding-right: 6px;">Balance</td>
          <td style="border-right: none; text-align: right;">{{ number_format($folio['total_amount'], 2, ',', '.') }}</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom-tight">
      <table>
        <tr>
          <td style="width: 65%; padding-top: 16px; font-family: Arial, sans-serif; font-size: 7.8pt;">
            Printed by: {{ $folio['cashier'] }} - {{ $folio['printed_alhambra'] }}
          </td>
          <td style="width: 35%; text-align: right; font-family: Arial, sans-serif; font-size: 8pt; position: relative;">
            @if (!empty($logos['watermark']))
              <img src="{{ $logos['watermark'] }}" alt="" style="width: 44px; position: absolute; right: 48px; top: -12px;">
            @endif
            Signature______________________
          </td>
        </tr>
      </table>
    </div>
  </div>

{{-- =========================================================================
     8. DIARA HOTEL CILEUNGSI
     ========================================================================= --}}
@elseif ($hk === 'diara_cileungsi')
  <div class="inv-font-serif" style="padding: 4mm 6mm; font-size: 9pt;">
    <table style="margin-bottom: 6px;">
      <tr>
        <td style="width: 60%; padding-left: 22px; padding-top: 4px;">
          @if (!empty($logos['main']))
            <img src="{{ $logos['main'] }}" alt="Diara Hotel Cileungsi" style="height: 60px;">
          @endif
        </td>
        <td style="width: 40%; font-family: 'Arial Narrow', Arial, sans-serif; font-size: 7.6pt; font-weight: bold; line-height: 1.32;">
          Perumahan Metland Transyogi, Ruko Eboni XIB,<br>
          Jl. Kota Taman Metropolitan, Cileungsi Kidul,<br>
          Kec. Cileungsi, Kabupaten Bogor, Jawa Barat<br>
          16820<br>
          PHONE : 021 8047 4747<br>
          WA : 0878 8880 5854<br>
          EMAIL : reservation.dhc@gmail.com
        </td>
      </tr>
    </table>

    <div style="text-align: center; font-family: Arial, Helvetica, sans-serif; font-size: 13.5pt; font-weight: bold; letter-spacing: 0.4px; margin-bottom: 12px;">
      GUEST BILLING
    </div>

    <table style="margin-bottom: 6px;">
      <tr>
        <td style="width: 49%; border: 1px solid #000;">
          <div style="border-bottom: 1px solid #000; padding: 3px 6px; font-size: 9pt;">
            Guest's Name &amp; Company
          </div>
          <div style="padding: 6px 6px 26px 6px; font-size: 8.6pt; line-height: 1.38;">
            {{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}<br>
            KEMENTERIAN PERTANIAN<br>
            JL. HARSONO RM NO. 3 RAGUNAN, PASAR MINGGU<br>
            DKI Jakarta, Indonesia
          </div>
        </td>
        <td style="width: 8%;"></td>
        <td style="width: 43%;">
          <table style="font-size: 8.2pt; border-top: 1px solid #000;">
            <tr><td colspan="2" style="border-bottom: 1px solid #000; height: 18px;">&nbsp;</td></tr>
            <tr><td style="width: 50%; border-bottom: 1px solid #000; padding: 2px 3px;">ROOM NO.</td><td style="border-bottom: 1px solid #000; padding: 2px 3px;">{{ $folio['room_no'] }}</td></tr>
            <tr><td style="border-bottom: 1px solid #000; padding: 2px 3px;">NO OF GUEST</td><td style="border-bottom: 1px solid #000; padding: 2px 3px;">{{ $folio['adults'] }}</td></tr>
            <tr><td style="border-bottom: 1px solid #000; padding: 2px 3px;">ARRIVAL</td><td style="border-bottom: 1px solid #000; padding: 2px 3px;">{{ $folio['arr_eng_short'] }}</td></tr>
            <tr><td style="border-bottom: 1px solid #000; padding: 2px 3px;">DEPARTURE</td><td style="border-bottom: 1px solid #000; padding: 2px 3px;">{{ $folio['dep_eng_short'] }}</td></tr>
            <tr><td style="border-bottom: 1px solid #000; padding: 2px 3px;">INVOICE NO.</td><td style="border-bottom: 1px solid #000; padding: 2px 3px;">{{ $folio['invoice_no'] }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="font-size: 9pt; margin-bottom: 3px;">Room Charges</div>
    <table style="font-size: 8.5pt; margin-bottom: 8px;">
      <thead>
        <tr>
          <th style="border-top: 1px solid #000; border-bottom: 1px solid #000; border-left: 1px solid #000; padding: 3px 5px; text-align: left; font-weight: normal;">Arrival - Departure</th>
          <th style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 5px; text-align: left; font-weight: normal;">Room Type</th>
          <th style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 5px; text-align: left; font-weight: normal;">Room No.</th>
          <th style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 5px; text-align: left; font-weight: normal;">Duration</th>
          <th style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 5px; text-align: right; font-weight: normal;">Room Rate</th>
          <th style="border-top: 1px solid #000; border-bottom: 1px solid #000; border-right: 1px solid #000; padding: 3px 5px; text-align: right; font-weight: normal;">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="border-bottom: 1px solid #000; padding: 5px;">{{ $folio['arr_eng_short'] }} - {{ $folio['dep_eng_short'] }}</td>
          <td style="border-bottom: 1px solid #000; padding: 5px;">{{ $folio['room_type'] ?: 'Executive Suite' }}</td>
          <td style="border-bottom: 1px solid #000; padding: 5px;">{{ $folio['room_no'] }}</td>
          <td style="border-bottom: 1px solid #000; padding: 5px;">{{ $folio['nights_count'] }} Night(s)</td>
          <td style="border-bottom: 1px solid #000; padding: 5px; text-align: right;">{{ number_format($folio['rate'], 0, '.', ',') }}</td>
          <td style="border-bottom: 1px solid #000; padding: 5px; text-align: right;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td>
        </tr>
        <tr>
          <td colspan="3" style="padding: 4px 12px; text-align: right;">Total #</td>
          <td style="padding: 4px 5px;">{{ $folio['nights_count'] }} Night(s)</td>
          <td></td>
          <td style="padding: 4px 5px; text-align: right;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div style="font-size: 9pt; margin-bottom: 3px;">Payments</div>
    <table style="font-size: 8.5pt; margin-bottom: 12px;">
      <thead>
        <tr>
          <th style="width: 11%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left; font-weight: normal;">Date</th>
          <th style="width: 20%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left; font-weight: normal;">Payment Method</th>
          <th style="width: 52%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left; font-weight: normal;">Reference</th>
          <th style="width: 17%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right; font-weight: normal;">Amount</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="border-bottom: 1px solid #000; padding: 5px 4px;">{{ $folio['arr_eng_short'] }}</td>
          <td style="border-bottom: 1px solid #000; padding: 5px 4px;">BCA</td>
          <td style="border-bottom: 1px solid #000; padding: 5px 4px;">{{ $folio['reference_no'] }}</td>
          <td style="border-bottom: 1px solid #000; padding: 5px 4px; text-align: right;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <table style="font-size: 9pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 50%;"></td>
        <td style="width: 26%; padding: 2px 0;">Total Transaction</td>
        <td style="width: 3%;">:</td>
        <td style="width: 21%; text-align: right;">Rp {{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
      </tr>
      <tr>
        <td></td>
        <td style="padding: 2px 0;">Total Payment</td>
        <td>:</td>
        <td style="text-align: right;">Rp {{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
      </tr>
      <tr>
        <td></td>
        <td style="padding: 2px 0;">Remaining Amount</td>
        <td>:</td>
        <td style="text-align: right;">Rp 0.00</td>
      </tr>
    </table>

    <div class="inv-footer-bottom-tight">
      <div style="border: 1px solid #555; border-radius: 8px; padding: 6px 12px 10px 12px; margin-bottom: 6px;">
        <table>
          <tr>
            <td style="width: 24%;"></td>
            <td style="width: 48%; text-align: center; font-size: 7.8pt; line-height: 1.32;">
              I agree that any liability for this bill not waived and I agree to<br>
              be held personally liable in the event that indicated person,<br>
              company or association fails to pay for any part of the full
            </td>
            <td style="width: 28%; vertical-align: bottom; text-align: center; padding-top: 28px;">
              <div style="border-top: 1px solid #000; font-size: 7.5pt; padding-top: 2px;">
                GUEST SIGNATURE
              </div>
            </td>
          </tr>
        </table>
      </div>

      <div style="font-size: 8.5pt;">
        Printed By {{ $folio['cashier'] }} at {{ $folio['printed_diara'] }}
      </div>
    </div>
  </div>

{{-- =========================================================================
     9. HORISON PALMA PANGANDARAN
     ========================================================================= --}}
@elseif ($hk === 'horison_pangandaran')
  <div class="inv-font-sans" style="padding: 5mm 7mm; font-size: 9.5pt;">
    @if (!empty($logos['main']))
      <div style="margin-bottom: 4px;">
        <img src="{{ $logos['main'] }}" alt="Horison Palma Pangandaran" style="height: 48px;">
      </div>
    @endif

    <table style="border-bottom: 1px solid #000; padding-bottom: 6px; margin-bottom: 4px;">
      <tr>
        <td style="width: 65%; padding-bottom: 8px;">
          <div style="font-size: 11pt; font-weight: bold;">HORISON PALMA PANGANDARAN</div>
          <div style="font-size: 8.8pt; line-height: 1.35;">
            Jl. Pantai Barat No.91, Pangandaran, Kec. Pangandaran, Kab.<br>
            Pangandaran, Jawa Barat 46596<br>
            Tlp. 08118632020 / 0265630123
          </div>
        </td>
        <td style="width: 35%; text-align: right; vertical-align: bottom; padding-bottom: 10px;">
          <div style="font-size: 18pt; font-weight: bold;">Guest Invoice</div>
        </td>
      </tr>
    </table>

    <table style="margin-bottom: 16px; font-size: 9.2pt;">
      <tr>
        <td style="width: 62%; font-weight: bold;">
          <div style="margin-bottom: 8px;">{{ strtoupper($folio['title']) }}. {{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
          <div>Guest Name &nbsp;&nbsp;&nbsp;&nbsp;: &nbsp;{{ strtoupper($folio['title']) }}. , {{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
        </td>
        <td style="width: 38%;">
          <table style="font-size: 8.8pt;">
            <tr><td style="width: 42%; padding: 1px 0;">Room No</td><td style="width: 6%;">:</td><td>{{ $folio['room_no'] }}</td></tr>
            <tr><td style="padding: 1px 0;">Adult</td><td>:</td><td>{{ $folio['adults'] }}</td></tr>
            <tr><td style="padding: 1px 0;">Arrival</td><td>:</td><td>{{ $folio['arr_slash2'] }}</td></tr>
            <tr><td style="padding: 1px 0;">Departure</td><td>:</td><td>{{ $folio['dep_slash2'] }}</td></tr>
            <tr><td style="padding: 1px 0;">Bill No</td><td>:</td><td>{{ $folio['invoice_no'] }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="font-size: 9.2pt; margin-bottom: 18px;">
      <thead>
        <tr>
          <th style="width: 16%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Date</th>
          <th style="width: 36%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Description/Voucher</th>
          <th style="width: 14%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Qty</th>
          <th style="width: 14%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">RmNo</th>
          <th style="width: 20%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">{{ $n['date_slash2'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; padding-left: 34px;">ROOM CHARGE</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">1</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">{{ $folio['room_no'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: right;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="4" style="padding: 4px 12px; text-align: right; font-weight: bold;">Balance</td>
          <td style="padding: 4px; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom">
      <div style="font-size: 8pt; font-style: italic; line-height: 1.42; margin-bottom: 6px;">
        I agree to remain personally liable for the payment of the account if the corporation<br>
        or other third party billed fails to pay part or all of these charges.<br>
        My signature is authorization for Horison Palma Pangandaran to use credit card<br>
        imprinted for the payment of these charges.
      </div>

      <div style="font-size: 7pt; font-style: italic; line-height: 1.35; margin-bottom: 20px;">
        Printed by : {{ $folio['cashier'] }}<br>
        Date : {{ $folio['printed_horison'] }}
      </div>

      <div style="text-align: right; font-size: 9.5pt; font-weight: bold; font-style: italic; margin-bottom: 16px;">
        Guest Signature_____________________
      </div>

      <div style="border: 1px solid #000; width: 68%; margin: 0 auto 18px auto; padding: 3px 10px; text-align: center; font-size: 7.6pt; line-height: 1.35;">
        Please check that you have not left any valuables in the in-room personal safe.<br>
        Thank You for choosing to stay with Us and we wish you pleasant onward journey
      </div>

      <div style="text-align: center; color: #777; font-size: 8pt;">Page 1</div>
    </div>
  </div>

{{-- =========================================================================
     10. METLAND SMARA HOTEL KERTAJATI
     ========================================================================= --}}
@elseif ($hk === 'metland_kertajati')
  <div class="inv-font-arial" style="padding: 4mm 5mm; font-size: 9pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 8px;">
        <img src="{{ $logos['main'] }}" alt="Metland Smara Kertajati" style="height: 50px;">
      </div>
    @endif

    <div style="text-align: center; font-size: 7.4pt; line-height: 1.45; margin-bottom: 14px;">
      Jl. Kertajati - Kadipaten , Kabupaten Majalengka, Jawa Barat 45457 - Indonesia, P : +62 233 888 9100<br>
      Website : metlandsmarakertajati.com, E-Mail : reservation@metlandsmarakertajati.com
    </div>

    <table style="border-top: 1px solid #000; padding-top: 6px; margin-bottom: 6px; font-size: 8.6pt;">
      <tr>
        <td style="width: 45%; padding-top: 6px; line-height: 1.7;">
          <div>{{ strtoupper($folio['title']) }}., {{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
          <div>KEMENTERIAN PERTANIAN</div>
        </td>
        <td style="width: 30%; padding-top: 4px;">
          <table style="font-size: 8pt;">
            <tr><td style="width: 48%; font-weight: bold; padding: 2px 0;">ARRIVAL</td><td style="width: 6%;">:</td><td>{{ $folio['arr_slash2'] }}</td></tr>
            <tr><td style="font-weight: bold; padding: 2px 0;">DEPARTURE</td><td>:</td><td>{{ $folio['dep_slash2'] }}</td></tr>
            <tr><td style="font-weight: bold; padding: 2px 0;">RATE</td><td>:</td><td></td></tr>
            <tr><td style="font-weight: bold; padding: 2px 0;">BILL NO</td><td>:</td><td>{{ $folio['invoice_no'] }}</td></tr>
          </table>
        </td>
        <td style="width: 25%; text-align: center; padding-top: 6px; font-size: 9.8pt; line-height: 1.28;">
          <strong>Thank you<br>For staying<br>with us</strong><br>
          Please come again
        </td>
      </tr>
    </table>

    <table style="font-size: 8.6pt; margin-bottom: 18px;">
      <thead>
        <tr>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left;">DATE</th>
          <th style="width: 34%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left;">DESCRIPTION</th>
          <th style="width: 16%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">VOUCHER NO</th>
          <th style="width: 16%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">ROOM NO</th>
          <th style="width: 20%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">AMAOUNT</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="border-bottom: 1px solid #000; padding: 4px;">{{ $n['date_slash2'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 4px;">ROOM CHARGE</td>
            <td style="border-bottom: 1px solid #000; padding: 4px;"></td>
            <td style="border-bottom: 1px solid #000; padding: 4px; text-align: center;">{{ $folio['room_no'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 4px; text-align: center;">{{ number_format($n['rate'], 0, '.', ',') }}</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="3"></td>
          <td style="padding: 4px; text-align: center; font-weight: bold;">Balance</td>
          <td style="padding: 4px; text-align: center; font-weight: bold;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom-tight">
      <table style="border: 1px solid #000; margin-bottom: 14px;">
        <tr>
          <td style="width: 50%; border-right: 1px solid #000; padding: 12px 8px; font-size: 8.2pt; line-height: 1.32;">
            I AGREE THAT MY LIABILITY FOR THIS BILL IS NOT WAIVED AND AGREE TO BE HELD PERSONALLY LIABLE IN THE EVENT THAT THE INDICATED PERSON, COMPANY OR ASSOCIATION FAILS TO PAY FOR ANT PART ON THE FULL AMOUNT OF THESE CHARGES
          </td>
          <td style="width: 50%; vertical-align: bottom; padding: 12px 8px; font-size: 8.2pt;">
            SIGNATURE : ___________________________
          </td>
        </tr>
      </table>

      <div style="font-size: 7.6pt; font-style: italic; line-height: 1.35;">
        Printed by : {{ $folio['cashier'] }}<br>
        date :{{ $folio['printed_metland'] }}
      </div>
    </div>
  </div>

{{-- =========================================================================
     11. THE SAFIN HOTEL PATI
     ========================================================================= --}}
@elseif ($hk === 'safin_pati')
  <div class="inv-font-sans" style="padding: 4mm 10mm; font-size: 9.2pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 14px;">
        <img src="{{ $logos['main'] }}" alt="The Safin Hotel Pati" style="height: 88px;">
      </div>
    @endif

    <div style="text-align: center; font-family: Georgia, 'Times New Roman', serif; font-size: 13pt; font-weight: bold; letter-spacing: 0.5px; margin-bottom: 14px;">
      GUEST FOLIO
    </div>

    <div style="font-size: 8.8pt; line-height: 1.45; margin-bottom: 24px;">
      Jl. Diponegoro No.229, Kaborongan, Pati Lor, Kec. Pati, Kabupaten Pati<br>
      Jawa Tengah 59111<br>
      P: (295) 4101 888<br>
      <u>safinhotelpati.com</u>
    </div>

    <table style="border-bottom: 1px solid #000; font-size: 9.2pt; margin-bottom: 3px;">
      <tr>
        <td style="padding-bottom: 2px;">{{ strtoupper($folio['title']) }}. , {{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</td>
        <td style="text-align: right; padding-bottom: 2px;">KEMENTRIAN PERTANIAN</td>
      </tr>
    </table>

    <table style="font-size: 9.2pt; margin-bottom: 14px;">
      <tr>
        <td style="width: 22%; padding: 1.5px 0;">Room Number</td>
        <td style="width: 36%; padding: 1.5px 0;">: {{ $folio['room_no'] }}</td>
        <td style="width: 22%; padding: 1.5px 0;">Arrival Date</td>
        <td style="width: 20%; padding: 1.5px 0;">: {{ $folio['arr_slash2'] }}</td>
      </tr>
      <tr>
        <td style="padding: 1.5px 0;">Room Rate</td>
        <td style="padding: 1.5px 0;">: {{ number_format($folio['rate'], 0, ',', '.') }}</td>
        <td style="padding: 1.5px 0;">Departure Date</td>
        <td style="padding: 1.5px 0;">: {{ $folio['dep_slash2'] }}</td>
      </tr>
      <tr>
        <td style="padding: 1.5px 0;">Adults/Child</td>
        <td style="padding: 1.5px 0;">: guest</td>
        <td style="padding: 1.5px 0;">Payment</td>
        <td style="padding: 1.5px 0;">:</td>
      </tr>
      <tr>
        <td style="padding: 1.5px 0;">Bill No</td>
        <td style="padding: 1.5px 0;">: {{ $folio['invoice_no'] }}</td>
        <td></td>
        <td></td>
      </tr>
    </table>

    <table class="tbl-grid" style="font-size: 9.2pt; margin-bottom: 18px;">
      <thead>
        <tr>
          <th style="width: 13%; text-align: center; font-weight: normal;">Date</th>
          <th style="width: 38%; text-align: center; font-weight: normal;">Description/Voucher</th>
          <th style="width: 10%; text-align: center; font-weight: normal;">Qty</th>
          <th style="width: 17%; text-align: center; font-weight: normal;">RmNo</th>
          <th style="width: 22%; text-align: center; font-weight: normal;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="text-align: center;">{{ $n['date_slash2'] }}</td>
            <td>ROOM CHARGE</td>
            <td style="text-align: center;">1</td>
            <td style="text-align: center;">{{ $folio['room_no'] }}</td>
            <td style="text-align: center;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="4" style="text-align: right; padding-right: 10px;">Balance</td>
          <td style="text-align: center;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom">
      <div style="font-size: 8pt; font-style: italic; line-height: 1.4; margin-bottom: 10px;">
        I agree to remain personally liable for the payment of the account if the<br>
        Corporation or outher third party billed fails to pay party or all of these charges.<br>
        My signature is authorization for The Safin Hotel Pati to use credit card<br>
        Imprinted for the payment of these charges.
      </div>

      <div style="text-align: right; font-size: 9pt; margin-bottom: 10px;">
        Signature________________________
      </div>

      <div style="font-size: 7pt; line-height: 1.35; margin-bottom: 14px;">
        Printed By:<br>
        {{ $folio['cashier'] }} - {{ $folio['printed_safin'] }}
      </div>

      <div style="border: 1px solid #000; width: 72%; margin: 0 auto; padding: 3px 10px; text-align: center; font-size: 7.2pt; line-height: 1.35;">
        Please check that you have not left any valuables in the in-room personal safe.<br>
        Thank You for choosing to stay with us and we wish you pleasant onward journey
      </div>
    </div>
  </div>

{{-- =========================================================================
     12. AMANTIS HOTEL DEMAK
     ========================================================================= --}}
@elseif ($hk === 'amantis_demak')
  <div class="inv-font-narrow" style="padding: 3mm 10mm; font-size: 9.5pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 28px;">
        <img src="{{ $logos['main'] }}" alt="Amantis Hotel Demak" style="width: 108px; height: 108px;">
      </div>
    @endif

    <table style="margin-bottom: 18px; font-size: 9.2pt;">
      <tr>
        <td style="width: 58%; line-height: 1.4;">
          <div>~ GUEST INVOICE ~</div>
          <div>{{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
          <div>KEMENTRIAN PERTANIAN</div>
        </td>
        <td style="width: 42%;">
          <table style="font-size: 9.2pt;">
            <tr><td style="width: 52%;">Room</td><td style="width: 6%;">:</td><td>{{ $folio['room_no'] }} - {{ $folio['room_type'] ?: 'DLX' }}</td></tr>
            <tr><td>{{ $folio['fol_created_amantis'] }} Fol</td><td>:</td><td>{{ $folio['folio_no'] }}</td></tr>
            <tr><td>Arrival</td><td>:</td><td>{{ $folio['arr_eng_dash'] }}</td></tr>
            <tr><td>Departure</td><td>:</td><td>{{ $folio['dep_eng_dash'] }}</td></tr>
            <tr><td>Room Night</td><td>:</td><td>&nbsp;{{ $folio['nights_count'] }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="border-top: 1px solid #000; margin-bottom: 12px;"></div>

    <table style="font-size: 9pt;">
      <thead>
        <tr>
          <th style="width: 33%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Date</th>
          <th style="width: 12%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Room</th>
          <th style="width: 22%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Description</th>
          <th style="width: 10%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Qty</th>
          <th style="width: 15%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Debit</th>
          <th style="width: 8%; border-bottom: 1px solid #000; padding: 2px 0; text-align: right; font-weight: normal;">Credit</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">{{ $n['range_amantis'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">{{ $folio['room_no'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">Room Charge</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">1</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">{{ number_format($n['rate'], 0, '.', ',') }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;"></td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <table style="font-size: 9.2pt; margin-top: 2px; margin-bottom: 18px;">
      <tr>
        <td style="width: 58%;"></td>
        <td style="width: 42%;">
          <div>Total &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: Rp. &nbsp;&nbsp;{{ number_format($folio['total_amount'], 0, ',', '.') }},-</div>
          <div style="font-weight: bold; text-decoration: underline;">
            Balance &nbsp;&nbsp;&nbsp;: Rp. &nbsp;&nbsp;{{ number_format($folio['total_amount'], 0, ',', '.') }}.-
          </div>
        </td>
      </tr>
    </table>

    <div class="inv-footer-bottom">
      <div style="font-family: 'Times New Roman', serif; font-style: italic; font-size: 8pt; line-height: 1.4; margin-bottom: 36px;">
        Please check that you have not left any valuables in the room personal safe.<br>
        Thank You for choosing to stay with us and we wish you pleasant onward journey.
      </div>

      <table style="font-size: 8.8pt;">
        <tr>
          <td style="width: 60%;">Printed &nbsp;: &nbsp;{{ $folio['cashier'] }} &nbsp;on {{ $folio['printed_amantis'] }}</td>
          <td style="width: 40%; text-align: right;">Signature_______________________</td>
        </tr>
      </table>
    </div>
  </div>

{{-- =========================================================================
     13. CORDELA SUITES
     ========================================================================= --}}
@elseif ($hk === 'cordela_suites')
  <div class="inv-font-arial" style="padding: 5mm 5mm; font-size: 9pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 16px;">
        <img src="{{ $logos['main'] }}" alt="Cordela Suites" style="height: 68px;">
      </div>
    @endif

    <div style="text-align: right; font-size: 9.2pt; margin-bottom: 8px;">CHECK-OUT FOLIO</div>

    <table style="margin-bottom: 22px; font-size: 8.8pt;">
      <tr>
        <td style="width: 52%; line-height: 1.6;">
          <div style="font-size: 11pt; font-weight: bold;">{{ $folio['arr_eng_dash'] }}</div>
          <div>{{ $folio['title'] }} &nbsp;&nbsp;{{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
          <div>KEMENTERIAN PERTANIAN</div>
        </td>
        <td style="width: 48%; padding-top: 12px;">
          <table style="font-size: 8.6pt;">
            <tr><td style="width: 34%; font-weight: bold; padding: 1.5px 0;">Arrival</td><td style="width: 5%;">:</td><td>{{ $folio['arr_eng_dash'] }}</td></tr>
            <tr><td style="font-weight: bold; padding: 1.5px 0;">Departure</td><td>:</td><td>{{ $folio['dep_eng_dash'] }}</td></tr>
            <tr><td style="font-weight: bold; padding: 1.5px 0;">Room No</td><td>:</td><td>{{ $folio['room_no'] }}</td></tr>
            <tr><td style="font-weight: bold; padding: 1.5px 0;">No. Person</td><td>:</td><td>{{ number_format($folio['adults'], 2) }} ADULTS / 0.00 CHILDS</td></tr>
            <tr><td style="font-weight: bold; padding: 1.5px 0;">Folio</td><td>:</td><td>{{ $folio['folio_no'] }}</td></tr>
            <tr><td style="font-weight: bold; padding: 1.5px 0;">Page</td><td>:</td><td>1</td></tr>
            <tr><td style="font-weight: bold; padding: 1.5px 0;">Cashier</td><td>:</td><td>{{ $folio['cashier'] }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="font-size: 9pt; margin-bottom: 3px;">INFORMATION INVOICE</div>

    <table style="font-size: 8.6pt; margin-bottom: 8px;">
      <thead>
        <tr>
          <th style="width: 16%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left;">Date</th>
          <th style="width: 28%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left;">Description</th>
          <th style="width: 22%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left;">Reference</th>
          <th style="width: 20%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: center;">Debit</th>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: right;">Credit</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px;">{{ $n['date_eng_dash'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; padding-left: 16px;">Room Charge</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px;">{{ $folio['reference_no'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px;"></td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <table style="border: 1px solid #000; font-size: 8.8pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 68%; padding: 6px 12px; text-align: right; font-weight: bold;">BALANCE DUE</td>
        <td style="width: 32%; padding: 6px 10px; text-align: right; font-weight: bold;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
      </tr>
    </table>

    <div class="inv-footer-bottom-tight">
      <div style="border: 1px solid #000; padding: 10px 12px;">
        <table>
          <tr>
            <td style="width: 62%; font-size: 6.2pt; line-height: 1.48; color: #222;">
              I AGREE THAT MY LIABILITY FOR THIS BILL IS NOT WAIVED AND AGREE TO<br>
              BE HELD PERSONALLY LIABLE IN THE EVENT THAT THE INDICATED<br>
              PERSON, COMPANY, OR ASSOCIATION FAILS TO PAY FOR ANY PART OR<br>
              THE FULL AMOUNT OF THESE CHARGES.<br><br>
              NOTICE FOR CREDIT CARD SETTLEMENT :<br>
              PLEASE BE INFORMED THAT ALL CREDIT CARD PAYMENTS ARE MADE IN<br>
              RUPIAH UNDER INDONESIAN BANKING REQUIREMENTS. YOUR CREDIT<br>
              CARD STATEMENT WILL HOWEVER SHOW THE AMOUNT IN YOUR HOME<br>
              CURRENCY AT THE EXCHANGE RATE USED BY YOUR CARD ISSUING BANK.<br>
              CREDIT CARD VERIFICATION BLOCKAGE WILL BE RELEASED WITHIN 14<br>
              WORKING DAYS OR DEPEND ON THE BANK ISSUING CARD.
            </td>
            <td style="width: 38%; vertical-align: bottom; text-align: center; padding-top: 90px;">
              <div style="border-top: 1px solid #000; width: 82%; margin: 0 auto; padding-top: 3px; font-size: 8.8pt;">
                SIGNATURE
              </div>
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>

{{-- =========================================================================
     14. NOVOTEL KARAWANG HOTEL & CONVENTION CENTRE
     ========================================================================= --}}
@elseif ($hk === 'novotel_karawang')
  <div class="inv-font-mono" style="padding: 4mm 6mm; font-size: 9pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 4px;">
        <img src="{{ $logos['main'] }}" alt="Novotel" style="height: 36px;">
      </div>
    @endif

    <div style="text-align: center; font-weight: bold; font-size: 10.5pt; line-height: 1.35; margin-bottom: 22px;">
      KARAWANG<br>
      <span style="font-size: 9.5pt;">HOTEL &amp; CONVENTION CENTRE</span>
    </div>

    <div style="text-align: center; font-weight: bold; font-size: 10pt; letter-spacing: 2px; margin-bottom: 14px;">
      * * * &nbsp;G U E S T &nbsp;&nbsp;&nbsp;F O L I O &nbsp;* * *
    </div>

    <table style="font-size: 8.8pt; margin-bottom: 4px;">
      <tr>
        <td style="width: 60%; line-height: 1.38;">
          <div>Bill Receiver : KEMENTERIAN PERTANIAN, GOVERNMENT</div>
          <div>Address &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: JL. HARSONO RM NO. 3</div>
          <div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;RAGUNAN - PASAR MINGGU</div>
          <div style="margin-top: 32px;">
            Guest Name &nbsp;{{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}, {{ strtoupper($folio['title']) }}
          </div>
        </td>
        <td style="width: 40%;">
          <table style="font-size: 8.8pt;">
            <tr><td style="width: 52%;">Room Number</td><td style="width: 6%;">:</td><td>{{ $folio['room_no'] }}</td></tr>
            <tr><td>Arrival Date</td><td>:</td><td>{{ $folio['arr_slash2'] }}</td></tr>
            <tr><td>Departure Date</td><td>:</td><td>{{ $folio['dep_slash2'] }}</td></tr>
            <tr><td>Reservation No</td><td>:</td><td>{{ $folio['res_code'] }}</td></tr>
            <tr><td>Bill No</td><td>:</td><td>{{ $folio['invoice_no'] }}</td></tr>
            <tr><td>Page</td><td>:</td><td>1</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="border-top: 1px solid #000; margin-bottom: 6px;"></div>

    <table class="tbl-grid" style="font-size: 8.8pt;">
      <thead>
        <tr>
          <th style="width: 11%; text-align: center;">Date</th>
          <th style="width: 41%; text-align: center;">Description</th>
          <th style="width: 9%; text-align: center;">RmNo</th>
          <th style="width: 14%; text-align: center;">Amount</th>
          <th style="width: 18%; text-align: center;">Balance</th>
          <th style="width: 7%; text-align: center;">ID</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="text-align: center;">{{ $n['date_slash2'] }}</td>
            <td>ROOM CHARGE</td>
            <td style="text-align: center;">{{ $folio['room_no'] }}</td>
            <td style="text-align: center;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
            <td></td>
            <td style="text-align: center;">$$</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="4" style="text-align: right; padding-right: 6px;">Balance</td>
          <td colspan="2" style="text-align: center; font-weight: bold;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div style="font-size: 8.8pt; line-height: 1.45; margin-top: 2px; margin-bottom: 18px;">
      In Word<br>
      * {{ $folio['total_in_words_en'] }} *
    </div>

    <div class="inv-footer-bottom-tight">
      <div style="font-family: Arial, sans-serif; font-weight: bold; font-size: 8.8pt; margin-bottom: 4px;">
        SERVICE NET PRICES
      </div>

      <div style="border-top: 1px dashed #333; padding-top: 4px; margin-bottom: 6px;">
        <table>
          <tr>
            <td style="width: 65%;">
              <div style="font-size: 8.5pt; line-height: 1.38; margin-bottom: 64px;">
                Printed By:<br>
                {{ $folio['cashier'] }} - {{ $folio['printed_novotel'] }}
              </div>
              <div style="font-family: Arial, sans-serif; font-size: 9pt; margin-bottom: 4px;">
                NOVOTEL KARAWANG HOTEL &amp; CONVENTION CENTRE
              </div>
              <div style="font-family: Arial, sans-serif; font-size: 7.2pt; line-height: 1.4;">
                Jl Interchange Karawang Barat, Margakaya, Kec. Telukjambe Bar, Karawang, Jawa Barat 41361<br>
                Telp. 0267 648 3333 - <u>welcome@novotelkarawang.com</u> - novotel.com - all.accor.com
              </div>
            </td>
            <td style="width: 35%; text-align: right;">
              <div style="font-size: 8.5pt; margin-bottom: 8px;">Signature__________________</div>
              @if (!empty($logos['qr']))
                <img src="{{ $logos['qr'] }}" alt="Accor QR" style="height: 112px; margin-right: 12px;">
              @endif
            </td>
          </tr>
        </table>
      </div>

      <div style="border-top: 1px dashed #333; padding-top: 6px;">
        <table>
          <tr>
            <td style="width: 72%; font-family: Arial, sans-serif; font-size: 6.4pt; color: #666; line-height: 1.38;">
              Saya menyatakan bersedia bertanggung jawab atas biaya-biaya yang timbul dan bersedia secara pribadi menanggung biaya-biaya yang timbul dan bersedia secara pribadi menanggung biaya-biaya dimana perorangan, perusahaan atau asosiasi yang ditunjuk tidak menyelesaikan sebagian atau seluruh dari biaya-biaya tersebut.<br><br>
              <em>I agree that my liability for this bill is not waived and agree to be held personally liable in the event that indicated person, company or association fails to pay for any part or the full amount of these charges.</em>
            </td>
            <td style="width: 28%; text-align: right; padding-top: 2px;">
              @if (!empty($logos['accor']))
                <img src="{{ $logos['accor'] }}" alt="Le Club Accor" style="height: 36px; margin-right: 12px;">
              @endif
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>

{{-- =========================================================================
     15. SHINE BNB CIANJUR
     ========================================================================= --}}
@elseif ($hk === 'shine_bnb_cianjur')
  <div class="inv-font-narrow" style="padding: 3mm 10mm; font-size: 9.5pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 24px;">
        <img src="{{ $logos['main'] }}" alt="SHINE BnB Cianjur" style="width: 190px; height: auto;">
      </div>
    @endif

    <table style="margin-bottom: 18px; font-size: 9.2pt;">
      <tr>
        <td style="width: 58%; line-height: 1.4;">
          <div>~ GUEST FOLIO ~</div>
          <div>{{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
          <div>KEMENTRIAN PERTANIAN</div>
        </td>
        <td style="width: 42%;">
          <table style="font-size: 9.2pt;">
            <tr><td style="width: 52%;">Room</td><td style="width: 6%;">:</td><td>{{ $folio['room_no'] }} - {{ $folio['room_type'] ?: 'DLX' }}</td></tr>
            <tr><td>{{ $folio['dep_eng_dash'] }} Fol</td><td>:</td><td>{{ $folio['folio_no'] }}</td></tr>
            <tr><td>Arrival</td><td>:</td><td>{{ $folio['arr_eng_dash'] }}</td></tr>
            <tr><td>Departure</td><td>:</td><td>{{ $folio['dep_eng_dash'] }}</td></tr>
            <tr><td>Room Night</td><td>:</td><td>&nbsp;{{ $folio['nights_count'] }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="border-top: 1px solid #000; margin-bottom: 12px;"></div>

    <table style="font-size: 9pt;">
      <thead>
        <tr>
          <th style="width: 33%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Date</th>
          <th style="width: 12%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Room</th>
          <th style="width: 22%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Description</th>
          <th style="width: 10%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Qty</th>
          <th style="width: 15%; border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-weight: normal;">Debit</th>
          <th style="width: 8%; border-bottom: 1px solid #000; padding: 2px 0; text-align: right; font-weight: normal;">Credit</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">{{ $n['range_amantis'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">{{ $folio['room_no'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">Room Charge</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">1</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;">{{ number_format($n['rate'], 0, '.', ',') }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 0 12px 0;"></td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <table style="font-size: 9.2pt; margin-top: 2px; margin-bottom: 18px;">
      <tr>
        <td style="width: 58%;"></td>
        <td style="width: 42%;">
          <div>Total &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: Rp. &nbsp;&nbsp;{{ number_format($folio['total_amount'], 0, ',', '.') }},-</div>
          <div style="font-weight: bold; text-decoration: underline;">
            Balance &nbsp;&nbsp;&nbsp;: Rp. &nbsp;&nbsp;{{ number_format($folio['total_amount'], 0, ',', '.') }},-
          </div>
        </td>
      </tr>
    </table>

    <div class="inv-footer-bottom">
      <div style="font-family: 'Times New Roman', serif; font-style: italic; font-size: 8pt; line-height: 1.4; margin-bottom: 24px;">
        Please check that you have not left any valuables in the room personal safe.<br>
        Thank You for choosing to stay with us and we wish you pleasant onward journey.
      </div>

      <table style="font-size: 8.8pt; margin-bottom: 36px;">
        <tr>
          <td style="width: 60%;">Printed &nbsp;: &nbsp;{{ $folio['cashier'] }} &nbsp;on {{ $folio['printed_amantis'] }}</td>
          <td style="width: 40%; text-align: right;">Signature_____________________</td>
        </tr>
      </table>

      <div style="text-align: center; font-size: 7.5pt; color: #555555; line-height: 1.45;">
        Jl. Selamat No.60, Bojongherang, Kec. Cianjur, Kabupaten Cianjur, Jawa Barat<br>
        Telp : 2913226&bull;(0263) 4514111 | Website : <u>www.shinebnb.cianjur@gmail.com</u>
      </div>
    </div>
  </div>

{{-- =========================================================================
     16. HORISON TASIKMALAYA
     ========================================================================= --}}
@elseif ($hk === 'horison_tasikmalaya')
  <div class="inv-font-sans" style="padding: 4mm 8mm; font-size: 9pt;">
    @if (!empty($logos['main']))
      <div style="margin-bottom: 10px;">
        <img src="{{ $logos['main'] }}" alt="Horison Tasikmalaya" style="height: 46px; width: auto;">
      </div>
    @endif

    <table style="margin-bottom: 6px;">
      <tr>
        <td style="width: 60%; font-size: 9pt; line-height: 1.4;">
          <div style="font-weight: bold; font-size: 9.5pt;">HORISON TASIKMALAYA</div>
          <div>Jl. Yudanegara No. 63 Tasikmalaya Jawa Barat, Kota</div>
          <div>Tasikmalaya 46196</div>
          <div>Tlp. 081905950000 / 02657522777</div>
        </td>
        <td style="width: 40%; text-align: right; vertical-align: bottom;">
          <div style="font-size: 16pt; font-weight: bold;">Guest Invoice</div>
        </td>
      </tr>
    </table>

    <div style="border-top: 1.2px solid #000; margin-bottom: 6px;"></div>

    <table style="margin-bottom: 18px; font-size: 8.8pt;">
      <tr>
        <td style="width: 62%; line-height: 1.55;">
          <div style="font-weight: bold; margin-bottom: 4px;">{{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</div>
          <div><strong>Guest Name &nbsp;&nbsp;&nbsp;: &nbsp;{{ mb_strtoupper($folio['guest_name'], 'UTF-8') }}</strong></div>
        </td>
        <td style="width: 38%;">
          <table style="font-size: 8.6pt; line-height: 1.45;">
            <tr><td style="width: 42%;">Room No</td><td style="width: 8%;">:</td><td>{{ $folio['room_no'] }}</td></tr>
            <tr><td>Adult</td><td>:</td><td>1</td></tr>
            <tr><td>Arrival</td><td>:</td><td>{{ $folio['arr_slash2'] }}</td></tr>
            <tr><td>Departure</td><td>:</td><td>{{ $folio['dep_slash2'] }}</td></tr>
            <tr><td>Bill No</td><td>:</td><td>{{ $folio['invoice_no'] }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="font-size: 8.6pt; margin-bottom: 4px;">
      <thead>
        <tr>
          <th style="width: 17%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Date</th>
          <th style="width: 34%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Description/Voucher</th>
          <th style="width: 12%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Qty</th>
          <th style="width: 14%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">RmNo</th>
          <th style="width: 23%; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">{{ $n['date_slash2'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">ROOM CHARGE</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">1</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">{{ $folio['room_no'] }}</td>
            <td style="border-bottom: 1px solid #000; padding: 3px 4px; text-align: right;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <table style="font-size: 8.8pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 62%;"></td>
        <td style="width: 15%; font-weight: bold;">Balance</td>
        <td style="width: 23%; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
      </tr>
    </table>

    <div class="inv-footer-bottom">
      <div style="font-style: italic; font-size: 7.4pt; line-height: 1.4; margin-bottom: 8px;">
        I agree to remain personally liable for the payment of the account if the corporation<br>
        or other third party billed fails to pay part or all of these charges.<br>
        My signature is authorization for Horison Tasikmalaya to use credit card imprinted<br>
        for the payment of these charges.
      </div>
      <div style="font-style: italic; font-size: 7.2pt; line-height: 1.4; margin-bottom: 20px;">
        Printed by : {{ $folio['cashier'] }}<br>
        Date : {{ $folio['printed_horison'] }}
      </div>

      <div style="text-align: right; font-weight: bold; font-style: italic; font-size: 9pt; margin-bottom: 16px;">
        Guest Signature_______________________
      </div>

      <div style="border: 1px solid #000; padding: 4px 10px; width: 64%; margin: 0 auto 16px auto; text-align: center; font-size: 7.5pt; line-height: 1.38;">
        Please check that you have not left any valuables in the in-room personal safe.<br>
        Thank You for choosing to stay with Us and we wish you pleasant onward journey
      </div>

      <div style="text-align: center; font-size: 7.5pt; color: #777777;">Page 1</div>
    </div>
  </div>

{{-- =========================================================================
     17. THE ARISTA HOTEL PALEMBANG
     ========================================================================= --}}
@elseif ($hk === 'arista_palembang')
  <div class="inv-font-arial" style="padding: 4mm 6mm; font-size: 8.8pt;">
    <table style="margin-bottom: 14px;">
      <tr>
        <td style="width: 56%; vertical-align: middle; padding-top: 8px;">
          @if (!empty($logos['main']))
            <img src="{{ $logos['main'] }}" alt="The Arista Hotel Palembang" style="height: 44px; width: auto;">
          @endif
        </td>
        <td style="width: 44%; font-size: 8.4pt; line-height: 1.4;">
          <div style="font-weight: bold;">ARISTA HOTEL PALEMBANG</div>
          <div>Jl. Kapt. A. Rivai, Palembang 30129</div>
          <div>South Sumatera, Indonesia</div>
          <div>P: +62 711 355 000, F: +62 711 377 966</div>
          <div>E-mail: reservation@aristapalembang.com</div>
          <div>Website: www.aristapalembang.com</div>
        </td>
      </tr>
    </table>

    <div style="text-align: center; font-size: 12.5pt; font-weight: bold; text-decoration: underline; margin-bottom: 14px;">
      Guest Invoice
    </div>

    <table style="margin-bottom: 12px; font-size: 8.6pt;">
      <tr>
        <td style="width: 52%; padding-top: 16px;">
          <div>{{ $folio['guest_name'] }}</div>
        </td>
        <td style="width: 48%;">
          <table style="font-size: 8.5pt; line-height: 1.45;">
            <tr><td colspan="3">Page 1 of 1</td></tr>
            <tr><td style="width: 34%;">Invoice#</td><td style="width: 6%;">:</td><td>{{ $folio['invoice_no'] }}</td></tr>
            <tr><td>Room</td><td>:</td><td>{{ $folio['room_no'] }}</td></tr>
            <tr><td>Arrival</td><td>:</td><td>{{ $folio['arr_santika_dash'] }}</td></tr>
            <tr><td>Departure</td><td>:</td><td>{{ $folio['dep_santika_dash'] }}</td></tr>
            <tr><td>Voucher#</td><td>:</td><td></td></tr>
            <tr><td>CRES#</td><td>:</td><td></td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="font-size: 8.5pt; margin-bottom: 18px;">
      <thead>
        <tr>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left; font-weight: normal;">DATE</th>
          <th style="width: 46%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: left; font-weight: normal;">PARTICULARS</th>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: right; font-weight: normal;">DEBIT</th>
          <th style="width: 13%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: right; font-weight: normal;">CREDIT</th>
          <th style="width: 13%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: right; font-weight: normal;">BALANCE</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="padding: 7px 4px 4px 4px;">{{ $n['date_santika'] }}</td>
            <td style="padding: 7px 4px 4px 4px;">Room Charge {{ $folio['room_no'] }}</td>
            <td style="padding: 7px 4px 4px 4px; text-align: right;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
            <td style="padding: 7px 4px 4px 4px; text-align: right;"></td>
            <td style="padding: 7px 4px 4px 4px; text-align: right;">0</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="5" style="border-top: 1px solid #000; padding: 6px 0 0 0;"></td>
        </tr>
        <tr style="font-weight: bold;">
          <td colspan="2" style="padding: 6px 4px;"></td>
          <td style="padding: 6px 4px; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
          <td style="padding: 6px 4px;"></td>
          <td style="padding: 6px 4px; text-align: right;">0</td>
        </tr>
        <tr style="font-weight: bold;">
          <td colspan="4" style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 4px; text-align: center;">Net Balance Due</td>
          <td style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 4px; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        </tr>
      </tbody>
    </table>

    <div class="inv-footer-bottom-tight">
      <div style="font-size: 8.4pt; margin-bottom: 20px;">
        Printed &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: &nbsp;&nbsp;{{ $folio['cashier'] }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/ &nbsp;{{ $folio['dep_santika_dash'] }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/ &nbsp;{{ $folio['print_hm'] ?? '11:49' }}
      </div>

      <div style="text-align: center; font-size: 6.7pt; font-weight: bold; line-height: 1.4;">
        " I AGREE THAT I AM PERSONALLY LIABLE FOR THE PAYMENT OF THE FOLLOWING STATEMENT AND IF THE<br>
        PERSON, COMPANY OR ASSOCIATION INDICATED BY ME AS BEING RESPONSIBLE FOR PAYMENT OF THE<br>
        SAME DOES NOT DO SO. THAT MY LIABILITY FOR SUCH PAYMENT SHALL BE JOINT AND SEVERAL WITH SUCH<br>
        PERSON, COMPANY OR ASSOCIATION "
      </div>
    </div>
  </div>

{{-- =========================================================================
     18. GRAND TRISULA HOTEL INDRAMAYU
     ========================================================================= --}}
@elseif ($hk === 'grand_trisula_indramayu')
  @php
    $gtRunning = (int) $folio['total_amount'];
  @endphp
  <div class="inv-font-sans" style="padding: 3mm 6mm; font-size: 8.6pt;">
    @if (!empty($logos['main']))
      <div style="text-align: center; margin-bottom: 6px;">
        <img src="{{ $logos['main'] }}" alt="Grand Trisula Hotel" style="height: 42px; width: auto;">
      </div>
    @endif

    <div style="text-align: center; font-size: 11pt; font-weight: bold; padding-bottom: 3px; border-bottom: 1.2px solid #000; margin-bottom: 8px;">
      Grand Trisula Hotel
    </div>
    <div style="text-align: center; font-size: 10.5pt; font-weight: bold; text-decoration: underline; margin-bottom: 14px;">
      GUEST FOLIO
    </div>

    <table style="margin-bottom: 12px; font-size: 8.4pt; line-height: 1.25;">
      <tr>
        <td style="width: 52%;">
          <table>
            <tr>
              <td style="width: 30%;">Nama<br><em>Name</em></td>
              <td style="width: 5%;">:</td>
              <td>{{ $folio['guest_name'] }}</td>
            </tr>
            <tr>
              <td style="padding-top: 4px;">Perusahaan<br><em>Company</em></td>
              <td style="padding-top: 4px;">:</td>
              <td style="padding-top: 4px;">Kementerian Pertanian</td>
            </tr>
            <tr>
              <td style="padding-top: 4px;">Alamat<br><em>Addres</em></td>
              <td style="padding-top: 4px;">:</td>
              <td style="padding-top: 4px;">Indonesia</td>
            </tr>
          </table>
        </td>
        <td style="width: 48%;">
          <table>
            <tr>
              <td style="width: 46%;">Tanggal Kedatangan<br><em>Arrival Date</em></td>
              <td style="width: 5%;">:</td>
              <td>{{ $folio['arr_slash4'] }}</td>
            </tr>
            <tr>
              <td style="padding-top: 4px;">Tanggal Keberangkatan<br><em>Departure Date</em></td>
              <td style="padding-top: 4px;">:</td>
              <td style="padding-top: 4px;">{{ $folio['dep_slash4'] }}</td>
            </tr>
            <tr>
              <td style="padding-top: 4px;">Nomor Folio/ Nomor Kamar<br><em>Folio Number/Room Number</em></td>
              <td style="padding-top: 4px;">:</td>
              <td style="padding-top: 4px;">{{ $folio['folio_no'] }} / {{ $folio['room_no'] }}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <table style="font-size: 8.2pt; margin-bottom: 6px;">
      <thead>
        <tr>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left; font-weight: normal;">Tanggal<br><em>Date</em></th>
          <th style="width: 14%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center; font-weight: normal;">Kamar/Nota<br><em>Room/Check</em></th>
          <th style="width: 34%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: left; font-weight: normal;">Keterangan<br><em>Description</em></th>
          <th style="width: 13%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right; font-weight: normal;">Debit<br><em>Charges</em></th>
          <th style="width: 13%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right; font-weight: normal;">Kredit<br><em>Credits</em></th>
          <th style="width: 12%; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right; font-weight: normal;">Saldo<br><em>Balance</em></th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="padding: 4px 4px 2px 4px;">{{ $folio['arr_santika_dash'] }}</td>
          <td style="padding: 4px 4px 2px 4px; text-align: center;">{{ $folio['folio_no'] }}</td>
          <td style="padding: 4px 4px 2px 4px;">Front Office - Mandiri Qris</td>
          <td style="padding: 4px 4px 2px 4px; text-align: right;">0.00</td>
          <td style="padding: 4px 4px 2px 4px; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
          <td style="padding: 4px 4px 2px 4px; text-align: right;">{{ number_format($gtRunning, 2, '.', ',') }}</td>
        </tr>
        @foreach ($folio['nights'] as $n)
          @php
            $gtRunning = max(0, $gtRunning - (int) $n['rate']);
          @endphp
          <tr>
            <td style="padding: 2px 4px;">{{ $n['date_santika'] }}</td>
            <td style="padding: 2px 4px; text-align: center;">{{ $folio['folio_no'] }}</td>
            <td style="padding: 2px 4px;">Front Office - Auto Room Charge</td>
            <td style="padding: 2px 4px; text-align: right;">{{ number_format($n['rate'], 2, '.', ',') }}</td>
            <td style="padding: 2px 4px; text-align: right;">0.00</td>
            <td style="padding: 2px 4px; text-align: right;">{{ number_format($gtRunning, 2, '.', ',') }}</td>
          </tr>
        @endforeach
        <tr>
          <td colspan="3" style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: center;">Total</td>
          <td style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
          <td style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
          <td style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; text-align: right;">0.00</td>
        </tr>
      </tbody>
    </table>

    <table style="font-size: 8.2pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 24%;"></td>
        <td style="width: 30%; text-align: right; padding: 2px 6px;">Total Charge</td>
        <td style="width: 18%; text-align: right; padding: 2px 4px;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
        <td style="width: 28%;"></td>
      </tr>
      <tr>
        <td></td>
        <td style="text-align: right; padding: 2px 6px;">Total Payment</td>
        <td></td>
        <td style="text-align: center; padding: 2px 4px;">{{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
      </tr>
      <tr>
        <td></td>
        <td style="border-top: 1px solid #000; text-align: right; padding: 3px 6px;">Total Refund/Paid Out</td>
        <td style="border-top: 1px solid #000;"></td>
        <td style="border-top: 1px solid #000; text-align: right; padding: 3px 4px;">0.00</td>
      </tr>
    </table>

    <div class="inv-footer-bottom-tight">
      <table style="font-size: 7.4pt; line-height: 1.4; margin-bottom: 34px;">
        <tr>
          <td style="width: 58%; padding-right: 12px;">
            <div style="margin-bottom: 10px;">
              SAYA MEYETUJUI KEWAJIBAN SAYA ATAS TAGIHAN INI DAN BERTANGGUNG JAWAB SECARA PRIBADI DAN PENUH DALAM HAL ORANG, PERUSAHAAN ATAU ASOSIASI YANG MENANGANI RESERVASI INI TIDAK MEMBAYAR SEBAGIAN ATAU SEMUA TAGIHAN INI.
            </div>
            <div>
              I AGREE THAT MY ABILITY FOR THIS BILL NOT WAIVED AND AGREED TO BE HELD PERSONALLY LIABLE IN THE EVENT THAT THE INDICATED PERSON, COMPANY, OR ASSOCIATION FAILS TO PAY FOR ANY PART OR THE FULL AMOUNT OF THESE CHARGES
            </div>
          </td>
          <td style="width: 42%; text-align: center; vertical-align: bottom; font-size: 8.5pt;">
            @if (!empty($logos['stamp']))
              <div style="margin-bottom: -8px;">
                <img src="{{ $logos['stamp'] }}" alt="Grand Trisula Stamp" style="height: 52px; width: auto;">
              </div>
            @endif
            <div style="text-align: left; padding-left: 12px;">
              Tanda Tangan Tamu____________________<br>
              <em>Guest Signature</em>
            </div>
          </td>
        </tr>
      </table>

      <div style="text-align: center; font-size: 7.8pt; line-height: 1.35; padding-bottom: 6px; border-bottom: 1px solid #000; margin-bottom: 3px;">
        Grand Trisula Hotel<br>
        Jln DI Panjaitan No 77, Karanganyar, Indramayu<br>
        Jawa Barat Indonesia. 45213 Phone: 02342720222 Fax: 0234272455
      </div>
      <table style="font-size: 7.4pt;">
        <tr>
          <td style="width: 75%;">Printed: {{ $folio['dep_slash4'] }} {{ $folio['checkout_time'] ?? '11:55:09' }} (Before Check Out) User ID: {{ $folio['cashier'] }}</td>
          <td style="width: 25%; text-align: right;">Page 1 of 1</td>
        </tr>
      </table>
    </div>
  </div>

{{-- =========================================================================
     19. LYNN HOTEL SERANG
     ========================================================================= --}}
@elseif ($hk === 'lynn_serang')
  <div class="inv-font-arial" style="padding: 4mm 8mm; font-size: 9pt;">
    <table style="margin-bottom: 8px;">
      <tr>
        <td style="width: 52%; color: #7F8285; font-size: 9pt; line-height: 1.5; padding-top: 12px;">
          Alamat: Jl. Maulana Yusuf No.11A,<br>
          Cimuncang, Kec. Serang, Kota Serang,<br>
          Banten 42111<br>
          Telepon: (0254) 7916999
        </td>
        <td style="width: 48%; text-align: right; vertical-align: top;">
          @if (!empty($logos['main']))
            <img src="{{ $logos['main'] }}" alt="LYNN Hotel Serang" style="height: 68px; width: auto;">
          @endif
        </td>
      </tr>
    </table>

    <div style="border-top: 1.5px solid #4B4E53; margin-bottom: 10px;"></div>

    <div style="text-align: right; margin-bottom: 16px;">
      <span style="display: inline-block; border-left: 2px solid #222; padding-left: 6px; font-size: 21pt; font-weight: bold; color: #333333; letter-spacing: 0.5px;">
        INVOICE
      </span>
    </div>

    <table style="font-size: 8.5pt; line-height: 1.55; margin-bottom: 42px; color: #222222;">
      <tr><td style="width: 14%;">Guest Name</td><td style="width: 2%;">:</td><td>{{ $folio['guest_name'] }}</td></tr>
      <tr><td>No. Invoice</td><td>:</td><td>{{ $folio['invoice_no'] }}</td></tr>
      <tr><td>Check-in</td><td>:</td><td>{{ $folio['arr_slash4'] }}</td></tr>
      <tr><td>Check-out</td><td>:</td><td>{{ $folio['dep_slash4'] }}</td></tr>
      <tr><td colspan="3">Type: #{{ $folio['room_no'] }}/ {{ $folio['room_type'] ?: 'Smart Room' }}</td></tr>
    </table>

    <table style="font-size: 8.5pt; margin-bottom: 40px;">
      <thead>
        <tr>
          <th style="width: 34%; border-bottom: 1.8px solid #000; padding: 6px 4px; text-align: center; color: #333;">Description</th>
          <th style="width: 33%; border-bottom: 1.8px solid #000; padding: 6px 4px; text-align: center; color: #333;">Date</th>
          <th style="width: 33%; border-bottom: 1.8px solid #000; padding: 6px 4px; text-align: center; color: #333;">Harga</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="padding: 7px 4px 2px 32px;">Room Charge</td>
            <td style="padding: 7px 4px 2px 4px; text-align: center;">{{ $n['date_lynn'] }}</td>
            <td style="padding: 7px 26px 2px 4px; text-align: right;">{{ number_format($n['rate'], 0, '.', '.') }},-</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <table style="font-size: 9.5pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 52%;"></td>
        <td style="width: 24%; border-left: 3px solid #B5925B; padding: 4px 10px 16px 14px; font-weight: bold; color: #333;">Total</td>
        <td style="width: 24%; border-left: 3px solid #B5925B; padding: 4px 10px 16px 14px; text-align: center;">{{ number_format($folio['total_amount'], 0, ',', '.') }},-</td>
      </tr>
      <tr>
        <td></td>
        <td style="border-left: 3px solid #B5925B; padding: 4px 10px 6px 14px; font-weight: bold; color: #333;">Pembayaran</td>
        <td style="border-left: 3px solid #B5925B; padding: 4px 10px 6px 14px; text-align: center;">Debit</td>
      </tr>
    </table>

    <div class="inv-footer-bottom">
      <div style="width: 170px; text-align: left;">
        @if (!empty($logos['paid']))
          <img src="{{ $logos['paid'] }}" alt="PAID" style="width: 140px; height: auto; margin-left: 8px; margin-bottom: 4px;">
        @endif
        <div style="border-top: 1.2px solid #333; padding-top: 4px; text-align: center; font-size: 8.2pt; color: #6B7280;">
          Resepsionis
        </div>
      </div>
    </div>
  </div>

{{-- =========================================================================
     20. GRAND DIAN HOTEL SLAWI
     ========================================================================= --}}
@elseif ($hk === 'grand_dian_slawi')
  <div class="inv-font-serif" style="padding: 4mm 8mm; font-size: 8.8pt;">
    @if (!empty($logos['main']))
      <div style="margin-bottom: 6px;">
        <img src="{{ $logos['main'] }}" alt="Grand Dian Hotel Slawi" style="width: 132px; height: auto;">
      </div>
    @endif

    <table style="margin-bottom: 18px; font-size: 9pt;">
      <tr>
        <td style="width: 58%; text-align: center; line-height: 1.4;">
          Jl. A Yani No. 101 Slawi &ndash; Jawa Tengah<br>
          Phone : 0283 6195888
        </td>
        <td style="width: 42%; text-align: right; vertical-align: bottom; font-weight: bold; font-size: 9.5pt; padding-right: 14px;">
          GUEST FOLIO
        </td>
      </tr>
    </table>

    <div style="border: 1.4px solid #000000; height: 220mm; position: relative;">
      <div style="padding: 18px 20px 10px 20px;">
        <table style="margin-bottom: 14px; font-size: 8.6pt; line-height: 1.5; margin-left: 16px;">
          <tr><td style="width: 22%;">No Bill</td><td style="width: 4%;">:</td><td>{{ $folio['invoice_no'] }}</td></tr>
          <tr><td>Name</td><td>:</td><td>{{ $folio['guest_name'] }}</td></tr>
          <tr><td>Room</td><td>:</td><td>{{ $folio['room_no'] }}</td></tr>
          <tr><td>Payment Date</td><td>:</td><td>{{ $folio['dep_indo_full'] }}</td></tr>
          <tr><td>Payment Method</td><td>:</td><td>Cash</td></tr>
        </table>

        <table style="font-size: 8.5pt; margin-bottom: 4px;">
          <thead>
            <tr>
              <th style="width: 8%; border-top: 1px solid #666; border-bottom: 1px solid #666; padding: 4px; text-align: center; font-weight: normal;">No</th>
              <th style="width: 24%; border-top: 1px solid #666; border-bottom: 1px solid #666; padding: 4px; text-align: center; font-weight: normal;">Time Check In</th>
              <th style="width: 28%; border-top: 1px solid #666; border-bottom: 1px solid #666; padding: 4px; text-align: left; font-weight: normal;">Tipe Room</th>
              <th style="width: 12%; border-top: 1px solid #666; border-bottom: 1px solid #666; padding: 4px; text-align: center; font-weight: normal;">Rate</th>
              <th style="width: 8%; border-top: 1px solid #666; border-bottom: 1px solid #666; padding: 4px; text-align: center; font-weight: normal;">Qty</th>
              <th style="width: 20%; border-top: 1px solid #666; border-bottom: 1px solid #666; padding: 4px; text-align: center; font-weight: normal;">Amount</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($folio['nights'] as $n)
              <tr>
                <td style="padding: 4px; text-align: center;">{{ $n['no'] }}</td>
                <td style="padding: 4px;">{{ $n['date_indo_full'] }}</td>
                <td style="padding: 4px;">{{ $folio['room_type'] ?: 'Superior Room' }}</td>
                <td style="padding: 4px; text-align: right;"></td>
                <td style="padding: 4px; text-align: center;">1</td>
                <td style="padding: 4px; text-align: right;">Rp. {{ number_format($n['rate'], 2, '.', ',') }}</td>
              </tr>
            @endforeach
            <tr>
              <td colspan="4" style="padding: 4px 12px; text-align: right;">Total</td>
              <td></td>
              <td style="padding: 4px; text-align: right;">Rp. {{ number_format($folio['total_amount'], 2, '.', ',') }}</td>
            </tr>
          </tbody>
        </table>

        <table style="font-size: 8.5pt; line-height: 1.5; margin-top: 14px; margin-bottom: 10px;">
          <tr>
            <td style="width: 64%;"></td>
            <td style="width: 16%;">Tax</td>
            <td style="width: 20%;">Rp. &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-</td>
          </tr>
          <tr><td></td><td>Discount</td><td>Rp. &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-</td></tr>
          <tr><td></td><td>Materai</td><td>Rp. &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-</td></tr>
          <tr><td></td><td>Bill Amount</td><td>Rp. {{ number_format($folio['total_amount'], 2, '.', ',') }}</td></tr>
          <tr><td></td><td>Downpayment</td><td>Rp. &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-</td></tr>
          <tr><td></td><td>Bill Total</td><td>Rp. {{ number_format($folio['total_amount'], 2, '.', ',') }}</td></tr>
          <tr><td></td><td>Payment</td><td>Rp. {{ number_format($folio['total_amount'], 2, '.', ',') }}</td></tr>
          <tr><td></td><td>Return</td><td></td></tr>
        </table>
      </div>

      <table style="font-size: 8.5pt; border-top: 1px solid #000; position: absolute; left: 0; right: 0; bottom: 0;">
        <tr>
          <td style="width: 48%; height: 48px; border-right: 1px solid #000;">&nbsp;</td>
          <td style="width: 52%; height: 48px;">&nbsp;</td>
        </tr>
        <tr>
          <td style="border-top: 1px solid #000; border-right: 1px solid #000; padding: 10px 8px 6px 8px;">
            <div style="margin-bottom: 22px;">CHARGE TO</div>
            <div>ADDRESS</div>
          </td>
          <td style="border-top: 1px solid #000; padding: 10px 8px 6px 8px; text-align: center; vertical-align: bottom;">
            GUEST SIGNATURE
          </td>
        </tr>
      </table>
    </div>
  </div>

{{-- =========================================================================
     21. HARMONI HOTEL TASIKMALAYA
     ========================================================================= --}}
@elseif ($hk === 'harmoni_tasikmalaya')
  <div class="inv-font-sans" style="padding: 4mm 8mm; font-size: 9pt;">
    <table style="margin-bottom: 6px;">
      <tr>
        <td style="width: 62%; padding-top: 6px;">
          <div style="font-size: 32pt; color: #7F8285; line-height: 1.05; margin-bottom: 10px;">Invoice</div>
          <div style="font-size: 8.2pt; color: #7F8285; line-height: 1.45;">
            Jl. R. Ikik Wiradikarta No.51, Tawangsari, Kec. Tawang,<br>
            Kab. Tasikmalaya, Jawa Barat 46112<br>
            Telepon: (0265) 344616
          </div>
        </td>
        <td style="width: 38%; text-align: right; vertical-align: top;">
          @if (!empty($logos['main']))
            <img src="{{ $logos['main'] }}" alt="Harmoni Hotel Tasikmalaya" style="height: 102px; width: auto;">
          @endif
        </td>
      </tr>
    </table>

    <div style="border-top: 1.5px solid #4B4E53; margin-bottom: 8px;"></div>

    <table style="font-size: 8.5pt; line-height: 1.5; margin-bottom: 8px;">
      <tr>
        <td style="width: 48%; vertical-align: bottom;">Nama Tamu: {{ $folio['guest_name'] }}</td>
        <td style="width: 52%;">
          <div>No. Invoice: {{ $folio['invoice_no'] }}</div>
          <div>Check-in: {{ $folio['arr_slash4'] }}</div>
          <div>Check-out: {{ $folio['dep_slash4'] }}</div>
          <div>No. Kamar / Tipe Kamar: {{ $folio['room_no'] }} / {{ $folio['room_type'] ?: 'Superior' }}</div>
        </td>
      </tr>
    </table>

    <table style="font-size: 8.8pt; margin-bottom: 45px;">
      <thead>
        <tr>
          <th style="width: 34%; border-top: 1.6px solid #000; border-bottom: 1.6px solid #000; padding: 6px 4px; text-align: center; font-weight: bold;">Deskripsi</th>
          <th style="width: 33%; border-top: 1.6px solid #000; border-bottom: 1.6px solid #000; padding: 6px 4px; text-align: center; font-weight: bold;">Tanggal</th>
          <th style="width: 33%; border-top: 1.6px solid #000; border-bottom: 1.6px solid #000; padding: 6px 4px; text-align: center; font-weight: bold;">Harga</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($folio['nights'] as $n)
          <tr>
            <td style="padding: 18px 4px 2px 30px; font-family: 'Times New Roman', serif; font-weight: bold;">ROM - {{ $folio['room_type'] ?: 'Superior' }}</td>
            <td style="padding: 18px 4px 2px 4px; font-family: 'Times New Roman', serif; font-weight: bold; text-align: center;">{{ $n['date_slash4'] }}</td>
            <td style="padding: 18px 24px 2px 4px; font-family: 'Times New Roman', serif; font-weight: bold; text-align: right;">{{ number_format($n['rate'], 0, ',', ',') }},-</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <table style="font-size: 9pt; margin-bottom: 18px;">
      <tr>
        <td style="width: 55%;"></td>
        <td style="width: 21%; font-weight: bold; padding-bottom: 22px;">Total</td>
        <td style="width: 24%; font-family: 'Times New Roman', serif; font-weight: bold; text-align: center; padding-bottom: 22px;">{{ number_format($folio['total_amount'], 0, ',', ',') }},-</td>
      </tr>
      <tr>
        <td></td>
        <td style="font-weight: bold;">Pembayaran</td>
        <td style="font-weight: bold; text-align: center;">Debit</td>
      </tr>
    </table>

    <div class="inv-footer-bottom">
      <div style="width: 175px; text-align: left;">
        @if (!empty($logos['paid']))
          <img src="{{ $logos['paid'] }}" alt="PAID" style="width: 145px; height: auto; margin-left: 8px; margin-bottom: 4px;">
        @endif
        <div style="border-top: 1.2px solid #333; padding-top: 4px; text-align: center; font-size: 8.2pt; color: #6B7280;">
          Receptionist Signature
        </div>
      </div>
    </div>
  </div>

{{-- =========================================================================
     22. GECHO INN COUNTRY (JEPARA)
     ========================================================================= --}}
@else
  <div class="inv-font-verdana" style="padding: 4mm 6mm; font-size: 8.2pt;">
    <table style="margin-bottom: 6px;">
      <tr>
        <td style="width: 13%;">
          @if (!empty($logos['main']))
            <img src="{{ $logos['main'] }}" alt="Gecho Inn Country" style="width: 62px; height: 62px;">
          @endif
        </td>
        <td style="width: 87%; padding-left: 6px;">
          <div style="font-size: 11.5pt; font-weight: bold; margin-bottom: 2px;">Gecho Inn Country</div>
          <div style="font-size: 7.8pt; line-height: 1.32;">
            Jl. Moliki, Ngesong, Kecapi, Kec. Tahunan<br>
            Kabupaten Jepara, Jawa Tengah<br>
            0882 0076 11380
          </div>
        </td>
      </tr>
    </table>

    <div style="text-align: center; font-size: 8.8pt; font-weight: bold; margin: 8px 0 10px 0;">
      INVOICE CHECK OUT
    </div>

    <div style="border-top: 1px solid #dddddd; padding-top: 8px;">
      <table>
        <tr>
          <!-- Kolom Kiri -->
          <td style="width: 48%; padding-right: 12px;">
            <table style="font-size: 8.1pt;">
              <tr><td style="width: 47%; padding: 2px 0;">Nomor Check In</td><td style="width: 5%;">:</td><td>{{ $folio['invoice_no'] }}</td></tr>
              <tr><td style="padding: 2px 0;">Tgl Check In - Jam</td><td>:</td><td>{{ $folio['arr_gecho'] }}</td></tr>
              <tr><td style="padding: 2px 0 8px 0;">Tgl Check Out - Jam</td><td style="padding-bottom: 8px;">:</td><td style="padding-bottom: 8px;">{{ $folio['dep_gecho'] }}</td></tr>
              <tr><td colspan="3" style="border-top: 1px solid #999; height: 8px;"></td></tr>
              <tr><td style="padding: 2px 0;">Jenis Kamar - Nomor</td><td>:</td><td>{{ $folio['room_type'] ?: 'DELUXE KING SUITE' }} - {{ $folio['room_no'] }}</td></tr>
              <tr><td style="padding: 2px 0 8px 0;">Lantai</td><td style="padding-bottom: 8px;">:</td><td style="padding-bottom: 8px;">{{ $folio['lantai_gecho'] }}</td></tr>
              <tr><td colspan="3" style="border-top: 1px solid #999; height: 8px;"></td></tr>
              <tr><td style="padding: 2px 0;">Nama Tamu</td><td>:</td><td>{{ $folio['guest_name'] }}</td></tr>
              <tr><td style="padding: 2px 0;">Jml Dewasa &amp; Anak</td><td>:</td><td>{{ max(2, (int) $folio['adults']) }} &amp; 0</td></tr>
            </table>
          </td>

          <td style="width: 6%;"></td>

          <!-- Kolom Kanan -->
          <td style="width: 46%;">
            <table style="font-size: 8.1pt;">
              <tr><td style="width: 62%; padding: 2px 0;">Lama Tinggal (hari)</td><td style="width: 5%;">:</td><td style="width: 33%;">{{ $folio['nights_count'] }}</td></tr>
              <tr><td style="padding: 2px 0;">Harga Kamar</td><td>:</td><td style="text-align: right;">{{ number_format($folio['rate'], 0, '.', ',') }}</td></tr>
              <tr><td style="padding: 2px 0;">Discount Rp</td><td>:</td><td style="text-align: right;">0</td></tr>
              <tr><td style="padding: 2px 0 6px 0;">Harga Kamar</td><td style="padding-bottom: 6px;">:</td><td style="text-align: right; border-bottom: 1px solid #aaa; padding-bottom: 6px;">{{ number_format($folio['rate'], 0, '.', ',') }}</td></tr>

              <tr><td style="padding: 6px 0 2px 0;">Total Harga</td><td style="padding-top: 6px;">:</td><td style="text-align: right; padding-top: 6px;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td></tr>
              <tr><td style="padding: 2px 0 6px 0;">Extra Bed</td><td style="padding-bottom: 6px;">:</td><td style="text-align: right; border-bottom: 1px solid #ddd; padding-bottom: 6px;">0</td></tr>

              <tr><td style="padding: 6px 0 2px 0;">Sub Total</td><td style="padding-top: 6px;">:</td><td style="text-align: right; padding-top: 6px;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td></tr>
              <tr><td style="padding: 2px 0;">PPN 0 %</td><td>:</td><td style="text-align: right;">0</td></tr>
              <tr><td style="padding: 2px 0 6px 0;">Service Charge 0 %</td><td style="padding-bottom: 6px;">:</td><td style="text-align: right; border-bottom: 1px solid #ddd; padding-bottom: 6px;">0</td></tr>

              <tr><td style="padding: 6px 0 2px 0;">Total</td><td style="padding-top: 6px;">:</td><td style="text-align: right; padding-top: 6px;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td></tr>
              <tr><td style="padding: 2px 0 6px 0;">Rounding</td><td style="padding-bottom: 6px;">:</td><td style="text-align: right; border-bottom: 1px solid #ddd; padding-bottom: 6px;">0</td></tr>

              <tr><td style="padding: 6px 0 2px 0;">Grand Total</td><td style="padding-top: 6px;">:</td><td style="text-align: right; padding-top: 6px;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td></tr>
              <tr><td style="padding: 2px 0;">Dibayar/Deposit</td><td>:</td><td style="text-align: right;">{{ number_format($folio['total_amount'], 0, '.', ',') }}</td></tr>
              <tr><td style="padding: 2px 0 6px 0;">Kurang</td><td style="padding-bottom: 6px;">:</td><td style="text-align: right; padding-bottom: 6px;">0</td></tr>

              <tr><td colspan="3" style="border-top: 1px solid #ddd; height: 6px;"></td></tr>
              <tr><td style="padding: 2px 0 8px 0;">Status Bayar</td><td style="padding-bottom: 8px;">:</td><td style="padding-bottom: 8px;">Lunas</td></tr>
            </table>
          </td>
        </tr>
      </table>
    </div>

    <div class="inv-footer-bottom-tight">
      <div style="border-top: 1px solid #dddddd; margin-top: 6px; padding-top: 16px;">
        <table style="font-size: 8.2pt;">
          <tr>
            <td style="width: 50%; text-align: center;">
              <div style="margin-bottom: 58px;">Guest</div>
              <div style="border-top: 1px solid #000; width: 48%; margin: 0 auto;">&nbsp;</div>
            </td>
            <td style="width: 50%; text-align: center;">
              <div style="margin-bottom: 58px;">TTD</div>
              <div style="border-top: 1px solid #000; width: 48%; margin: 0 auto;">&nbsp;</div>
            </td>
          </tr>
        </table>
      </div>
    </div>
  </div>
@endif
