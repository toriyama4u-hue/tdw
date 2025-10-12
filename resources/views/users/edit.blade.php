@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Edit User</h1>
            <div style="color:#6b7280;font-size:13px;margin-top:4px;">Update account: {{ $user->email }}</div>
        </div>
        <a href="{{ route('users.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Users</a>
    </div>

    @if ($errors->any())
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:12px 14px;border-radius:8px;margin-bottom:16px;">
            <div style="font-weight:600;margin-bottom:6px;">There were some problems with your input:</div>
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li style="margin:4px 0;">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('users.update', $user) }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;max-width:720px;">
        @csrf
        @method('PUT')
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Full Name</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Password (leave blank to keep)</label>
                <input type="password" name="password"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Role</label>
                @php $role = old('role', $user->role); @endphp
                <select name="role" required style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="admin" {{ $role==='admin' ? 'selected' : '' }}>Admin</option>
                    <option value="staff" {{ $role==='staff' ? 'selected' : '' }}>Staff</option>
                    <option value="meter_reader" {{ $role==='meter_reader' ? 'selected' : '' }}>Meter Reader</option>
                    <option value="consumer" {{ $role==='consumer' ? 'selected' : '' }}>Consumer</option>
                </select>
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Barangay (optional)</label>
                <select name="barangay_id" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="">— None —</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ (string)old('barangay_id', $user->barangay_id)===(string)$b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:16px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;">Update</button>
            <a href="{{ route('users.index') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;">Cancel</a>
        </div>
    </form>
@endsection