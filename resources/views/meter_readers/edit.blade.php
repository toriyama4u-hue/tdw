@extends('layouts.admin')

@section('content')
    <div class="toolbar">
        <h1 class="page-title">Edit Meter Reader</h1>
        <div class="stack">
            <a href="{{ route('meter-readers.show', $reader) }}" class="btn btn-ghost">← Back to Profile</a>
            <a href="{{ route('meter-readers.index') }}" class="btn btn-ghost">List</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-warning">
            <ul style="margin:0 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('meter-readers.update', $reader) }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name" class="form-label">Full Name<span class="muted">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $reader->name) }}" class="input @error('name') invalid @enderror" required>
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="contact_number" class="form-label">Contact Number<span class="muted">*</span></label>
                    <input id="contact_number" name="contact_number" type="text" value="{{ old('contact_number', $reader->contact_number) }}" class="input @error('contact_number') invalid @enderror" required>
                    @error('contact_number') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="status" class="form-label">Status<span class="muted">*</span></label>
                    <select id="status" name="status" class="select @error('status') invalid @enderror" required>
                        @php $st = old('status', $reader->status ?? 'active'); @endphp
                        <option value="active" {{ $st === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $st === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group" style="margin-top:16px;">
                @php
                    $allBarangays = $barangays ?? \App\Models\Barangay::orderBy('name')->get(['id','name']);
                    $assignedIds = $reader->barangays->pluck('id')->all();
                    $selected = (array) old('barangay_ids', $assignedIds);
                @endphp
                <label for="barangay_ids" class="form-label">Assign Barangays (multi-select)</label>
                <select id="barangay_ids" name="barangay_ids[]" multiple size="8" class="select">
                    @foreach($allBarangays as $b)
                        <option value="{{ $b->id }}" {{ in_array($b->id, $selected, true) ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
                <div class="help">Hold Ctrl/Cmd to select multiple.</div>
                @error('barangay_ids') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="stack" style="margin-top:16px;">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="{{ route('meter-readers.show', $reader) }}" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
@endsection