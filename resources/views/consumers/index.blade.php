@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Consumers</h1>
    </div>

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, phone..." style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Barangay</label>
                <select name="barangay_id" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Barangays</option>
                    @foreach($barangays as $barangay)
                        <option value="{{ $barangay->id }}" {{ request('barangay_id') == $barangay->id ? 'selected' : '' }}>{{ $barangay->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Search</button>
            <a href="{{ route('consumers.index') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Clear</a>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Name</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Email</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Phone</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Barangay</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($consumers as $consumer)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->name }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->email ?: '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->phone ?: '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->barangay?->name ?: '—' }}</td>
                        <td style="padding:12px;">
                            <span class="{{ $consumer->status == 'active' ? 'bg-[#ecfdf5] text-[#065f46]' : 'bg-[#fef3c7] text-[#92400e]' }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">
                                {{ ucfirst($consumer->status) }}
                            </span>
                        </td>
                        <td style="padding:12px;">
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <!-- View Button -->
                                <button type="button" class="open-consumer-view" data-consumer-id="{{ $consumer->id }}" style="
                                    background: #4f46e5;
                                    color: #fff;
                                    border: none;
                                    padding: 6px 12px;
                                    border-radius: 6px;
                                    cursor: pointer;
                                    font-size: 12px;
                                    font-weight: 500;
                                    display: flex;
                                    align-items: center;
                                    gap: 4px;
                                    transition: all 0.2s ease;
                                    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                                " onmouseover="this.style.backgroundColor='#4338ca';this.style.transform='translateY(-1px)';this.style.boxShadow='0 2px 6px rgba(0,0,0,0.15)';" onmouseout="this.style.backgroundColor='#4f46e5';this.style.transform='translateY(0)';this.style.boxShadow='0 1px 3px rgba(0,0,0,0.1)';">
                                    <svg style="width:12px;height:12px;" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                                    </svg>
                                    View
                                </button>

                                <!-- Edit Button -->
                                <a href="{{ route('consumers.edit', $consumer) }}" style="
                                    background: #059669;
                                    color: #fff;
                                    text-decoration: none;
                                    padding: 6px 12px;
                                    border-radius: 6px;
                                    font-size: 12px;
                                    font-weight: 500;
                                    display: flex;
                                    align-items: center;
                                    gap: 4px;
                                    transition: all 0.2s ease;
                                    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                                " onmouseover="this.style.backgroundColor='#047857';this.style.transform='translateY(-1px)';this.style.boxShadow='0 2px 6px rgba(0,0,0,0.15)';" onmouseout="this.style.backgroundColor='#059669';this.style.transform='translateY(0)';this.style.boxShadow='0 1px 3px rgba(0,0,0,0.1)';">
                                    <svg style="width:12px;height:12px;" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/>
                                    </svg>
                                    Edit
                                </a>

                                @if($consumer->status !== 'inactive')
                                <!-- Deactivate Button -->
                                <form method="POST" action="{{ route('consumers.deactivate', $consumer) }}" onsubmit="return confirm('Are you sure you want to deactivate this consumer?');" style="display:inline;margin:0;">
                                    @csrf
                                    <button type="submit" style="
                                        background: #ef4444;
                                        color: #fff;
                                        border: none;
                                        padding: 6px 12px;
                                        border-radius: 6px;
                                        font-size: 12px;
                                        font-weight: 500;
                                        display: flex;
                                        align-items: center;
                                        gap: 4px;
                                        cursor: pointer;
                                        transition: all 0.2s ease;
                                        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                                    " onmouseover="this.style.backgroundColor='#dc2626';this.style.transform='translateY(-1px)';this.style.boxShadow='0 2px 6px rgba(0,0,0,0.15)';" onmouseout="this.style.backgroundColor='#ef4444';this.style.transform='translateY(0)';this.style.boxShadow='0 1px 3px rgba(0,0,0,0.1)';">
                                        <svg style="width:12px;height:12px;" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                        </svg>
                                        Deactivate
                                    </button>
                                </form>
                                @endif
                            </div>

                            <!-- View Modal (per-row) -->
                            <div id="consumer-view-{{ $consumer->id }}" style="display:none;position:fixed;inset:0;z-index:50;">
                                <div class="close-consumer-view" data-consumer-id="{{ $consumer->id }}" style="position:absolute;inset:0;background:rgba(17,24,39,0.55);backdrop-filter:blur(2px);"></div>
                                <div role="dialog" aria-modal="true" aria-labelledby="consumer-view-title-{{ $consumer->id }}" style="position:relative;margin:5% auto;max-width:600px;background:#fff;border-radius:12px;border:1px solid #e5e7eb;box-shadow:0 24px 48px rgba(0,0,0,0.2);overflow:hidden;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;padding:20px;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
                                        <div style="display:flex;align-items:center;gap:12px;">
                                            <div style="width:44px;height:44px;border-radius:999px;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:18px;">
                                                {{ strtoupper(substr($consumer->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div id="consumer-view-title-{{ $consumer->id }}" style="font-weight:700;color:#111827;font-size:18px;">{{ $consumer->name }}</div>
                                                <div style="font-size:14px;color:#6b7280;">Consumer Profile</div>
                                            </div>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <span class="status-badge {{ $consumer->status == 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($consumer->status) }}</span>
                                            <button type="button" class="close-consumer-view" data-consumer-id="{{ $consumer->id }}" aria-label="Close" title="Close" style="background:#fff;border:1px solid #d1d5db;color:#374151;border-radius:8px;padding:8px;cursor:pointer;">✕</button>
                                        </div>
                                    </div>
                                    <div style="padding:20px;">
                                        <div style="display:flex;flex-direction:column;gap:16px;">
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Name</label>
                                                    <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->name }}</div>
                                                </div>
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Email</label>
                                                    <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->email ?: '—' }}</div>
                                                </div>
                                            </div>
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Phone</label>
                                                    <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->phone ?: '—' }}</div>
                                                </div>
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Barangay</label>
                                                    <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->barangay?->name ?: '—' }}</div>
                                                </div>
                                            </div>
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Account Number</label>
                                                    <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->account_number ?: '—' }}</div>
                                                </div>
                                                <div style="display:flex;flex-direction:column;gap:8px;">
                                                    <label style="font-size:14px;font-weight:600;color:#374151;">Current Tag Number</label>
                                                    <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->current_tag_number ?: '—' }}</div>
                                                </div>
                                            </div>
                                            <div style="display:flex;flex-direction:column;gap:8px;">
                                                <label style="font-size:14px;font-weight:600;color:#374151;">Sitio / Zone</label>
                                                <div style="padding:12px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;font-size:14px;">{{ $consumer->sitio ?: '—' }}</div>
                                            </div>
                                        </div>
                                        <div style="display:flex;justify-content:flex-end;gap:12px;border-top:1px solid #e5e7eb;padding-top:16px;margin-top:20px;">
                                            <a href="{{ route('consumers.edit', $consumer) }}" style="background:#059669;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-size:14px;">Edit Consumer</a>
                                            <a href="{{ route('consumers.issue_ids.form', $consumer) }}" style="background:#0ea5e9;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-size:14px;">Issue IDs</a>
                                            <a href="{{ route('consumers.replace_tag.form', $consumer) }}" style="background:#f59e0b;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-size:14px;">Replace Tag</a>
                                            <button type="button" class="close-consumer-view" data-consumer-id="{{ $consumer->id }}" style="background:#f3f4f6;color:#374151;border:1px solid #d1d5db;padding:10px 16px;border-radius:8px;cursor:pointer;font-size:14px;">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:24px;text-align:center;color:#6b7280;">No consumers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $consumers->appends(request()->query())->links() }}
    </div>

    <style>
        /* Local styles for this view */
        .status-badge{font-size:12px;padding:2px 8px;border-radius:999px;display:inline-block;}
        .status-badge.is-active{background:#ecfdf5;color:#065f46;}
        .status-badge.is-inactive{background:#fef3c7;color:#92400e;}
    </style>

    <script>
        (function () {
            function openConsumerView(id) {
                console.log('Opening consumer view for ID:', id);
                var el = document.getElementById('consumer-view-' + id);
                if (el) el.style.display = 'block';
            }
            function closeConsumerView(id) {
                console.log('Closing consumer view for ID:', id);
                var el = document.getElementById('consumer-view-' + id);
                if (el) el.style.display = 'none';
            }

            // Event listeners for buttons
            document.addEventListener('click', function (e) {
                if (e.target.classList.contains('open-consumer-view')) {
                    openConsumerView(e.target.dataset.consumerId);
                } else if (e.target.classList.contains('close-consumer-view')) {
                    closeConsumerView(e.target.dataset.consumerId);
                }
            });

            // ESC closes any open modal
            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    console.log('ESC pressed, closing all modals');
                    var modals = document.querySelectorAll('[id^="consumer-view-"]');
                    modals.forEach(function (m) { m.style.display = 'none'; });
                }
            });
        })();
    </script>
@endsection
