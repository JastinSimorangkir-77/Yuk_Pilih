<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40"
      lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil — {{ $poll->title }}</title>
    <!--[if gte mso 9]>
    <xml>
        <w:WordDocument>
            <w:View>Print</w:View>
            <w:Zoom>100</w:Zoom>
            <w:DoNotOptimizeForBrowser/>
        </w:WordDocument>
    </xml>
    <![endif]-->
    <style>
        @page WordSection1 {
            size: A4 portrait;
            margin: 1.8cm 1.8cm 1.8cm 1.8cm;
        }
        div.WordSection1 { page: WordSection1; }
        body {
            font-family: 'Segoe UI', Calibri, Arial, sans-serif;
            font-size: 10pt;
            color: #1F2937;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-bar {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px solid #0F766E;
            margin-bottom: 16pt;
        }
        .header-bar td {
            padding-bottom: 10pt;
            vertical-align: bottom;
        }
        .brand-title {
            font-size: 17pt;
            font-weight: bold;
            color: #0F766E;
            margin: 0;
            letter-spacing: -0.3pt;
        }
        .brand-sub {
            font-size: 9pt;
            color: #4B5563;
            margin: 2pt 0 0 0;
        }
        .doc-label {
            text-align: right;
            font-size: 8.5pt;
            color: #6B7280;
            line-height: 1.4;
        }
        .doc-badge {
            display: inline-block;
            background-color: #0F766E;
            color: #FFFFFF;
            font-size: 8pt;
            font-weight: bold;
            padding: 3pt 8pt;
            letter-spacing: 0.5pt;
            margin-bottom: 4pt;
        }
        .report-title {
            font-size: 14pt;
            font-weight: bold;
            color: #111827;
            margin: 0 0 4pt 0;
        }
        .report-desc {
            font-size: 9.5pt;
            color: #4B5563;
            margin: 0 0 14pt 0;
        }
        .section-heading {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0F766E;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            border-bottom: 1pt solid #CCFBF1;
            padding-bottom: 3pt;
            margin: 16pt 0 8pt 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .meta-table td {
            padding: 5pt 8pt;
            border: 0.5pt solid #E5E7EB;
            font-size: 9.2pt;
            vertical-align: top;
        }
        .meta-label {
            width: 28%;
            background-color: #F9FAFB;
            font-weight: bold;
            color: #374151;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6pt 0;
            margin: 6pt -6pt 10pt -6pt;
        }
        .kpi-box {
            width: 25%;
            background-color: #F9FAFB;
            border: 0.75pt solid #E5E7EB;
            border-top: 2.5pt solid #0F766E;
            padding: 8pt 10pt;
            text-align: center;
        }
        .kpi-label {
            font-size: 7.8pt;
            color: #6B7280;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
            margin: 0 0 3pt 0;
        }
        .kpi-value {
            font-size: 14pt;
            font-weight: bold;
            color: #111827;
            margin: 0;
        }
        .kpi-sub {
            font-size: 7.8pt;
            color: #6B7280;
            margin: 2pt 0 0 0;
        }
        .outcome-box {
            width: 100%;
            border-collapse: collapse;
            background-color: #F0FDFA;
            border: 1pt solid #99F6E4;
            margin-bottom: 12pt;
        }
        .outcome-box td {
            padding: 8pt 12pt;
            font-size: 9.5pt;
        }
        .result-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4pt;
        }
        .result-table th {
            background-color: #0F766E;
            color: #FFFFFF;
            font-size: 8.8pt;
            font-weight: bold;
            padding: 7pt 8pt;
            border: 0.5pt solid #0F766E;
            text-align: left;
        }
        .result-table td {
            padding: 7pt 8pt;
            border: 0.5pt solid #D1D5DB;
            font-size: 9.2pt;
            vertical-align: middle;
        }
        .result-table tr.alt td {
            background-color: #F9FAFB;
        }
        .result-table tr.winner td {
            background-color: #F0FDFA;
        }
        .result-table tfoot td {
            background-color: #F3F4F6;
            font-weight: bold;
            color: #111827;
            border-top: 1.5pt solid #0F766E;
        }
        .bar-track {
            width: 100%;
            height: 8pt;
            background-color: #E5E7EB;
            border: none;
        }
        .bar-fill-win {
            height: 8pt;
            background-color: #0F766E;
        }
        .bar-fill {
            height: 8pt;
            background-color: #64748B;
        }
        .badge-win {
            background-color: #DCFCE7;
            color: #166534;
            font-size: 8pt;
            font-weight: bold;
            padding: 2pt 6pt;
            border: 0.5pt solid #86EFAC;
        }
        .badge-tie {
            background-color: #FEF3C7;
            color: #92400E;
            font-size: 8pt;
            font-weight: bold;
            padding: 2pt 6pt;
            border: 0.5pt solid #FCD34D;
        }
        .note-box {
            width: 100%;
            border-collapse: collapse;
            background-color: #F9FAFB;
            border-left: 3pt solid #0F766E;
            border-top: 0.5pt solid #E5E7EB;
            border-right: 0.5pt solid #E5E7EB;
            border-bottom: 0.5pt solid #E5E7EB;
            margin-top: 6pt;
        }
        .note-box td {
            padding: 8pt 10pt;
            font-size: 8.6pt;
            color: #4B5563;
            line-height: 1.5;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26pt;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 9.2pt;
            color: #1F2937;
            padding: 0 12pt;
        }
        .sig-space {
            height: 52pt;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }
        .sig-role {
            font-size: 8.5pt;
            color: #6B7280;
            margin: 2pt 0 0 0;
        }
        .footer-note {
            margin-top: 22pt;
            padding-top: 6pt;
            border-top: 0.5pt solid #D1D5DB;
            font-size: 7.8pt;
            color: #6B7280;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="WordSection1">
    {{-- Header --}}
    <table class="header-bar">
        <tr>
            <td style="width: 65%;">
                <p class="brand-title">Yuk_Pilih</p>
                <p class="brand-sub">SMK Bina Mandiri Multimedia &bull; Sistem Pemungutan Suara Anonim</p>
            </td>
            <td class="doc-label" style="width: 35%;">
                <span class="doc-badge">LAPORAN RESMI</span><br>
                Kode: <strong>{{ $reportCode }}</strong><br>
                Dicetak: {{ $now->translatedFormat('d F Y, H:i') }} WIB
            </td>
        </tr>
    </table>

    {{-- Title --}}
    <p class="report-title">{{ $poll->title }}</p>
    @if ($poll->description)
        <p class="report-desc">{{ $poll->description }}</p>
    @endif

    {{-- Section A --}}
    <p class="section-heading">A. Informasi Jajak Pendapat</p>
    <table class="meta-table">
        <tr>
            <td class="meta-label">Judul Jajak Pendapat</td>
            <td>{{ $poll->title }}</td>
        </tr>
        <tr>
            <td class="meta-label">Status Pemungutan Suara</td>
            <td><strong>{{ $poll->isEnded() ? 'Selesai (Hasil Final)' : 'Sedang Berjalan (Hasil Sementara)' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Batas Waktu Pemilihan</td>
            <td>{{ $poll->deadline->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td class="meta-label">Penyelenggara / Pembuat</td>
            <td>{{ $poll->creator->name ?? 'Administrator' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Waktu Cetak &amp; Pencetak</td>
            <td>{{ $now->translatedFormat('d F Y, H:i:s') }} WIB &bull; {{ $actor->name }} ({{ $actor->roleLabel() }})</td>
        </tr>
    </table>

    {{-- Section B --}}
    <p class="section-heading">B. Ringkasan Partisipasi &amp; Hasil</p>
    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <p class="kpi-label">Total Suara Masuk</p>
                <p class="kpi-value">{{ $calculated['total_votes'] }}</p>
                <p class="kpi-sub">Suara sah anonim</p>
            </td>
            <td class="kpi-box">
                <p class="kpi-label">Akun Terdaftar</p>
                <p class="kpi-value">{{ $calculated['total_eligible_voters'] }}</p>
                <p class="kpi-sub">Total pengguna</p>
            </td>
            <td class="kpi-box">
                <p class="kpi-label">Partisipasi</p>
                <p class="kpi-value">{{ number_format($calculated['participation_rate'], 1) }}%</p>
                <p class="kpi-sub">Rasio kehadiran</p>
            </td>
            <td class="kpi-box">
                <p class="kpi-label">Jumlah Pilihan</p>
                <p class="kpi-value">{{ count($calculated['ranked_results']) }}</p>
                <p class="kpi-sub">Opsi tersedia</p>
            </td>
        </tr>
    </table>

    <table class="outcome-box">
        <tr>
            <td>
                <strong style="color: #0F766E;">{{ $poll->isEnded() ? 'HASIL AKHIR:' : 'POSISI SEMENTARA:' }}</strong>
                &nbsp;{{ $outcomeSummary }}
            </td>
        </tr>
    </table>

    {{-- Section C --}}
    <p class="section-heading">C. Rincian Perolehan Suara (Berdasarkan Peringkat)</p>
    <table class="result-table">
        <thead>
            <tr>
                <th style="width: 10%; text-align: center;">Rank</th>
                <th style="width: 38%;">Opsi Pilihan</th>
                <th style="width: 12%; text-align: right;">Suara</th>
                <th style="width: 12%; text-align: right;">Persen</th>
                <th style="width: 16%;">Distribusi</th>
                <th style="width: 12%; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($calculated['ranked_results'] as $i => $row)
                @php
                    $isLeaderRow = $row['is_leading'] && $row['total_votes'] > 0;
                    $rowClass = $isLeaderRow ? 'winner' : ($i % 2 === 1 ? 'alt' : '');
                    $barPct = max(0, min(100, (int) round($row['percentage'])));
                @endphp
                <tr class="{{ $rowClass }}">
                    <td style="text-align: center; font-weight: bold;">#{{ $row['rank'] }}</td>
                    <td style="font-weight: {{ $isLeaderRow ? 'bold' : 'normal' }};">{{ $row['label'] }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $row['total_votes'] }}</td>
                    <td style="text-align: right;">{{ number_format($row['percentage'], 1) }}%</td>
                    <td>
                        <table style="width: 100%; border-collapse: collapse; border: none;">
                            <tr>
                                @if ($barPct > 0)
                                    <td class="{{ $isLeaderRow ? 'bar-fill-win' : 'bar-fill' }}" style="width: {{ $barPct }}%; padding: 0; border: none; font-size: 1pt;">&nbsp;</td>
                                @endif
                                @if ($barPct < 100)
                                    <td class="bar-track" style="width: {{ 100 - $barPct }}%; padding: 0; border: none; font-size: 1pt;">&nbsp;</td>
                                @endif
                            </tr>
                        </table>
                    </td>
                    <td style="text-align: center;">
                        @if ($isLeaderRow)
                            <span class="{{ $row['is_tie'] ? 'badge-tie' : 'badge-win' }}">{{ $row['status'] }}</span>
                        @else
                            <span style="color: #9CA3AF;">&mdash;</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align: right;">TOTAL KESELURUHAN</td>
                <td style="text-align: right;">{{ $calculated['total_votes'] }}</td>
                <td style="text-align: right;">{{ $calculated['total_votes'] > 0 ? '100.0%' : '0.0%' }}</td>
                <td colspan="2" style="text-align: center; font-size: 8.2pt; color: #4B5563;">
                    {{ $poll->isEnded() ? 'FINAL' : 'SEMENTARA' }}
                </td>
            </tr>
        </tfoot>
    </table>

    {{-- Section D --}}
    <p class="section-heading">D. Catatan Integritas &amp; Pengesahan</p>
    <table class="note-box">
        <tr>
            <td>
                <strong>1. Kerahasiaan Suara:</strong> Laporan ini bersifat anonim. Identitas pemilih dan pilihan pribadinya tidak pernah disimpan dalam laporan maupun ditampilkan kepada administrator.<br>
                <strong>2. Validasi Anti-Duplikasi:</strong> Setiap akun hanya diizinkan memberikan 1 (satu) suara sah per jajak pendapat melalui penguncian unik pada tingkat basis data.<br>
                <strong>3. Acuan Waktu:</strong> Seluruh batas waktu dan pencatatan laporan mengacu pada zona waktu server resmi <em>Asia/Jakarta (WIB)</em>.
            </td>
        </tr>
    </table>

    <table class="sig-table">
        <tr>
            <td>
                <p style="margin: 0;">Mengetahui,</p>
                <p class="sig-space">&nbsp;</p>
                <p class="sig-name">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
                <p class="sig-role">Panitia / Pimpinan</p>
            </td>
            <td>
                <p style="margin: 0;">Penanggung Jawab,</p>
                <p class="sig-space">&nbsp;</p>
                <p class="sig-name">&nbsp;&nbsp;{{ $actor->name }}&nbsp;&nbsp;</p>
                <p class="sig-role">{{ $actor->roleLabel() }}</p>
            </td>
        </tr>
    </table>

    <p class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh sistem <strong>Yuk_Pilih</strong> &bull; SMK Bina Mandiri Multimedia &bull; {{ $reportCode }}
    </p>
</div>
</body>
</html>
