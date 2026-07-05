<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Konsultasi</title>
    <style>
        /* 1. Reset Global - Dompdf Safe */
        html, body {
            margin: 0;
            padding: 0;
            height: auto; /* JANGAN PERNAH gunakan 100% atau 100vh */
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10px;
            color: #1E293B;
            line-height: 1.3;
        }
        
        @page {
            size: A4 landscape;
            margin: 1.2cm 1cm 1.6cm 1cm;
        }

        /* 2. Footer Styling - Menggunakan position fixed yang aman */
        .footer {
            display: block;
            position: fixed;
            bottom: -1.0cm;
            left: 0px;
            right: 0px;
            height: 0.8cm;
            font-size: 8px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
            padding-top: 4px;
        }
        .page-number:after {
            content: "Halaman " counter(page);
        }

        /* 3. Manajemen Tabel & Page Break */
        table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto; /* Izinkan tabel mengalir antar halaman */
        }
        
        tr {
            page-break-inside: auto; /* Izinkan pemisahan baris normal dan hindari bug 1 baris per halaman */
            page-break-after: auto;
        }

        /* Header / Kop Laporan */
        .report-header {
            margin-bottom: 15px;
            border-bottom: 2px solid #1A56DB;
        }
        .report-header td {
            vertical-align: middle;
            padding-bottom: 8px;
        }
        .brand-title {
            font-size: 18px;
            font-weight: bold;
            color: #1A56DB;
        }
        .report-subtitle {
            font-size: 12px;
            font-weight: bold;
            color: #1E293B;
            margin-top: 2px;
        }
        .meta-info {
            text-align: right;
            font-size: 9px;
            color: #475569;
        }
        
        /* Filter Information Table */
        .filter-table {
            margin-bottom: 15px;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
        }
        .filter-table td {
            font-size: 9px;
            color: #475569;
            padding: 6px 10px;
        }

        /* Summary Metrik Table */
        .summary-table {
            margin-bottom: 15px;
        }
        .summary-table td {
            width: 16.66%;
            border: 1px solid #CBD5E1;
            padding: 8px 6px;
            text-align: center;
            background-color: #FFFFFF;
        }
        .summary-label {
            font-size: 8px;
            text-transform: uppercase;
            font-weight: bold;
            color: #64748B;
        }
        .summary-val {
            font-size: 12px;
            font-weight: bold;
            color: #1A56DB;
            margin-top: 2px;
        }

        /* Data Table - MENGGUNAKAN FIXED LAYOUT */
        .data-table {
            table-layout: fixed; /* Memaksa kolom mengikuti width % */
            margin-top: 5px;
        }
        .data-table th {
            background-color: #1A56DB;
            color: #FFFFFF;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
            padding: 6px 8px;
            border: 1px solid #CBD5E1;
            text-align: left;
        }
        
        /* Mengamankan Sel Tabel dari Div & Teks Panjang */
        .data-table td {
            padding: 6px 8px;
            border: 1px solid #CBD5E1;
            vertical-align: top;
            font-size: 9px;
            word-wrap: break-word;
            word-break: break-all;
        }
        .data-table tr:nth-child(even) {
            background-color: #F8FAFC;
        }
        
        thead {
            display: table-header-group; /* Munculkan header lagi jika tabel pindah halaman */
        }
        
        /* Helper styles */
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .booking-code {
            font-family: monospace;
            font-weight: bold;
            color: #1E293B;
            font-size: 9px;
        }
        
        /* Badge Menggunakan Standar Inline Text (Aman Bagi Dompdf) */
        .status-badge {
            display: inline;
            padding: 1px 4px;
            font-size: 8px;
            font-weight: bold;
            border-radius: 2px;
        }
        .status-success { background-color: #DEF7EC; color: #03543F; }
        .status-pending { background-color: #FEF08A; color: #713F12; }
        .status-cancelled { background-color: #FDE8E8; color: #9B1C1C; }
        .status-default { background-color: #E5E7EB; color: #374151; }
    </style>
</head>
<body>

    <div class="footer">
        <table style="width: 100%; border: none; padding: 0; margin: 0; background: transparent;">
            <tr style="background: transparent; page-break-inside: auto;">
                <td style="border: none; padding: 0; text-align: left; color: #64748B; font-size: 8px; background: transparent; vertical-align: middle;">
                    Konekto - Laporan Konsultasi Internal
                </td>
                <td style="border: none; padding: 0; text-align: right; color: #64748B; font-size: 8px; background: transparent; vertical-align: middle;" class="page-number"></td>
            </tr>
        </table>
    </div>

    <table class="report-header">
        <tr>
            <td>
                <span class="brand-title">KONEKTO</span><br>
                <span class="report-subtitle">LAPORAN DATA KONSULTASI</span>
            </td>
            <td class="meta-info">
                <strong>Dicetak Oleh:</strong> Administrator<br>
                <strong>Waktu Cetak:</strong> {{ $dateExported }}
            </td>
        </tr>
    </table>

    <table class="filter-table">
        <tr>
            <td width="33%">
                <strong>Periode Laporan:</strong> 
                {{ !empty($filters['from']) ? \Carbon\Carbon::parse($filters['from'])->format('d M Y') : 'Awal' }} 
                s/d 
                {{ !empty($filters['to']) ? \Carbon\Carbon::parse($filters['to'])->format('d M Y') : 'Hari Ini' }}
            </td>
            <td width="33%">
                <strong>Status Konsultasi:</strong> 
                {{ !empty($filters['status']) ? ucfirst($filters['status']) : 'Semua Status' }}
            </td>
            <td width="34%">
                <strong>Kata Kunci:</strong> 
                {{ !empty($filters['search']) ? $filters['search'] : '-' }}
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <span class="summary-label">Total Konsultasi</span><br>
                <span class="summary-val">{{ $summary['totalConsultations'] }}</span>
            </td>
            <td>
                <span class="summary-label">Selesai</span><br>
                <span class="summary-val">{{ $summary['completedConsultations'] }}</span>
            </td>
            <td>
                <span class="summary-label">Transaksi Paid</span><br>
                <span class="summary-val">{{ $summary['paidTransactions'] }}</span>
            </td>
            <td>
                <span class="summary-label">Gross Revenue</span><br>
                <span class="summary-val" style="font-size: 10px;">IDR {{ number_format($summary['grossRevenue'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Net Platform Fee</span><br>
                <span class="summary-val" style="font-size: 10px;">IDR {{ number_format($summary['netPlatformFee'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Expert Earnings</span><br>
                <span class="summary-val" style="font-size: 10px;">IDR {{ number_format($summary['expertEarnings'], 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="12%">Kode Booking</th>
                <th width="20%">Skill / Judul</th>
                <th width="16%">Klien</th>
                <th width="16%">Konsultan</th>
                <th width="14%">Waktu</th>
                <th width="9%" class="text-center">Status</th>
                <th width="9%" class="text-center">Pembayaran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($appointments as $index => $appointment)
                @php
                    $statusClass = 'status-default';
                    $status = strtolower($appointment->status?->value ?? '');
                    if (in_array($status, ['completed', 'success', 'paid'])) {
                        $statusClass = 'status-success';
                    } elseif (in_array($status, ['pending', 'waiting', 'requested'])) {
                        $statusClass = 'status-pending';
                    } elseif (in_array($status, ['cancelled', 'rejected', 'refunded', 'failed'])) {
                        $statusClass = 'status-cancelled';
                    }

                    $paymentStatusClass = 'status-default';
                    $paymentStatus = strtolower($appointment->transaction?->payment_status?->value ?? '');
                    if (in_array($paymentStatus, ['completed', 'success', 'paid'])) {
                        $paymentStatusClass = 'status-success';
                    } elseif (in_array($paymentStatus, ['pending', 'waiting', 'requested'])) {
                        $paymentStatusClass = 'status-pending';
                    } elseif (in_array($paymentStatus, ['cancelled', 'rejected', 'refunded', 'failed'])) {
                        $paymentStatusClass = 'status-cancelled';
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="booking-code">{{ $appointment->bookingCode() }}</td>
                    <td>{{ $appointment->skill?->name ?? $appointment->title ?? '-' }}</td>
                    <td>
                        <span class="font-bold">{{ $appointment->user?->name ?? '-' }}</span><br>
                        <span style="font-size: 7.5px; color: #64748B;">{{ $appointment->user?->email }}</span>
                    </td>
                    <td>
                        <span class="font-bold">{{ $appointment->expert?->user?->name ?? '-' }}</span><br>
                        <span style="font-size: 7.5px; color: #64748B;">{{ $appointment->expert?->user?->email }}</span>
                    </td>
                    <td>
                        <span>{{ $appointment->appointment_date?->format('d M Y') ?? '-' }}</span><br>
                        <span style="font-size: 7.5px; color: #64748B;">{{ $appointment->start_time ?? '' }}-{{ $appointment->end_time ?? '' }} ({{ $appointment->duration_minutes ?? 0 }}m)</span>
                    </td>
                    <td class="text-center">
                        <span class="status-badge {{ $statusClass }}">
                            {{ $appointment->status?->label() ?? $appointment->status }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if($appointment->transaction?->payment_status)
                            <span class="status-badge {{ $paymentStatusClass }}">
                                {{ $appointment->transaction->payment_status->label() }}
                            </span>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 15px; color: #64748B;">
                        Tidak ada data konsultasi ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>