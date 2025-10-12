<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\MeterReading;
use App\Models\WaterMeter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MeterReaderController extends Controller
{
    /**
     * Authorize only admin/staff roles for meter reader management.
     *
     * @return void
     */
    private function authorizeAdminStaff(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        // Use getAttribute() to avoid magic property access for static analyzers
        $role = $user instanceof User ? (string) $user->getAttribute('role') : null;
        if (!in_array($role, ['admin', 'staff'], true)) {
            abort(403, 'Only admin/staff can manage meter readers.');
        }
    }

    /**
     * Display a listing of meter readers with filters.
     */
    public function index(Request $request)
    {
        $this->authorizeAdminStaff();

        $query = User::query()
            ->meterReaders()
            ->with([
                'barangays:id,name',
            ])
            ->withCount([
                'meterAssignments as active_assignments_count' => function ($q) {
                    $q->active();
                }
            ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('contact_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('barangay_id')) {
            $bid = (int) $request->input('barangay_id');
            $query->whereHas('barangays', function ($q) use ($bid) {
                $q->where('barangays.id', $bid);
            });
        }

        if ($request->filled('tag')) {
            $tag = $request->string('tag')->toString();
            $query->whereHas('meterAssignments', function ($q) use ($tag) {
                $q->active()->whereHas('waterMeter', function ($wm) use ($tag) {
                    $wm->where('tag_number', 'like', "%{$tag}%");
                });
            });
        }

        if ($request->filled('status')) {
            $st = $request->string('status')->toString();
            $query->where('status', $st);
        }

        $readers = $query->orderBy('name')->paginate(config('pagination.per_page', 10))->withQueryString();
        $barangays = Barangay::orderBy('name')->get(['id','name']);

        return view('meter_readers.index', [
            'readers' => $readers,
            'barangays' => $barangays,
        ]);
    }

    /**
     * Show the form for creating a new meter reader.
     */
    public function create()
    {
        $this->authorizeAdminStaff();
        $barangays = Barangay::orderBy('name')->get(['id','name']);
        return view('meter_readers.create', compact('barangays'));
    }

    /**
     * Store a newly created meter reader.
     */
    public function store(Request $request)
    {
        $this->authorizeAdminStaff();

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'contact_number'  => ['required', 'string', 'max:50'],
            'status'          => ['required', Rule::in(['active','inactive'])],
            'barangay_ids'    => ['nullable', 'array'],
            'barangay_ids.*'  => ['integer', 'exists:barangays,id'],
        ]);

        $user = DB::transaction(function () use ($data) {
            // Auto-generate a unique username from the name
            $base = Str::of($data['name'])->ascii()->lower()->replaceMatches('/[^a-z0-9]+/i', '')->toString();
            if ($base === '') {
                $base = 'reader';
            }
            $candidate = $base;
            $suffix = 1;
            while (User::where('username', $candidate)->exists()) {
                $candidate = $base . $suffix;
                $suffix++;
            }
            $generatedUsername = $candidate;

            // Generate a secure random password (not displayed; for system requirements only)
            $randomPassword = Str::random(32);

            $reader = User::create([
                'name'           => $data['name'],
                'username'       => $generatedUsername,
                'email'          => null,
                'contact_number' => $data['contact_number'],
                'password'       => Hash::make($randomPassword),
                'role'           => 'meter_reader',
                'status'         => $data['status'],
            ]);

            if (!empty($data['barangay_ids'])) {
                $attach = [];
                foreach ($data['barangay_ids'] as $bid) {
                    $attach[$bid] = [
                        'assigned_at' => now(),
                        'assigned_by' => Auth::id(),
                    ];
                }
                $reader->barangays()->attach($attach);
            }

            return $reader;
        });

        /** @var User $user */
        Log::info('New meter reader created', ['reader_id' => $user->getKey(), 'name' => $user->getAttribute('name'), 'barangays_assigned' => count($data['barangay_ids'] ?? [])]);

        return redirect()
            ->route('meter-readers.show', $user)
            ->with('success', 'Meter reader created.');
    }

    /**
     * Display the specified meter reader profile.
     * Note: resource route parameter name is meter_reader.
     *
     * @param User $meter_reader
     * @return View
     */
    public function show(User $meter_reader)
    {
        $this->authorizeAdminStaff();
    
        if (!$meter_reader->isMeterReader()) {
            abort(404);
        }
    
        $reader = $meter_reader->load([
            'barangays:id,name',
            'meterAssignments' => function ($q) {
                $q->with(['waterMeter.consumer'])->orderByDesc('start_at');
            },
        ]);
    
        $submittedCount = MeterReading::where('reader_id', $reader->getKey())->count();
        $pendingCount   = MeterReading::where('reader_id', $reader->getKey())->where('status', 'pending')->count();
        $lastSubmission = MeterReading::where('reader_id', $reader->getKey())->latest('reading_date')->first();
    
        // Active assignments only for current coverage list
        $activeAssignments = $reader->meterAssignments()->active()->with(['waterMeter.consumer'])->get();
    
        // Available meters: unassigned and within reader's barangay coverage
        $readerBarangayIds = $reader->barangays->pluck('id')->all();
        $availableMeters = WaterMeter::with(['consumer:id,name,barangay_id'])
            ->unassigned()
            ->inBarangays($readerBarangayIds)
            ->orderByRaw('CASE WHEN tag_number IS NULL THEN 1 ELSE 0 END, tag_number ASC')
            ->orderBy('serial_number')
            ->limit(500)
            ->get(['id','consumer_id','serial_number','tag_number']);
    
        return view('meter_readers.show', [
            'reader'            => $reader,
            'activeAssignments' => $activeAssignments,
            'submittedCount'    => $submittedCount,
            'pendingCount'      => $pendingCount,
            'lastSubmission'    => $lastSubmission,
            'availableMeters'   => $availableMeters,
        ]);
    }

    /**
     * Show the form for editing the specified meter reader.
     *
     * @param User $meter_reader
     * @return View
     */
    public function edit(User $meter_reader)
    {
        $this->authorizeAdminStaff();

        if (!$meter_reader->isMeterReader()) {
            abort(404);
        }

        $reader = $meter_reader->load(['barangays:id,name']);
        $barangays = Barangay::orderBy('name')->get(['id','name']);

        return view('meter_readers.edit', compact('reader', 'barangays'));
    }

    /**
     * Update the specified meter reader.
     *
     * @param Request $request
     * @param User $meter_reader
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $meter_reader)
    {
        $this->authorizeAdminStaff();

        if (!$meter_reader->isMeterReader()) {
            abort(404);
        }

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'contact_number'  => ['required', 'string', 'max:50'],
            'status'          => ['required', Rule::in(['active','inactive'])],
            'barangay_ids'    => ['nullable', 'array'],
            'barangay_ids.*'  => ['integer', 'exists:barangays,id'],
        ]);

        DB::transaction(function () use ($data, $meter_reader) {
            $update = [
                'name'           => $data['name'],
                'contact_number' => $data['contact_number'],
                'status'         => $data['status'],
            ];
            $meter_reader->update($update);

            if (array_key_exists('barangay_ids', $data)) {
                // Sync with pivot metadata (assigned_by for newly attached)
                $current = $meter_reader->barangays()->pluck('barangays.id')->all();
                $incoming = $data['barangay_ids'] ?? [];
                $toAttach = array_diff($incoming, $current);
                $toDetach = array_diff($current, $incoming);

                if (!empty($toDetach)) {
                    $meter_reader->barangays()->detach($toDetach);
                }
                if (!empty($toAttach)) {
                    $attach = [];
                    foreach ($toAttach as $bid) {
                        $attach[$bid] = [
                            'assigned_at' => now(),
                            'assigned_by' => Auth::id(),
                        ];
                    }
                    $meter_reader->barangays()->attach($attach);
                }
            }
        });

        return redirect()
            ->route('meter-readers.show', $meter_reader)
            ->with('success', 'Meter reader updated.');
    }

    /**
     * Destroy - for safety, perform a deactivate instead of hard delete.
     *
     * @param User $meter_reader
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(User $meter_reader)
    {
        $this->authorizeAdminStaff();

        if (!$meter_reader->isMeterReader()) {
            abort(404);
        }

        $closedCount = 0;
        DB::transaction(function () use ($meter_reader, &$closedCount) {
            // Set status inactive
            $meter_reader->setAttribute('status', 'inactive');
            $meter_reader->save();

            // Close active assignments
            $closedCount = $meter_reader->meterAssignments()->active()->update([
                'active' => false,
                'end_at' => now(),
            ]);
        });

        Log::info('Meter reader deactivated', ['reader_id' => $meter_reader->getKey(), 'name' => $meter_reader->getAttribute('name'), 'admin_id' => Auth::id(), 'closed_assignments' => $closedCount]);

        return redirect()->route('meter-readers.index')->with('success', 'Meter reader deactivated and assignments closed.');
    }

    /**
     * Explicit deactivate endpoint: POST /meter-readers/{reader}/deactivate
     *
     * @param User $reader
     * @return \Illuminate\Http\RedirectResponse
     */
    public function deactivate(User $reader)
    {
        $this->authorizeAdminStaff();

        if (!$reader->isMeterReader()) {
            abort(404);
        }

        $closedCount = 0;
        DB::transaction(function () use ($reader, &$closedCount) {
            $reader->setAttribute('status', 'inactive');
            $reader->save();

            $closedCount = $reader->meterAssignments()->active()->update([
                'active' => false,
                'end_at' => now(),
            ]);
        });

        Log::info('Meter reader deactivated via endpoint', ['reader_id' => $reader->getKey(), 'name' => $reader->getAttribute('name'), 'admin_id' => Auth::id(), 'closed_assignments' => $closedCount]);

        return back()->with('success', 'Meter reader deactivated. All active meter assignments were closed.');
    }

    /**
     * Attach multiple barangays to a reader.
     *
     * @param Request $request
     * @param User $reader
     * @return \Illuminate\Http\RedirectResponse
     */
    public function attachBarangays(Request $request, User $reader)
    {
        $this->authorizeAdminStaff();

        if (!$reader->isMeterReader()) {
            abort(404);
        }

        $data = $request->validate([
            'barangay_ids'   => ['required', 'array', 'min:1'],
            'barangay_ids.*' => ['integer', 'exists:barangays,id'],
        ]);

        $existing = $reader->barangays()->pluck('barangays.id')->all();
        $newIds = array_values(array_diff($data['barangay_ids'], $existing));

        if (!empty($newIds)) {
            $attach = [];
            foreach ($newIds as $bid) {
                $attach[$bid] = [
                    'assigned_at' => now(),
                    'assigned_by' => Auth::id(),
                ];
            }
            $reader->barangays()->attach($attach);
        }

        Log::info('Meter reader barangays attached', ['reader_id' => $reader->getKey(), 'barangays' => $newIds, 'admin_id' => Auth::id()]);

        return back()->with('success', 'Barangays attached to reader.');
    }

    /**
     * Detach a single barangay from a reader.
     *
     * @param User $reader
     * @param Barangay $barangay
     * @return \Illuminate\Http\RedirectResponse
     */
    public function detachBarangay(User $reader, Barangay $barangay)
    {
        $this->authorizeAdminStaff();

        if (!$reader->isMeterReader()) {
            abort(404);
        }

        // Use getKey() to avoid magic property access
        $reader->barangays()->detach($barangay->getKey());

        Log::info('Meter reader barangay detached', [
            'reader_id' => $reader->getKey(),
            'barangay_id' => $barangay->getKey(),
            'admin_id' => Auth::id()
        ]);

        return back()->with('success', 'Barangay detached from reader.');
    }
}