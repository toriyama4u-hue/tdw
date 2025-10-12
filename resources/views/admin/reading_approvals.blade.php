@extends('layouts.admin')

@section('content')
  <div class="toolbar">
    <h1 class="page-title">Reading Approvals</h1>
    <div class="stack">
      <a class="btn btn-ghost" href="{{ route('meter_readings.index') }}">Archive</a>
    </div>
  </div>

  @if ($errors->any())
    <div class="alert alert-error">
      <ul style="margin:0; padding-left:18px;">
        @foreach ($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="GET" class="card" style="margin-bottom:12px;">
    <div class="card-body">
      <div class="form-grid">
        <div>
          <label class="form-label">Search</label>
          <input class="input" type="text" name="search" value="{{ request('search') }}" placeholder="Consumer, tag, serial, date...">
        </div>
        <div>
          <label class="form-label">Status</label>
          <select class="select" name="status">
            <option value="">All</option>
            <option value="pending" {{ request('status')=='pending' ? 'selected' : '' }}>Pending</option>
            <option value="rejected" {{ request('status')=='rejected' ? 'selected' : '' }}>Rejected</option>
          </select>
        </div>
      </div>
      <div class="stack" style="margin-top:8px;">
        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn" href="{{ route('approvals.readings.index') }}">Clear</a>
      </div>
    </div>
  </form>

  <div class="card">
    <div class="card-body" style="padding:0;">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Consumer</th>
            <th>Tag</th>
            <th>Date</th>
            <th>Reading (m³)</th>
            <th>Volume (m³)</th>
            <th>Proposed</th>
            <th>Photo</th>
            <th>Status</th>
            <th style="width:340px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($readings as $r)
            @php
              $diskName = config('filesystems.readings_disk', env('READINGS_DISK', env('FILESYSTEM_DISK','public')));
              $disk = \Illuminate\Support\Facades\Storage::disk($diskName);
              $path = $r->photo_path;
              $photoUrl = null;
              if ($path) {
                  $cfg = config("filesystems.disks.$diskName");
                  $base = is_array($cfg) && !empty($cfg['url']) ? rtrim($cfg['url'], '/') : null;
                  if ($base) {
                      $photoUrl = $base . '/' . ltrim($path, '/');
                  } elseif (preg_match('#^https?://#i', $path)) {
                      $photoUrl = $path;
                  } elseif ($diskName === 'public') {
                      $photoUrl = asset('storage/' . ltrim($path, '/'));
                  } else {
                      $photoUrl = asset($path);
                  }
              }
            @endphp
            <tr>
              <td>{{ $r->id }}</td>
              <td>
                <div style="font-weight:600;">{{ $r->consumer->name ?? '—' }}</div>
                <div class="help">Acct: {{ $r->consumer->account_number ?? '—' }}</div>
              </td>
              <td>{{ $r->waterMeter->tag_number ?? '—' }}</td>
              <td>{{ optional($r->reading_date)->format('Y-m-d') }}</td>
              <td>{{ is_null($r->reading_value) ? '—' : number_format((float)$r->reading_value, 0, '.', '') . ' m³' }}</td>
              <td>{{ is_null($r->volume) ? '—' : number_format((float)$r->volume, 0, '.', '') . ' m³' }}</td>
              <td>{{ is_null($r->proposed_amount) ? '—' : '₱ '.number_format((float)$r->proposed_amount, 2) }}</td>
              <td>
                @if ($photoUrl)
                  <a href="{{ $photoUrl }}" target="_blank" class="link">
                    <img src="{{ $photoUrl }}" alt="photo" style="width:80px; height:60px; object-fit:cover; border-radius:6px; border:1px solid #e5e7eb;">
                  </a>
                @else
                  —
                @endif
              </td>
              <td>
                @php
                  $isValidated = ($r->status ?? '') === 'validated';
                  $badge = $isValidated ? 'badge-success' : (($r->status ?? '') === 'rejected' ? 'badge-danger' : 'badge-warning');
                @endphp
                <span class="badge {{ $badge }}">{{ ucfirst($r->status ?? 'unknown') }}</span>
                @if($r->rejection_reason)
                  <div class="help">Reason: {{ $r->rejection_reason }}</div>
                @endif
              </td>
              <td>
                @if (($r->status ?? '') !== 'validated')
                  <form method="POST" action="{{ route('approvals.readings.approve', $r) }}" style="display:flex; gap:6px; align-items:center; margin-bottom:6px;">
                    @csrf
                    <input class="input" type="number" step="0.01" min="0" name="approved_amount" value="{{ old('approved_amount', $r->proposed_amount ?? '') }}" placeholder="₱ Min Amount (optional)" style="max-width:140px;" title="Optional: Set minimum amount, leave empty to calculate from usage">
                    <button class="btn btn-success btn-sm" type="submit" title="Approve reading and calculate bill from usage">Approve</button>
                  </form>
                  <div style="font-size:11px; color:#6b7280; margin-top:2px;">
                    💡 Leave amount empty to calculate from water usage
                  </div>
                  <form method="POST" action="{{ route('approvals.readings.reject', $r) }}" style="display:flex; gap:6px; align-items:center;">
                    @csrf
                    <input class="input" type="text" name="rejection_reason" placeholder="Reason" style="max-width:180px;">
                    <button class="btn btn-danger btn-sm" type="submit">Reject</button>
                  </form>
                @else
                  <div class="help">Validated at {{ optional($r->validated_at)->format('Y-m-d H:i') }}</div>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="10" style="padding:16px; text-align:center; color:#6b7280;">No readings found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div style="margin-top:12px;">
    {{ $readings->appends(request()->query())->links() }}
  </div>
@endsection
