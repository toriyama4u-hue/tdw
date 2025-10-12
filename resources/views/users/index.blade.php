@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Users</h1>
            <div style="color:#6b7280;font-size:13px;margin-top:4px;">Manage staff, meter readers, and consumer accounts</div>
        </div>
    </div>

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or email..." style="width:100%;padding:9px 10px;border:1px solid #d1d5db;border-radius:6px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Role</label>
                <select name="role" style="width:100%;padding:9px 10px;border:1px solid #d1d5db;border-radius:6px;">
                    <option value="">All Roles</option>
                    @php $role = request('role'); @endphp
                    <option value="admin" {{ $role==='admin' ? 'selected' : '' }}>Admin</option>
                    <option value="staff" {{ $role==='staff' ? 'selected' : '' }}>Staff</option>
                    <option value="meter_reader" {{ $role==='meter_reader' ? 'selected' : '' }}>Meter Reader</option>
                    <option value="consumer" {{ $role==='consumer' ? 'selected' : '' }}>Consumer</option>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 14px;border-radius:6px;cursor:pointer;">Filter</button>
            <a href="{{ route('users.index') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 14px;border-radius:6px;">Clear</a>
            <a href="{{ route('records.users', array_filter(['role' => 'meter_reader'])) }}" style="background:#10b981;color:#fff;text-decoration:none;padding:8px 14px;border-radius:6px;">View Meter Readers (read-only)</a>
        </div>
    </form>

    @if(session('success'))
        <div style="background:#ecfdf5;border:1px solid #34d399;color:#065f46;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background:#fef3c7;border:1px solid #f59e0b;color:#92400e;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('error') }}
        </div>
    @endif

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">ID</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Name</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Email</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Role</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Barangay</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Created</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $user->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#111827;font-weight:500;">{{ $user->name }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $user->email }}</td>
                        <td style="padding:12px;">
                            @php
                                $isOffice = in_array($user->role, ['admin','staff']);
                                $classes = $isOffice ? 'bg-[#ecfdf5] text-[#065f46]' : 'bg-[#eff6ff] text-[#1d4ed8]';
                                if($user->role === 'consumer'){ $classes = 'bg-[#fef3c7] text-[#92400e]'; }
                            @endphp
                            <span class="{{ $classes }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">
                                {{ str_replace('_',' ', ucfirst($user->role ?? 'unknown')) }}
                            </span>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $user->barangay?->name ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#6b7280;">{{ $user->created_at?->format('M d, Y') ?? '—' }}</td>
                        <td style="padding:12px;">
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="open-user-edit" data-user-id="{{ $user->id }}" style="background:#10b981; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; min-width:85px; justify-content:center; width:85px; height:32px; box-sizing:border-box;">
                                    <svg viewBox="0 0 24 24" fill="none" style="width:14px;height:14px; stroke:currentColor; flex-shrink:0;">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>Edit</span>
                                </button>
                                <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete this user? This action cannot be undone.');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button type="submit" style="background:#dc2626; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; min-width:85px; justify-content:center; width:85px; height:32px; box-sizing:border-box;">
                                        <svg viewBox="0 0 24 24" fill="none" style="width:14px;height:14px; stroke:currentColor; flex-shrink:0;">
                                            <path d="M3 6h18" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M10 11v6" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M14 11v6" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            </div>

                            <!-- Edit Modal (per-row) -->
                            <div id="user-edit-{{ $user->id }}" style="display:none;position:fixed;inset:0;z-index:50;">
                                <div class="close-user-edit" data-user-id="{{ $user->id }}" style="position:absolute;inset:0;background:rgba(17,24,39,0.55);backdrop-filter:blur(2px);"></div>
                                <div role="dialog" aria-modal="true" aria-labelledby="user-edit-title-{{ $user->id }}" style="position:relative;margin:5% auto;max-width:480px;background:#fff;border-radius:12px;border:1px solid #e5e7eb;box-shadow:0 24px 48px rgba(0,0,0,0.2);overflow:hidden;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
                                        <div style="display:flex;align-items:center;gap:12px;">
                                            <div style="width:36px;height:36px;border-radius:999px;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div id="user-edit-title-{{ $user->id }}" style="font-weight:700;color:#111827;font-size:16px;">Edit User</div>
                                                <div style="font-size:12px;color:#6b7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $user->name }}</div>
                                            </div>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <button type="button" class="close-user-edit" data-user-id="{{ $user->id }}" aria-label="Close" title="Close" style="background:#fff;border:1px solid #d1d5db;color:#374151;border-radius:8px;padding:6px 8px;cursor:pointer;">✕</button>
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('users.update', $user) }}" style="padding:20px;">
                                        @csrf @method('PATCH')
                                        <div style="display:flex;flex-direction:column;gap:16px;margin-bottom:20px;">
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Name</label>
                                                    <input type="text" name="name" value="{{ $user->name }}" required style="padding:12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
                                                </div>
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Email</label>
                                                    <input type="email" name="email" value="{{ $user->email }}" required style="padding:12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
                                                </div>
                                            </div>
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Password <span style="font-weight:400;color:#6b7280;">(leave blank to keep)</span></label>
                                                    <input type="password" name="password" style="padding:12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
                                                </div>
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Role</label>
                                                    <select name="role" required style="padding:12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
                                                        <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                                        <option value="staff" {{ $user->role === 'staff' ? 'selected' : '' }}>Staff</option>
                                                        <option value="meter_reader" {{ $user->role === 'meter_reader' ? 'selected' : '' }}>Meter Reader</option>
                                                        <option value="consumer" {{ $user->role === 'consumer' ? 'selected' : '' }}>Consumer</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div style="display:flex;flex-direction:column;gap:8px;">
                                                <label style="font-size:14px;font-weight:600;color:#374151;">Barangay</label>
                                                <select name="barangay_id" style="padding:12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
                                                    <option value="">None</option>
                                                    @foreach($barangays ?? [] as $b)
                                                        <option value="{{ $b->id }}" {{ $user->barangay_id == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div style="display:flex;justify-content:flex-end;gap:12px;border-top:1px solid #e5e7eb;padding-top:16px;">
                                            <button type="button" class="close-user-edit" data-user-id="{{ $user->id }}" style="background:#f3f4f6;color:#374151;border:1px solid #d1d5db;padding:10px 16px;border-radius:8px;cursor:pointer;font-size:14px;">Cancel</button>
                                            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;font-size:14px;">Update User</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:24px;text-align:center;color:#6b7280;">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $users->appends(request()->query())->links() }}
    </div>

    <script>
        (function () {
            function openUserEdit(id) {
                console.log('Opening user edit for ID:', id);
                var el = document.getElementById('user-edit-' + id);
                if (el) el.style.display = 'block';
            }
            function closeUserEdit(id) {
                console.log('Closing user edit for ID:', id);
                var el = document.getElementById('user-edit-' + id);
                if (el) el.style.display = 'none';
            }
            // Event listeners for buttons
            document.addEventListener('click', function (e) {
                if (e.target.classList.contains('open-user-edit')) {
                    openUserEdit(e.target.dataset.userId);
                } else if (e.target.classList.contains('close-user-edit')) {
                    closeUserEdit(e.target.dataset.userId);
                }
            });
            // ESC closes any open modal
            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    console.log('ESC pressed, closing all modals');
                    var modals = document.querySelectorAll('[id^="user-edit-"]');
                    modals.forEach(function (m) { m.style.display = 'none'; });
                }
            });
        })();
    </script>
@endsection
