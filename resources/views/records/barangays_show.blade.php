@extends('layouts.admin')

@section('content')
    @php

        $rawName = (string) $barangay->name;
        $slug    = \Illuminate\Support\Str::slug($rawName);
        $exts    = ['png','jpg','jpeg','webp'];

        // Explicit filename mapping to actual files that are already in public/images
        // Supports both "Barangay X" and "X" names by normalizing keys.
        $mapExact = [
            'barangay baluarte' => 'images/barangay baluarte.png',
            'baluarte'          => 'images/barangay baluarte.png',
            'barangay mohon'    => 'images/barangay mohon.png',
            'mohon'             => 'images/barangay mohon.png',
            'barangay sta cruz' => 'images/barangay Sta. Cruz.png',
            'sta cruz'          => 'images/barangay Sta. Cruz.png',
            'barangay casinglot'=> 'images/barangay casinglot.png',
            'casinglot'         => 'images/barangay casinglot.png',
            'barangay rosario'  => 'images/barangay Rosario.png',
            'rosario'           => 'images/barangay Rosario.png',
            'barangay sugbongcogon' => 'images/barangay sugbongcogon.png',
            'sugbongcogon'      => 'images/barangay sugbongcogon.png',
            'barangay poblacion'=> 'images/barangay poblacion.png',
            'poblacion'         => 'images/barangay poblacion.png',
            'barangay gracia'   => 'images/barangay gracia.png',
            'gracia'            => 'images/barangay gracia.png',
            'barangay sta ana'  => 'images/barangay Sta. Ana.png',
            'sta ana'           => 'images/barangay Sta. Ana.png',
            'barangay natumolan'=> 'images/barangay Natumolan.jpg',
            'natumolan'         => 'images/barangay Natumolan.jpg',
        ];
        $normalizeKey = function (string $s): string {
            // keep letters, numbers and spaces; strip punctuation; normalize 'santa'->'sta' and 'santo'->'sto'; collapse spaces; lowercase
            $s = str_ireplace(['sta.', 'santo.'], ['sta ', 'santo '], $s);
            $s = preg_replace('/[^A-Za-z0-9\s]+/', ' ', $s);
            $s = preg_replace('/\b(santa)\b/i', 'sta', $s);
            $s = preg_replace('/\b(santo)\b/i', 'sto', $s);
            return strtolower(preg_replace('/\s+/', ' ', trim($s)));
        };
        $explicitKey1 = $normalizeKey($rawName); // e.g., "Barangay Sta. Cruz" -> "barangay sta cruz"
        $explicitKey2 = $normalizeKey(preg_replace('/^barangay\s+/i', '', $rawName)); // e.g., "Sta. Cruz" -> "sta cruz"

        $logo = null;

        // 0) Try explicit file map in public/images first
        foreach ([$explicitKey1, $explicitKey2] as $k) {
            if ($k && isset($mapExact[$k])) {
                $rel = $mapExact[$k];
                if (file_exists(public_path($rel))) { $logo = asset($rel); break; }
            }
        }

        // Build robust alias list (handles abbreviations and spacing)
        $aliases = array_values(array_unique([
            $slug,
            str_replace('sta-', 'santa-', $slug),
            str_replace('sto-', 'santo-', $slug),
            str_replace('santa-', 'sta-', $slug),
            str_replace('santo-', 'sto-', $slug),
            str_replace('-', '', $slug),              // hyphenless
            str_replace('-', ' ', $slug),             // spaces
            ltrim(str_replace(['barangay-', 'brgy-'], '', $slug), '-'),
        ]));

        // 1) exact alias match in public/image and public/images
        if (!$logo) {
            foreach ($aliases as $al) {
                foreach (['image','images'] as $dir) {
                    foreach ($exts as $ext) {
                        $rel = "{$dir}/{$al}.{$ext}";
                        if (file_exists(public_path($rel))) { $logo = asset($rel); break 3; }
                    }
                }
            }
        }

        // 2) numeric ID match (image/ and images/)
        if (!$logo) {
            foreach (['image','images'] as $dir) {
                foreach ($exts as $ext) {
                    $rel = "{$dir}/{$barangay->id}.{$ext}";
                    if (file_exists(public_path($rel))) { $logo = asset($rel); break 2; }
                }
            }
        }

        // 3) alias + common suffix variants (image/ and images/)
        if (!$logo) {
            foreach ($aliases as $al) {
                foreach (['logo','seal','brgy','barangay'] as $suffix) {
                    foreach (['image','images'] as $dir) {
                        foreach ($exts as $ext) {
                            $rel = "{$dir}/{$al}-{$suffix}.{$ext}";
                            if (file_exists(public_path($rel))) { $logo = asset($rel); break 4; }
                        }
                    }
                }
            }
        }

        // 4) fuzzy scan public/image AND public/images for contains-match against any alias (case-insensitive)
        if (!$logo) {
            $norm = function (string $s): string { return strtolower(preg_replace('/[^a-z0-9]+/', '', $s)); };
            $needles = array_unique(array_map($norm, array_merge([$rawName], $aliases)));
            $dirs = ['image', 'images'];
            foreach ($dirs as $dir) {
                foreach ($exts as $ext) {
                    foreach (glob(public_path("{$dir}/*.{$ext}")) as $path) {
                        $base = $norm(pathinfo($path, PATHINFO_FILENAME));
                        foreach ($needles as $nv) {
                            if ($nv && ($base === $nv || str_contains($base, $nv) || str_contains($nv, $base))) {
                                $logo = asset($dir . '/' . basename($path));
                                break 4;
                            }
                        }
                    }
                }
            }
        }
    @endphp
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;">
            @if($logo)
                <img src="{{ $logo }}" alt="{{ $barangay->name }}" style="width:44px;height:44px;border-radius:9999px;object-fit:cover;border:1px solid #e5e7eb;">
            @else
                <div style="width:44px;height:44px;border-radius:9999px;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;">
                    {{ strtoupper(mb_substr($barangay->name, 0, 1)) }}
                </div>
            @endif
            <div>
                <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:700;color:#111827;">{{ $barangay->name }}</h1>
                <div style="font-size:13px;color:#6b7280;margin-top:2px;">Barangay details and consumer drill-down</div>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('records.barangays') }}" style="background:#e5e7eb;color:#111827;text-decoration:none;padding:8px 12px;border-radius:8px;">← Back to Barangays</a>
        </div>
    </div>

    @php
        $total = (int)($totals->total ?? 0);
        $active = (int)($totals->active ?? 0);
        $inactive = (int)($totals->inactive ?? 0);
        $sitioCount = $sitioBreakdown->filter(fn($r) => !empty($r->sitio))->count();
        $withMeter = (int)($withMeter ?? 0);
    @endphp

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;">
            <div style="font-size:12px;color:#6b7280;">Total Consumers</div>
            <div style="font-size:22px;color:#111827;font-weight:700;">{{ number_format($total) }}</div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;">
            <div style="font-size:12px;color:#6b7280;">Active</div>
            <div style="font-size:22px;color:#111827;font-weight:700;">{{ number_format($active) }}</div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;">
            <div style="font-size:12px;color:#6b7280;">Inactive</div>
            <div style="font-size:22px;color:#111827;font-weight:700;">{{ number_format($inactive) }}</div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;">
            <div style="font-size:12px;color:#6b7280;">Sitios / Zones</div>
            <div style="font-size:22px;color:#111827;font-weight:700;">{{ number_format($sitioCount) }}</div>
        </div>
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px;">
            <div style="font-size:12px;color:#6b7280;">Meter Coverage</div>
            <div style="font-size:22px;color:#111827;font-weight:700;">{{ number_format($withMeter) }} <span style="font-size:12px;color:#6b7280;">/ {{ number_format($total) }}</span></div>
        </div>
    </div>

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, account no., tag no."
                       style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;">
            </div>
            <div>
                @php $st = request('status'); @endphp
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;">
                    <option value="">All</option>
                    <option value="active" {{ $st==='active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $st==='inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Sitio / Zone</label>
                <select name="sitio" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;">
                    <option value="">All</option>
                    @foreach($sitioOptions as $opt)
                        <option value="{{ $opt }}" {{ request('sitio')===(string)$opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:6px;cursor:pointer;">Apply</button>
            <a href="{{ route('records.barangays.show', $barangay) }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:6px;">Clear</a>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;margin-bottom:16px;">
        <div style="padding:12px 16px;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
            <div style="font-weight:600;color:#111827;">Sitio / Zone Breakdown</div>
        </div>
        <div style="padding:12px 16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
            @forelse($sitioBreakdown as $row)
                <div style="border:1px solid #e5e7eb;border-radius:8px;padding:10px;">
                    <div style="font-weight:600;color:#111827;">{{ $row->sitio ?: '—' }}</div>
                    <div style="font-size:12px;color:#6b7280;margin-top:2px;">
                        Total: {{ $row->total }} • Active: {{ $row->active }} • Inactive: {{ $row->inactive }}
                    </div>
                </div>
            @empty
                <div style="color:#6b7280;">No sitios/zones recorded for this barangay.</div>
            @endforelse
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">ID</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Full Name</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Account No.</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Tag No.</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Sitio / Zone</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Contact</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($consumers as $c)
                <tr style="border-bottom:1px solid #f3f4f6;">
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->id }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->name }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->account_number ?: '—' }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->current_tag_number ?: '—' }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->sitio ?: '—' }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->phone ?: '—' }}</td>
                    <td style="padding:12px;">
                        <span class="status-badge {{ $c->status == 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($c->status) }}</span>
                    </td>
                    <td style="padding:12px;display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="{{ route('consumers.show', $c) }}" style="background:#4f46e5;color:#fff;text-decoration:none;padding:6px 10px;border-radius:6px;font-size:12px;">View Profile</a>
                        <a href="{{ route('consumers.edit', $c) }}" style="background:#059669;color:#fff;text-decoration:none;padding:6px 10px;border-radius:6px;font-size:12px;">Edit</a>
                        @if($c->status !== 'inactive')
                        <form method="POST" action="{{ route('consumers.deactivate', $c) }}" onsubmit="return confirm('Deactivate this consumer?');" style="margin:0;">
                            @csrf
                            <button type="submit" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;font-size:12px;cursor:pointer;">Deactivate</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="padding:24px;text-align:center;color:#6b7280;">No consumers found for this barangay.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $consumers->links() }}
    </div>

    <style>
        .status-badge{font-size:12px;padding:2px 8px;border-radius:999px;display:inline-block;}
        .status-badge.is-active{background:#ecfdf5;color:#065f46;}
        .status-badge.is-inactive{background:#fef3c7;color:#92400e;}
    </style>
@endsection