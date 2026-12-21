<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak: {{ $itinerary->title }} — Tripin</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
            background: #f8fafc;
            margin: 0;
            padding: 24px;
            font-size: 13px;
            line-height: 1.5;
        }
        .sheet {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 32px;
        }
        .toolbar {
            max-width: 900px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
        }
        .btn-primary {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
        }
        .header {
            border-bottom: 2px solid #059669;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .brand {
            font-size: 11px;
            font-weight: 800;
            color: #059669;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        h1 {
            margin: 4px 0 6px 0;
            font-size: 24px;
            color: #0f172a;
        }
        .meta {
            color: #64748b;
            font-size: 12px;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .kpi-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
        }
        .kpi-label {
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
        }
        .kpi-value {
            font-size: 15px;
            font-weight: 800;
            margin-top: 4px;
            color: #0f172a;
        }
        .kpi-value.emerald {
            color: #047857;
        }
        h2 {
            font-size: 15px;
            margin: 22px 0 10px 0;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f1f5f9;
            font-size: 11px;
            text-transform: uppercase;
            color: #334155;
        }
        .text-right {
            text-align: right;
        }
        .day-banner {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 8px 12px;
            margin: 16px 0 8px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            color: #065f46;
        }
        .coords {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            color: #475569;
        }
        .note {
            font-size: 11px;
            color: #047857;
            margin-top: 3px;
        }
        .route-info {
            font-size: 11px;
            color: #4338ca;
            font-weight: 600;
        }
        .footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }
        @media screen and (max-width: 40rem) {
            body {
                padding: 12px;
                overflow-wrap: anywhere;
            }
            .sheet { padding: 14px; }
            .toolbar, .day-banner { flex-wrap: wrap; }
            .btn { min-height: 44px; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            table {
                display: block;
                overflow-x: auto;
                overflow-wrap: normal;
            }
            th, td { padding: 8px; }
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                border: none;
                border-radius: 0;
                padding: 0;
                max-width: 100%;
            }
            .day-banner {
                break-after: avoid;
            }
            tr {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('itineraries.show', $itinerary) }}" class="btn">← Kembali ke Builder</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">🖨️ Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div class="brand">Tripin Travel Planner • Ringkasan Perjalanan Siap Cetak</div>
            <h1>{{ $itinerary->title }}</h1>
            <div class="meta">
                Wisatawan: <strong>{{ $itinerary->user->name ?? 'Pengguna Tripin' }}</strong>
                @if($itinerary->start_date)
                    &nbsp;|&nbsp; Tanggal: {{ $itinerary->start_date->format('d M Y') }}
                    @if($itinerary->end_date)
                        – {{ $itinerary->end_date->format('d M Y') }}
                    @endif
                @endif
                &nbsp;|&nbsp; Dicetak: {{ $generatedAt->format('d M Y H:i') }}
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Destinasi</div>
                <div class="kpi-value">{{ $itinerary->items->count() }} Tempat</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Hari</div>
                <div class="kpi-value">{{ count($dayRoutes) }} Hari</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Jarak &amp; Waktu Tempuh</div>
                <div class="kpi-value">{{ $budgetBreakdown['total_distance'] }} km (~{{ $budgetBreakdown['total_travel_minutes'] }} mnt)</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Estimasi Budget</div>
                <div class="kpi-value emerald">Rp {{ number_format($budgetBreakdown['total_budget'], 0, ',', '.') }}</div>
            </div>
        </div>

        <h2>Ringkasan Budget Breakdown</h2>
        <table>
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
                    <td><strong>Grand Total</strong></td>
                    <td class="text-right"><strong>Rp {{ number_format($budgetBreakdown['total_budget'], 0, ',', '.') }}</strong></td>
                    <td class="text-right"><strong>100%</strong></td>
                </tr>
            </tbody>
        </table>

        @if($itinerary->expenses->count() > 0)
            <h2>Pengeluaran Tambahan</h2>
            <table>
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
                            <td>{{ $budgetCategories[$expense->category] ?? $expense->category }}</td>
                            <td>{{ $expense->day_number ? 'Hari ke-' . $expense->day_number : 'Umum (Seluruh Trip)' }}</td>
                            <td class="text-right">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2>Jadwal Perjalanan, Koordinat &amp; Estimasi Waktu Tempuh</h2>
        @forelse($dayRoutes as $day => $data)
            <div class="day-banner">
                <span>Hari ke-{{ $day }} ({{ count($data['items']) }} Destinasi)</span>
                <span>
                    Budget: Rp {{ number_format($data['day_budget'], 0, ',', '.') }}
                    @if($data['total_distance'] > 0)
                        &nbsp;|&nbsp; {{ $data['total_distance'] }} km (~{{ $data['total_travel_minutes'] }} mnt)
                    @endif
                </span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 32%;">Destinasi &amp; Lokasi</th>
                        <th style="width: 23%;">Koordinat (Lat, Lon)</th>
                        <th style="width: 20%;">Perpindahan &amp; Waktu</th>
                        <th class="text-right" style="width: 20%;">Estimasi Biaya</th>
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
                                    <div class="note">Catatan: {{ $item->notes }}</div>
                                @endif
                            </td>
                            <td class="coords">
                                @if($item->destination && $item->destination->latitude !== null && $item->destination->longitude !== null)
                                    {{ number_format((float) $item->destination->latitude, 5) }},
                                    {{ number_format((float) $item->destination->longitude, 5) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if(isset($data['routes'][$item->id]) && $data['routes'][$item->id])
                                    <div class="route-info">
                                        {{ $data['routes'][$item->id]['distance_km'] }} km
                                        (~{{ $data['routes'][$item->id]['travel_minutes'] }} menit)
                                    </div>
                                @else
                                    <span class="meta">Titik Awal</span>
                                @endif
                            </td>
                            <td class="text-right">
                                Rp {{ number_format($item->effective_budget, 0, ',', '.') }}
                                <div class="meta">{{ $budgetCategories[$item->budget_category ?? 'tiket'] ?? 'Tiket & Masuk' }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p class="meta">Belum ada destinasi pada itinerary ini.</p>
        @endforelse

        @if($aiEnabled && !empty($aiAnalysis))
            <h2>Packing List &amp; Catatan Trippin Assistant</h2>
            <div style="border: 1px solid #c4b5fd; background: #f5f3ff; border-radius: 10px; padding: 12px 14px; margin-bottom: 14px;">
                <p style="margin: 0 0 8px 0; font-size: 12px; color: #1e293b;">
                    <strong>Evaluasi Jadwal ({{ $aiAnalysis['schedule_status'] ?? 'Ideal' }} · Skor {{ $aiAnalysis['schedule_score'] ?? 80 }}/100):</strong>
                    {{ $aiAnalysis['summary'] ?? '' }}
                </p>
                @if(!empty($aiAnalysis['packing_list']))
                    <div style="font-size: 11px; font-weight: 700; color: #5b21b6; margin-bottom: 4px; text-transform: uppercase;">Checklist Barang Bawaan:</div>
                    <ul style="margin: 0; padding-left: 18px; font-size: 12px; columns: 2; column-gap: 24px;">
                        @foreach($aiAnalysis['packing_list'] as $packItem)
                            <li style="margin-bottom: 3px;">☐ {{ $packItem }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <div class="footer">
            Dicetak melalui Tripin Smart Travel Planner • {{ $generatedAt->format('d M Y H:i') }}
        </div>
    </div>
</body>
</html>
