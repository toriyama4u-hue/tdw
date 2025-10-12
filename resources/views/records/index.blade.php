@extends('layouts.admin')

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Records Archive</h1>
    <p style="color:#6b7280;margin:0 0 24px 0;">
        Read-only archive of all system records. Use filters and search to find specific data, then export to CSV for reporting.
    </p>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
        <a href="{{ route('records.consumers') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Consumers</div>
            <div style="color:#6b7280;">View all consumer records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['consumers'] ?? 0) }}</div>
        </a>

        <a href="{{ route('records.water_meters') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Water Meters</div>
            <div style="color:#6b7280;">View all water meter records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['water_meters'] ?? 0) }}</div>
        </a>

        <a href="{{ route('records.meter_readings') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Meter Readings</div>
            <div style="color:#6b7280;">View all meter reading records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['meter_readings'] ?? 0) }}</div>
        </a>

        <a href="{{ route('records.bills') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Bills</div>
            <div style="color:#6b7280;">View all billing records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['bills'] ?? 0) }}</div>
        </a>

        <a href="{{ route('records.payments') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Payments</div>
            <div style="color:#6b7280;">View all payment records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['payments'] ?? 0) }}</div>
        </a>

        <a href="{{ route('records.users') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Users</div>
            <div style="color:#6b7280;">View all user records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['users'] ?? 0) }}</div>
        </a>

        <a href="{{ route('records.barangays') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:20px;text-decoration:none;color:#111827;">
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">Barangays</div>
            <div style="color:#6b7280;">View all barangay records</div>
            <div style="font-size:24px;font-weight:700;color:#4f46e5;margin-top:12px;">{{ number_format($counts['barangays'] ?? 0) }}</div>
        </a>
    </div>
@endsection