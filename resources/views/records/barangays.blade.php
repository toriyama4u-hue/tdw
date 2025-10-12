@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Barangays</h1>
        <a href="{{ route('records.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Records</a>
    </div>

    @if (session('success'))
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#7f1d1d;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('error') }}
        </div>
    @endif

    {{-- Create Barangay section removed per request (no adding of barangay in admin dashboard) --}}

    {{-- Filters --}}
    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Barangay name..."
                       style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Search</button>
            <a href="{{ route('records.barangays') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Clear</a>
            <a href="{{ route('records.barangays', array_merge(request()->query(), ['export' => '1'])) }}" style="background:#10b981;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Export CSV</a>
        </div>
    </form>

    {{-- Barangay Cards --}}
    <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:16px;">
        @forelse($barangays as $barangay)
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

                // Build alias variants to match common filename styles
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
            <a href="{{ route('records.barangays.show', $barangay) }}" style="display:flex;align-items:center;gap:12px;padding:12px;border-radius:12px;background:#fff;border:1px solid #e5e7eb;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04);">
                <div class="logo-wrap" style="display:flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:12px;background:#5b21b6;overflow:hidden;flex:0 0 64px;">
                    @if($logo)
                        <img src="{{ $logo }}" alt="{{ $barangay->name }}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                    @else
                        <div style="width:64px;height:64px;border-radius:12px;background:#5b21b6;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;">
                            {{ strtoupper(mb_substr($barangay->name,0,1)) }}
                        </div>
                    @endif
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:16px;font-weight:800;color:#111827;letter-spacing:.02em;">{{ strtoupper($barangay->name) }}</div>
                    <div style="font-size:13px;color:#6b7280;margin-top:2px;">Tagoloan, Misamis Oriental</div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span style="font-size:12px;color:#6b7280;">Consumers: {{ $barangay->consumers->count() }}</span>
                    <span style="font-size:12px;color:#6b7280;">Sitios/Zones: {{ $barangay->consumers->pluck('sitio')->filter(fn($s) => filled($s))->unique()->count() }}</span>
                </div>
            </a>
        @empty
            <div style="padding:12px;color:#6b7280;">No barangays found.</div>
        @endforelse
    </div>


    <div style="margin-top:16px;">
        {{ $barangays->appends(request()->query())->links() }}
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="position:fixed;inset:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:1000;">
        <div style="background:#fff;border-radius:8px;max-width:520px;width:90%;border:1px solid #e5e7eb;">
            <div style="padding:16px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
                <div style="font-weight:600;color:#111827;">Edit Barangay</div>
                <button type="button" onclick="closeEdit()" style="background:none;border:none;font-size:18px;color:#6b7280;cursor:pointer;">×</button>
            </div>
            <form id="editBarangayForm" method="POST" style="padding:16px;">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_from" value="barangay_edit">
                <input type="hidden" name="editing_id" id="editing_id" value="{{ old('_from')==='barangay_edit' ? old('editing_id') : '' }}">

                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Barangay Name</label>
                    <input id="edit_name" name="name" type="text" value="{{ old('_from')==='barangay_edit' ? old('name') : '' }}" required
                           style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    @error('name')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px;">{{ $message }}</div>
                    @enderror
                </div>

                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Status</label>
                    @php $st = old('_from')==='barangay_edit' ? old('status','active') : 'active'; @endphp
                    <select id="edit_status" name="status" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                        <option value="active" {{ $st==='active'?'selected':'' }}>Active</option>
                        <option value="inactive" {{ $st==='inactive'?'selected':'' }}>Inactive</option>
                    </select>
                    @error('status')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px;">{{ $message }}</div>
                    @enderror
                </div>

                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Description (optional)</label>
                    <input id="edit_description" name="description" type="text" value="{{ old('_from')==='barangay_edit' ? old('description') : '' }}"
                           style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    @error('description')
                    <div style="color:#b91c1c;font-size:12px;margin-top:4px;">{{ $message }}</div>
                    @enderror
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:8px;">
                    <button type="button" onclick="closeEdit()" style="background:#e5e7eb;color:#111827;border:none;padding:8px 12px;border-radius:6px;cursor:pointer;">Cancel</button>
                    <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 12px;border-radius:6px;cursor:pointer;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <span id="editContext" data-should-open="{{ ($errors->any() && old('_from') === 'barangay_edit') ? '1' : '0' }}" data-editing-id="{{ old('_from')==='barangay_edit' ? old('editing_id') : '' }}" style="display:none;"></span>
    <script>
        const editModal = document.getElementById('editModal');
        const editForm = document.getElementById('editBarangayForm');
        const baseUpdateUrl = "{{ url('/barangays') }}";

        function openEdit(btn) {
            const id = btn.dataset.id;
            const name = btn.dataset.name || '';
            const status = btn.dataset.status || 'active';
            const desc = btn.dataset.description || '';

            document.getElementById('edit_name').value = name;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_description').value = desc;
            document.getElementById('editing_id').value = id;

            editForm.action = baseUpdateUrl + '/' + id;
            openEditModal();
        }

        function openEditModal() {
            editModal.style.display = 'flex';
        }

        function closeEdit() {
            editModal.style.display = 'none';
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && editModal.style.display === 'flex') closeEdit();
        });

        if (editModal) {
            editModal.addEventListener('click', function(e) {
                if (e.target === editModal) closeEdit();
            });
        }

        (function() {
            const ctxEl = document.getElementById('editContext');
            if (ctxEl && ctxEl.dataset.shouldOpen === '1' && ctxEl.dataset.editingId) {
                document.addEventListener('DOMContentLoaded', function () {
                    editForm.action = baseUpdateUrl + '/' + ctxEl.dataset.editingId;
                    openEditModal();
                });
            }
        })();
    </script>
@endsection