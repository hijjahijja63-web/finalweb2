<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Pendapatan Laundry</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 20px;
            font-size: 14px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #3490dc;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            color: #1a202c;
            font-size: 24px;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #718096;
        }
        .meta-info {
            margin-bottom: 20px;
            color: #4a5568;
        }
        .meta-info table {
            width: 100%;
        }
        .meta-info td {
            padding: 4px 0;
        }
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table.report-table th, table.report-table td {
            border: 1px solid #e2e8f0;
            padding: 10px;
            text-align: left;
        }
        table.report-table th {
            background-color: #ebf8ff;
            color: #2b6cb0;
            font-weight: bold;
        }
        table.report-table tr:nth-child(even) {
            background-color: #f7fafc;
        }
        .total-row {
            font-weight: bold;
            background-color: #edf2f7 !important;
            color: #2d3748;
        }
        .right {
            text-align: right;
        }
        .footer {
            margin-top: 40px;
            text-align: right;
            font-size: 12px;
            color: #a0aec0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan Pendapatan Laundry</h1>
        <p>Sistem Manajemen Laundry Terintegrasi</p>
    </div>

    <div class="meta-info">
        <table>
            <tr>
                <td style="width: 20%;"><strong>Periode Laporan</strong></td>
                <td>: {{ \Carbon\Carbon::parse($date_from)->format('d-M-Y') }} s/d {{ \Carbon\Carbon::parse($date_to)->format('d-M-Y') }}</td>
            </tr>
            <tr>
                <td><strong>Tanggal Cetak</strong></td>
                <td>: {{ now()->format('d-M-Y H:i') }}</td>
            </tr>
        </table>
    </div>

    <table class="report-table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="right">Jumlah Transaksi</th>
                <th class="right">Pendapatan (Uang Masuk)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report_data as $row)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($row['date'])->format('d-M-Y') }}</td>
                    <td class="right">{{ $row['total_orders'] }}</td>
                    <td class="right">Rp {{ number_format($row['revenue'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>TOTAL</td>
                <td class="right">{{ $overall_total_orders }}</td>
                <td class="right">Rp {{ number_format($overall_total_revenue, 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>Laporan ini digenerate secara otomatis oleh sistem.</p>
    </div>
</body>
</html>
