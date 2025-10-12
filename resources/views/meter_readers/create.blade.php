@extends('layouts.admin')

@section('content')
    <div class="toolbar">
        <h1 class="page-title">Add Meter Reader</h1>
        <a href="{{ route('meter-readers.index') }}" class="btn btn-ghost">← Back</a>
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

    <form method="POST" action="{{ route('meter-readers.store') }}" class="card">
        @csrf
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name" class="form-label">Full Name<span class="muted">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" class="input @error('name') invalid @enderror" required>
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="contact_number" class="form-label">Contact Number<span class="muted">*</span></label>
                    <input id="contact_number" name="contact_number" type="text" value="{{ old('contact_number') }}" class="input @error('contact_number') invalid @enderror" required>
                    @error('contact_number') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="status" class="form-label">Status<span class="muted">*</span></label>
                    <select id="status" name="status" class="select @error('status') invalid @enderror" required>
                        <option value="active" {{ old('status','active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            @php
                $barangays = $barangays ?? \App\Models\Barangay::orderBy('name')->get(['id','name']);
                $selected = (array) old('barangay_ids', []);
            @endphp
            <div class="form-group" style="margin-top:12px;">
                <label for="barangay_ids" class="form-label">Assign Barangays (multi-select)</label>
                <select id="barangay_ids" name="barangay_ids[]" multiple size="8" class="select">
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ in_array($b->id, $selected, true) ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
                <div class="help">Hold Ctrl/Cmd to select multiple.</div>
                @error('barangay_ids') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="stack" style="margin-top:16px;">
                <button type="submit" class="btn btn-primary">Create Meter Reader</button>
                <a href="{{ route('meter-readers.index') }}" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
@endsection