<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Consumer;
use App\Models\WaterMeter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;
use App\ConsumerPortal\Models\PortalNotification;
use App\Services\ConsumerServiceInterface;
use App\Services\WaterMeterServiceInterface;

class ConsumersController extends Controller
{
    protected ConsumerServiceInterface $consumerService;
    protected WaterMeterServiceInterface $waterMeterService;

    public function __construct(ConsumerServiceInterface $consumerService, WaterMeterServiceInterface $waterMeterService)
    {
        $this->consumerService = $consumerService;
        $this->waterMeterService = $waterMeterService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Consumer::with(['barangay', 'waterMeters']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('barangay_id')) {
            $query->where('barangay_id', $request->barangay_id);
        }

        $consumers = $query->paginate(config('pagination.per_page', 10))->withQueryString();
        $barangays = Barangay::all();

        return view('consumers.index', compact('consumers', 'barangays'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $barangays = Barangay::all();
        return view('consumers.create', compact('barangays'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:consumers,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'barangay_id' => 'nullable|exists:barangays,id',
            'status' => 'required|in:active,inactive',
            'type' => 'nullable|in:residential,commercial',
        ]);

        // Enforce: if any issued consumer (has account_number or current_tag_number) already has this name,
        // block creation of another consumer with the same name (case/space-insensitive).
        $norm = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) ($validated['name'] ?? ''))));
        $issuedDuplicate = Consumer::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$norm])
            ->where(function ($q) {
                $q->whereNotNull('account_number')->orWhereNotNull('current_tag_number');
            })
            ->exists();
        if ($issuedDuplicate) {
            return back()
                ->withErrors(['name' => 'A consumer with this name has already been issued identifiers (account or tag). Use a unique name.'])
                ->withInput();
        }

        $this->consumerService->createConsumer($validated);

        return redirect()->route('consumers.index')->with('success', 'Consumer created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Consumer $consumer)
    {
        $consumer->load(['barangay', 'waterMeters', 'meterReadings', 'bills']);
        return view('consumers.show', compact('consumer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Consumer $consumer)
    {
        $barangays = Barangay::all();
        return view('consumers.edit', compact('consumer', 'barangays'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Consumer $consumer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:consumers,email,' . $consumer->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'barangay_id' => 'nullable|exists:barangays,id',
            'status' => 'required|in:active,inactive',
            'type' => 'required|in:residential,commercial',
        ]);

        // Normalized name (case/space-insensitive)
        $norm = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) ($validated['name'] ?? ''))));

        // 1) If any issued consumer (other than this one) already owns this name, block.
        $issuedDuplicate = Consumer::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$norm])
            ->where('id', '!=', $consumer->id)
            ->where(function ($q) {
                $q->whereNotNull('account_number')->orWhereNotNull('current_tag_number');
            })
            ->exists();
        if ($issuedDuplicate) {
            return back()
                ->withErrors(['name' => 'A consumer with this name has already been issued identifiers (account or tag). Use a unique name.'])
                ->withInput();
        }

        // 2) If THIS consumer already has identifiers, its name must be globally unique.
        $thisIssued = !empty($consumer->account_number) || !empty($consumer->current_tag_number);
        if ($thisIssued) {
            $anyDuplicate = Consumer::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$norm])
                ->where('id', '!=', $consumer->id)
                ->exists();
            if ($anyDuplicate) {
                return back()
                    ->withErrors(['name' => 'This consumer already has identifiers; the name must be unique across all consumers.'])
                    ->withInput();
            }
        }

        $this->consumerService->updateConsumer($consumer->id, $validated);

        return redirect()->route('consumers.index')->with('success', 'Consumer updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Consumer $consumer)
    {
        // Check if consumer has related records
        if ($consumer->waterMeters()->exists() || $consumer->bills()->exists()) {
            return redirect()->route('consumers.index')->with('error', 'Cannot delete consumer with existing water meters or bills.');
        }

        $this->consumerService->deleteConsumer($consumer->id);

        return redirect()->route('consumers.index')->with('success', 'Consumer deleted successfully.');
    }

    /**
     * Assign water meter to consumer.
     */
    public function assignMeter(Request $request, Consumer $consumer)
    {
        $request->validate([
            'serial_number' => 'required|string|unique:water_meters,serial_number',
            'installed_at' => 'nullable|date',
        ]);

        $this->waterMeterService->createWaterMeter([
            'consumer_id' => $consumer->id,
            'serial_number' => $request->serial_number,
            'installed_at' => $request->installed_at,
            'status' => 'active',
        ]);

        return redirect()->route('consumers.show', $consumer)->with('success', 'Water meter assigned successfully.');
    }

    /**
     * Remove water meter from consumer.
     */
    public function removeMeter(Consumer $consumer, WaterMeter $waterMeter)
    {
        if ($waterMeter->consumer_id !== $consumer->id) {
            abort(403);
        }

        // Check if meter has readings or bills
        if ($waterMeter->meterReadings()->exists() || $waterMeter->bills()->exists()) {
            return redirect()->route('consumers.show', $consumer)->with('error', 'Cannot remove meter with existing readings or bills.');
        }

        $this->waterMeterService->deleteWaterMeter($waterMeter->id);

        return redirect()->route('consumers.show', $consumer)->with('success', 'Water meter removed successfully.');
    }

    /**
     * Show form to issue Account Number and Tag Number for a consumer.
     */
    public function issueIdsForm(Consumer $consumer)
    {
        $waterMeters = $consumer->waterMeters()
            ->orderByDesc('created_at')
            ->get(['id', 'serial_number', 'tag_number', 'installed_at', 'status']);

        return view('consumers.issue_identifiers', compact('consumer', 'waterMeters'));
    }

    /**
     * Persist issuance of Account Number and Tag Number.
     */
    public function issueIdsStore(Request $request, Consumer $consumer)
    {
        $validated = $request->validate([
            'account_number' => ['required', 'string', 'max:50', 'unique:consumers,account_number'],
            'tag_number'     => ['required', 'string', 'max:50', 'unique:water_meters,tag_number'],
            'mode'           => ['required', 'in:existing,new'],
            'existing_meter_id' => ['required_if:mode,existing', 'nullable', 'integer', 'exists:water_meters,id'],
            'serial_number'  => ['required_if:mode,new', 'nullable', 'string', 'max:100', 'unique:water_meters,serial_number'],
            'installed_at'   => ['nullable', 'date'],
            'type'           => ['nullable', 'in:residential,commercial'],
        ]);

        // Enforce unique issued name before issuing identifiers
        $normName = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $consumer->name)));
        $conflict = Consumer::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normName])
            ->where('id', '!=', $consumer->id)
            ->where(function ($q) { $q->whereNotNull('account_number')->orWhereNotNull('current_tag_number'); })
            ->exists();
        if ($conflict) {
            return back()
                ->withErrors(['name' => 'Cannot issue identifiers because another consumer with this name already has identifiers. Use a unique name.'])
                ->withInput();
        }

        $tagNumber = $validated['tag_number'];

        // Admin DB changes only (single-connection transaction)
        DB::transaction(function () use ($consumer, $validated, $tagNumber) {
            if (($validated['mode'] ?? null) === 'existing') {
                $meter = WaterMeter::query()->lockForUpdate()->findOrFail($validated['existing_meter_id']);
                if ($meter->consumer_id !== $consumer->id) {
                    abort(422, 'Selected meter does not belong to this consumer.');
                }
                $meter->tag_number = $tagNumber;
                $meter->save();
            } else {
                $this->waterMeterService->createWaterMeter([
                    'consumer_id'   => $consumer->id,
                    'serial_number' => $validated['serial_number'],
                    'tag_number'    => $tagNumber,
                    'installed_at'  => $validated['installed_at'] ?? null,
                    'status'        => 'active',
                ]);
            }

            $consumer->account_number     = $validated['account_number'];
            $consumer->current_tag_number = $tagNumber;
            if (!empty($validated['type']) && in_array($validated['type'], ['residential','commercial'], true)) {
                $consumer->type = $validated['type'];
            }
            $consumer->save();
        });

        // Mirror to consumer (portal) DB with retry to avoid 1205 lock wait timeouts
        $this->withPortalRetry(function () use ($consumer, $validated, $tagNumber) {
            $portal = $this->findPortalConsumer($consumer);
            if ($portal) {
                $portal->account_number = $validated['account_number'];
                $portal->current_tag_number = $tagNumber;
                $portal->save();

                $this->safeCreatePortalNotification(
                    (int) $portal->id,
                    'Identifiers issued',
                    sprintf(
                        'Your Account Number (%s) and Meter Tag Number (%s) have been issued.',
                        $validated['account_number'],
                        $tagNumber
                    )
                );
            }
        });

        return redirect()
            ->route('consumers.show', $consumer)
            ->with('success', 'Identifiers issued successfully.');
    }

    /**
     * Show form to replace the consumer's current Tag Number (preserve history).
     */
    public function replaceTagForm(Consumer $consumer)
    {
        // Only allow selecting meters that do NOT have a tag_number to avoid altering history
        $availableMeters = $consumer->waterMeters()
            ->whereNull('tag_number')
            ->orderByDesc('created_at')
            ->get(['id', 'serial_number', 'tag_number', 'installed_at', 'status']);

        return view('consumers.replace_tag', compact('consumer', 'availableMeters'));
    }

    /**
     * Persist meter replacement: assign a new unique Tag Number to a NEW or untagged meter,
     * and update consumer.current_tag_number (do not touch old meters or their tag_number).
     */
    public function replaceTagStore(Request $request, Consumer $consumer)
    {
        $validated = $request->validate([
            'tag_number'        => ['required', 'string', 'max:50', 'unique:water_meters,tag_number'],
            'mode'              => ['required', 'in:existing,new'],
            'existing_meter_id' => ['required_if:mode,existing', 'nullable', 'integer', 'exists:water_meters,id'],
            'serial_number'     => ['required_if:mode,new', 'nullable', 'string', 'max:100', 'unique:water_meters,serial_number'],
            'installed_at'      => ['nullable', 'date'],
        ]);

        // Enforce unique issued name before replacing tag
        $normName = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $consumer->name)));
        $conflict = Consumer::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normName])
            ->where('id', '!=', $consumer->id)
            ->where(function ($q) { $q->whereNotNull('account_number')->orWhereNotNull('current_tag_number'); })
            ->exists();
        if ($conflict) {
            return back()
                ->withErrors(['name' => 'Cannot update meter tag because another consumer with this name already has identifiers. Rename the consumer first to a unique name.'])
                ->withInput();
        }

        $newTag = $validated['tag_number'];

        // Admin DB changes only
        DB::transaction(function () use ($consumer, $validated, $newTag) {
            if (($validated['mode'] ?? null) === 'existing') {
                $meter = WaterMeter::query()->lockForUpdate()->findOrFail($validated['existing_meter_id']);

                if ($meter->consumer_id !== $consumer->id) {
                    abort(422, 'Selected meter does not belong to this consumer.');
                }
                if (!empty($meter->tag_number)) {
                    abort(422, 'Selected meter already has a tag number. To preserve history, choose an untagged meter or create a new one.');
                }

                $meter->tag_number = $newTag;
                $meter->save();
            } else {
                // Create a brand-new meter to preserve history of old meters/readings
                $this->waterMeterService->createWaterMeter([
                    'consumer_id'   => $consumer->id,
                    'serial_number' => $validated['serial_number'],
                    'tag_number'    => $newTag,
                    'installed_at'  => $validated['installed_at'] ?? null,
                    'status'        => 'active',
                ]);
            }

            // Update the consumer's current tag reference
            $consumer->current_tag_number = $newTag;
            $consumer->save();
        });

        // Mirror to consumer portal DB with retry
        $this->withPortalRetry(function () use ($consumer, $newTag) {
            $portal = $this->findPortalConsumer($consumer);
            if ($portal) {
                $portal->current_tag_number = $newTag;
                $portal->save();

                $this->safeCreatePortalNotification(
                    (int) $portal->id,
                    'Meter replaced',
                    sprintf('Your meter has been replaced. New Tag Number: %s.', $newTag)
                );
            }
        });

        return redirect()
            ->route('consumers.show', $consumer)
            ->with('success', 'Tag Number updated. Historical readings/bills preserved.');
    }

    /**
     * Quick deactivate action (keeps history intact).
     */
    public function deactivate(Consumer $consumer)
    {
        $consumer->status = 'inactive';
        $consumer->save();

        return back()->with('success', 'Consumer deactivated.');
    }

    /**
     * Run a closure in the consumer (portal) connection with retry on lock wait timeouts.
     */
    private function withPortalRetry(callable $fn, int $attempts = 3, int $sleepMs = 150): void
    {
        for ($i = 1; $i <= $attempts; $i++) {
            try {
                DB::connection('consumer')->transaction(function () use ($fn) {
                    // Keep the session's lock wait sane in case of stalled locks
                    try { DB::connection('consumer')->statement('SET SESSION innodb_lock_wait_timeout = 5'); } catch (\Throwable $e) {}
                    $fn();
                });
                return;
            } catch (QueryException $e) {
                $errno = $e->errorInfo[1] ?? null;
                $isTimeout = ($errno === 1205) || (stripos((string) $e->getMessage(), 'lock wait timeout') !== false);
                if ($i < $attempts && $isTimeout) {
                    usleep($sleepMs * 1000);
                    continue;
                }
                throw $e;
            }
        }
    }

    /**
     * Check if the portal notifications table exists on the consumer connection.
     */
    private function portalNotifTableExists(): bool
    {
        try {
            return Schema::connection('consumer')->hasTable((new PortalNotification())->getTable());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Safely create a portal notification if the table exists, ignoring "table not found".
     */
    private function safeCreatePortalNotification(int $portalId, string $title, string $message): void
    {
        if (!$this->portalNotifTableExists()) {
            return;
        }
        try {
            PortalNotification::query()->create([
                'consumer_id' => $portalId,
                'title'       => $title,
                'message'     => $message,
            ]);
        } catch (QueryException $e) {
            $errno = $e->errorInfo[1] ?? null;
            // 1146 = table doesn't exist; silently ignore to avoid 500s in non-migrated environments
            if ($errno !== 1146 && stripos((string) $e->getMessage(), 'Base table or view not found') === false) {
                throw $e;
            }
        } catch (\Throwable $e) {
            // Swallow any table-missing errors; rethrow other unexpected exceptions
            if (stripos((string) $e->getMessage(), 'Base table or view not found') === false) {
                throw $e;
            }
        }
    }

    /**
     * Find a portal consumer record that corresponds to the given admin consumer.
     */
    private function findPortalConsumer(Consumer $consumer): ?PortalConsumer
    {
        return PortalConsumer::query()
            ->when(!empty($consumer->email), function ($q) use ($consumer) {
                $q->where('email', $consumer->email);
            }, function ($q) use ($consumer) {
                $q->where('name', $consumer->name)
                  ->where('phone', $consumer->phone);
            })
            ->first();
    }
}
