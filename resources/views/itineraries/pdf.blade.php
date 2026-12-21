<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $itinerary->title }} — Ringkasan Itinerary Tripin</title>
    <style>
        @page {
            margin: 24px 28px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
        }
        .header {
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 10px;
            font-weight: bold;
            color: #059669;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
            margin: 4px 0;
        }
        .meta {
            font-size: 10px;
            color: #64748b;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 16px -8px;
        }
        .kpi-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
            width: 25%;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
        }
        .kpi-value.emerald {
            color: #047857;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin: 16px 0 8px 0;
            padding-bottom: 4px;
            border-bottom: 1px solid #e2e8f0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 9px;
            text-transform: uppercase;
            text-align: left;
            padding: 7px 8px;
            border: 1px solid #cbd5e1;
        }
        table.data-table td {
            padding: 7px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .day-header {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 8px 10px;
            margin-top: 12px;
            margin-bottom: 6px;
            font-weight: bold;
            color: #065f46;
            font-size: 12px;
        }
        .day-meta {
            font-size: 10px;
            font-weight: normal;
            color: #047857;
            float: right;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            background-color: #f1f5f9;
            color: #334155;
        }
        .route-note {
            font-size: 9px;
            color: #4338ca;
            margin-top: 2px;
        }
        .item-note {
            font-size: 9px;
            color: #047857;
            margin-top: 3px;
        }
        .footer {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Tripin Travel Planner • Ringkasan Itinerary</div>
        <div class="title">{{ $itinerary->title }}</div>
        <div class="meta">
            Wisatawan: {{ $itinerary->user->name ?? 'Pengguna Tripin' }}
            @if($itinerary->start_date)
                &nbsp;|&nbsp; Tanggal: {{ $itinerary->start_date->format('d M Y') }}
                @if($itinerary->end_date)
                    - {{ $itinerary->end_date->format('d M Y') }}
                @endif
            @endif
            &nbsp;|&nbsp; Dicetak: {{ $generatedAt->format('d M Y H:i') }}
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <div class="kpi-label">Total Destinasi</div>
                <div class="kpi-value">{{ $itinerary->items->count() }} Tempat</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Total Hari</div>
                <div class="kpi-value">{{ count($dayRoutes) }} Hari</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Total Jarak &amp; Waktu</div>
                <div class="kpi-value">{{ $budgetBreakdown['total_distance'] }} km (~{{ $budgetBreakdown['total_travel_minutes'] }} mnt)</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Total Estimasi Budget</div>
                <div class="kpi-value emerald">Rp {{ number_format($budgetBreakdown['total_budget'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Budget Breakdown per Kategori</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Kategori Anggaran</th>
                <th class="text-right">Estimasi Biaya</th>
                <th class="text-right">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @foreach($budgetBreakdown['by_category'] as $cat)
                <tr>
                    <td>{{ $cat['label'] }}</td>
                    <td class="text-right">Rp {{ number_format($cat['amount'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $cat['percentage'] }}%</td>
                </tr>
            @endforeach
            <tr>
                <td><strong>Total Keseluruhan</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($budgetBreakdown['total_budget'], 0, ',', '.') }}</strong></td>
                <td class="text-right"><strong>100%</strong></td>
            </tr>
        </tbody>
    </table>

    @if($itinerary->expenses->count() > 0)
        <div class="section-title">Pengeluaran Tambahan</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Keterangan</th>
                    <th>Kategori</th>
                    <th>Waktu</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($itinerary->expenses as $expense)
                    <tr>
                        <td>{{ $expense->title }}</td>
                        <td><span class="badge">{{ $budgetCategories[$expense->category] ?? $expense->category }}</span></td>
                        <td>{{ $expense->day_number ? 'Hari ke-' . $expense->day_number : 'Umum' }}</td>
                        <td class="text-right">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">Jadwal Perjalanan &amp; Rute Harian</div>
    @forelse($dayRoutes as $day => $data)
        <div class="day-header">
            Hari ke-{{ $day }}
            <span class="day-meta">
                Budget: Rp {{ number_format($data['day_budget'], 0, ',', '.') }}
                @if($data['total_distance'] > 0)
                    | Jarak: {{ $data['total_distance'] }} km (~{{ $data['total_travel_minutes'] }} mnt)
                @endif
            </span>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6%;">#</th>
                    <th style="width: 38%;">Destinasi</th>
                    <th style="width: 20%;">Kategori Budget</th>
                    <th class="text-right" style="width: 18%;">Estimasi Biaya</th>
                    <th style="width: 18%;">Perpindahan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $item)
                    <tr>
                        <td>{{ $item->order_in_day }}</td>
                        <td>
                            <strong>{{ $item->destination->name ?? '-' }}</strong>
                            <div class="meta">{{ $item->destination->location_name ?? '' }}</div>
                            @if($item->notes)
                                <div class="item-note">Catatan: {{ $item->notes }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge">{{ $budgetCategories[$item->budget_category ?? 'tiket'] ?? 'Tiket & Masuk' }}</span>
                            @if($item->custom_budget !== null)
                                <div class="meta">(Custom)</div>
                            @endif
                        </td>
                        <td class="text-right">Rp {{ number_format($item->effective_budget, 0, ',', '.') }}</td>
                        <td>
                            @if(isset($data['routes'][$item->id]) && $data['routes'][$item->id])
                                <div class="route-note">
                                    {{ $data['routes'][$item->id]['distance_km'] }} km
                                    (~{{ $data['routes'][$item->id]['travel_minutes'] }} mnt)
                                </div>
                            @else
                                <span class="meta">Titik Awal</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="meta">Belum ada destinasi yang ditambahkan ke itinerary ini.</p>
    @endforelse

    @if($aiEnabled && !empty($aiAnalysis))
        <div class="section-title">Packing List &amp; Catatan Trippin Assistant</div>
        <div style="border: 1px solid #c4b5fd; background: #f5f3ff; padding: 10px 12px; margin-bottom: 12px;">
            <p style="margin: 0 0 6px 0; font-size: 10px;">
                <strong>Evaluasi Jadwal ({{ $aiAnalysis['schedule_status'] ?? 'Ideal' }} - Skor {{ $aiAnalysis['schedule_score'] ?? 80 }}/100):</strong>
                {{ $aiAnalysis['summary'] ?? '' }}
            </p>
            @if(!empty($aiAnalysis['packing_list']))
                <div style="font-size: 10px; font-weight: bold; color: #5b21b6; margin-bottom: 4px;">Checklist Barang Bawaan:</div>
                <ul style="margin: 0; padding-left: 16px; font-size: 10px;">
                    @foreach($aiAnalysis['packing_list'] as $packItem)
                        <li style="margin-bottom: 2px;">[ ] {{ $packItem }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="footer">
        Dokumen ini dibuat otomatis oleh Tripin Travel Planner.
    </div>
</body>
</html>
