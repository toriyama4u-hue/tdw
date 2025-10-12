<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumer;
use App\Models\MeterReaderAssignment;
use App\Models\MeterReading;
use App\Models\WaterMeter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;

class MeterReadingsController extends Controller
{
    /**
     * GET /api/meter-readings
     * Returns paginated list of readings submitted by the authenticated meter reader.
     * Used by mobile app to view reading history.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->isMeterReader()) {
            return response()->json(['ok' => false, 'message' => 'Only meter_reader can access readings.'], 403);
        }

        $perPage = min((int) $request->query('per_page', 50), 100);

        $readings = MeterReading::query()
            ->where('reader_id', $user->id)
            ->with(['waterMeter.consumer'])
            ->select(['id', 'water_meter_id', 'reading_date', 'reading_value', 'volume', 'status', 'created_at'])
            ->latest('reading_date')
            ->latest('id')
            ->paginate($perPage);

        $data = $readings->getCollection()->map(function (MeterReading $reading) {
            return [
                'id' => $reading->id,
                'reading_date' => $this->formatDate($reading->reading_date),
                'reading_value' => (float) $reading->reading_value,
                'volume' => $reading->volume !== null ? (float) $reading->volume : null,
                'status' => $reading->status,
                'meter' => $reading->waterMeter ? [
                    'id' => $reading->waterMeter->id,
                    'serial_number' => $reading->waterMeter->serial_number,
                    'tag_number' => $reading->waterMeter->tag_number,
                ] : null,
                'consumer' => $reading->waterMeter?->consumer ? [
                    'id' => $reading->waterMeter->consumer->id,
                    'name' => $reading->waterMeter->consumer->name,
                    'account_number' => $reading->waterMeter->consumer->account_number,
                ] : null,
            ];
        });

        return response()->json([
            'ok' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $readings->currentPage(),
                'per_page' => $readings->perPage(),
                'total' => $readings->total(),
                'last_page' => $readings->lastPage(),
                'from' => $readings->firstItem(),
                'to' => $readings->lastItem(),
            ]
        ]);
    }

    /**
     * GET /api/meter-readings/latest?meter_id=... | ?tag=...
     * Returns the latest reading (validated or pending) for a given meter (by id or by tag).
     * This is used by mobile app for quick access to most recent reading.
     */
    public function latest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'meter_id' => 'nullable|integer|exists:water_meters,id',
            'tag' => 'nullable|string|max:255',
        ]);

        if (empty($validated['meter_id']) && empty($validated['tag'])) {
            return response()->json(['ok' => false, 'message' => 'Provide meter_id or tag.'], 422);
        }

        [$meter, $consumer, $error, $status] = $this->resolveMeterOrFail(
            $validated['meter_id'] ?? null,
            $validated['tag'] ?? null
        );

        if ($error) {
            return response()->json(['ok' => false, 'message' => $error], $status);
        }

        $latest = MeterReading::where('water_meter_id', $meter->id)
            ->latest('reading_date')
            ->latest('id')
            ->first();

        if (!$latest) {
            return response()->json([
                'ok' => false,
                'message' => 'No readings found for this meter.',
                'data' => [
                    'meter' => [
                        'id' => $meter->id,
                        'serial_number' => $meter->serial_number,
                        'tag_number' => $meter->tag_number,
                    ],
                    'consumer' => $consumer ? [
                        'id' => $consumer->id,
                        'name' => $consumer->name,
                        'account_number' => $consumer->account_number,
                    ] : null,
                ],
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $latest->id,
                'reading_value' => (float) $latest->reading_value,
                'reading_date' => $this->formatDate($latest->reading_date),
                'volume' => $latest->volume !== null ? (float) $latest->volume : null,
                'status' => $latest->status,
                'meter' => [
                    'id' => $meter->id,
                    'serial_number' => $meter->serial_number,
                    'tag_number' => $meter->tag_number,
                ],
                'consumer' => $consumer ? [
                    'id' => $consumer->id,
                    'name' => $consumer->name,
                    'account_number' => $consumer->account_number,
                ] : null,
            ]
        ]);
    }

    /**
     * GET /api/meter-readings/last?meter_id=... | ?tag=...
     * Returns the last VALIDATED reading for a given meter (by id or by tag).
     */
    public function last(Request $request): JsonResponse
    {
        [$meter, $consumer, $error, $status] = $this->resolveMeterOrFail($request->query('meter_id'), $request->query('tag'));
        if ($error) {
            return response()->json(['ok' => false, 'message' => $error], $status);
        }

        $last = MeterReading::query()
            ->where('water_meter_id', $meter->id)
            ->where('status', 'validated')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        if (!$last) {
            return response()->json([
                'ok' => false,
                'message' => 'No validated reading found.',
                'data' => [
                    'meter' => [
                        'id' => $meter->id,
                        'serial_number' => $meter->serial_number,
                        'tag_number' => $meter->tag_number,
                    ],
                    'consumer' => $consumer ? [
                        'id' => $consumer->id,
                        'name' => $consumer->name,
                        'account_number' => $consumer->account_number,
                    ] : null,
                ],
            ], 404);
        }

        // Build photo URL from configured disk for readings
        $photoUrl = null;
        if ($last->photo_path) {
            $disk = $this->getReadingsDisk();
            $photoUrl = $disk->url($last->photo_path);
        }

        return response()->json([
            'ok'   => true,
            'data' => [
                'meter' => [
                    'id' => $meter->id,
                    'serial_number' => $meter->serial_number,
                    'tag_number' => $meter->tag_number,
                ],
                'consumer' => $consumer ? [
                    'id' => $consumer->id,
                    'name' => $consumer->name,
                    'account_number' => $consumer->account_number,
                ] : null,
                'reading' => [
                    'id'            => $last->id,
                    'reading_date'  => $this->formatDate($last->reading_date),
                    'reading_value' => $last->reading_value !== null ? (float) $last->reading_value : null,
                    'volume'        => $last->volume !== null ? (float) $last->volume : null,
                    'status'        => $last->status,
                    'captured_at'   => $this->formatDateTime($last->captured_at),
                    'latitude'      => $last->latitude !== null ? (float) $last->latitude : null,
                    'longitude'     => $last->longitude !== null ? (float) $last->longitude : null,
                    'photo_url'     => $photoUrl,
                ],
            ],
        ]);
    }

    /**
     * POST /api/meter-readings
     * Accepts a submission from a meter reader device.
     *
     * Body: multipart/form-data or JSON
     * - meter_id OR tag (one required)
     * - reading_value: decimal
     * - captured_at: ISO datetime string (optional; defaults now)
     * - latitude, longitude: optional
     * - photo: file (optional)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->isMeterReader()) {
            return response()->json(['ok' => false, 'message' => 'Only meter_reader can submit readings.'], 403);
        }

        $validated = $request->validate([
            'meter_id'        => ['nullable', 'integer', 'exists:water_meters,id'],
            'tag'             => ['nullable', 'string', 'max:255'],
            'reading_value'   => ['required', 'numeric'],
            'proposed_amount' => ['nullable', 'numeric'],
            'captured_at'     => ['nullable', 'date'],
            'latitude'        => ['nullable', 'numeric'],
            'longitude'       => ['nullable', 'numeric'],
            'photo'           => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if (empty($validated['meter_id']) && empty($validated['tag'])) {
            return response()->json(['ok' => false, 'message' => 'Provide meter_id or tag.'], 422);
        }

        [$meter, $consumer, $error, $status] = $this->resolveMeterOrFail($validated['meter_id'] ?? null, $validated['tag'] ?? null);
        if ($error) {
            return response()->json(['ok' => false, 'message' => $error], $status);
        }

        // Check assignment: ensure this reader is assigned to the meter (active)
        $assigned = MeterReaderAssignment::query()
            ->where('reader_id', $user->id)
            ->where('water_meter_id', $meter->id)
            ->active()
            ->exists();

        if (!$assigned) {
            // For stricter control, reject; or allow but mark for review. We'll reject here.
            return response()->json(['ok' => false, 'message' => 'You are not assigned to this meter.'], 403);
        }

        $readingValue = (float) $validated['reading_value'];
        $capturedAt   = isset($validated['captured_at'])
            ? Carbon::parse($validated['captured_at'])
            : Carbon::now();

        $readingDate  = $capturedAt->toDateString();

        // Proposed amount (from device, pre-calculated); optional
        $proposedAmount = null;
        if ($request->filled('proposed_amount')) {
            $proposedAmount = (float) $request->input('proposed_amount');
        }

        // Compute delta against last VALIDATED reading_value
        $lastValidated = MeterReading::query()
            ->where('water_meter_id', $meter->id)
            ->where('status', 'validated')
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        $volume = null;
        if ($lastValidated && $lastValidated->reading_value !== null) {
            $prev = (float) $lastValidated->reading_value;
            $volume = max(0, $readingValue - $prev);
        }

        // Handle photo upload (optional)
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('readings', $this->readingsDiskName());
        }

        $created = MeterReading::create([
            'consumer_id'     => $consumer?->id,
            'water_meter_id'  => $meter->id,
            'reader_id'       => $user->id,
            'reading_date'    => $readingDate,
            'reading_value'   => $readingValue,
            'volume'          => $volume,
            'proposed_amount' => $proposedAmount,
            'captured_at'     => $capturedAt,
            'latitude'        => $validated['latitude']   ?? null,
            'longitude'       => $validated['longitude']  ?? null,
            'photo_path'      => $photoPath,
            'status'          => 'pending',
        ]);

        // Build photo URL from configured disk for readings
        $createdPhotoUrl = null;
        if ($created->photo_path) {
            $disk = $this->getReadingsDisk();
            $createdPhotoUrl = $disk->url($created->photo_path);
        }

        return response()->json([
            'ok'   => true,
            'data' => [
                'id'              => $created->id,
                'status'          => $created->status,
                'reading_date'    => $this->formatDate($created->reading_date),
                'reading_value'   => (float) $created->reading_value,
                'volume'          => $created->volume !== null ? (float) $created->volume : null,
                'proposed_amount' => $created->proposed_amount !== null ? (float) $created->proposed_amount : null,
                'photo_url'       => $createdPhotoUrl,
            ],
        ], 201);
    }

    /**
     * Resolve a meter either by meter_id or by Tag (normalized).
     * Returns: array [WaterMeter|null, Consumer|null, errorMessage|null, httpStatusCode]
     */
    protected function resolveMeterOrFail($meterId = null, $tag = null): array
    {
        $meter = null;
        $consumer = null;

        if ($meterId) {
            $meter = WaterMeter::find($meterId);
            if (!$meter) {
                return [null, null, 'Meter not found.', 404];
            }
            $consumer = $meter->consumer;
            return [$meter, $consumer, null, 200];
        }

        if ($tag) {
            $normalized = $this->normalizeTag($tag);

            $meter = WaterMeter::query()
                ->whereNotNull('tag_number')
                ->whereRaw("REPLACE(REPLACE(UPPER(tag_number), '-', ''), ' ', '') = ?", [$normalized])
                ->first();

            if (!$meter) {
                $consumer = Consumer::query()
                    ->whereNotNull('current_tag_number')
                    ->whereRaw("REPLACE(REPLACE(UPPER(current_tag_number), '-', ''), ' ', '') = ?", [$normalized])
                    ->first();

                if ($consumer) {
                    $meter = $consumer->waterMeters()
                        ->orderByDesc('installed_at')
                        ->orderByDesc('id')
                        ->first();
                }
            } else {
                $consumer = $meter->consumer;
            }

            if (!$meter) {
                return [null, null, 'Tag not found.', 404];
            }

            return [$meter, $consumer, null, 200];
        }

        return [null, null, 'Provide meter_id or tag.', 422];
    }

    protected function formatDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value) {
            return Carbon::parse((string) $value)->toDateString();
        }
        return null;
    }

    protected function formatDateTime($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if ($value) {
            return Carbon::parse((string) $value)->toDateTimeString();
        }
        return null;
    }

    protected function normalizeTag(string $s): string
    {
        return strtoupper(str_replace([' ', '-'], '', $s));
    }

    protected function readingsDiskName(): string
    {
        return (string) config('filesystems.readings_disk', env('READINGS_DISK', env('FILESYSTEM_DISK', 'public')));
    }

    protected function getReadingsDisk(): FilesystemAdapter
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk($this->readingsDiskName());
        return $disk;
    }
}
