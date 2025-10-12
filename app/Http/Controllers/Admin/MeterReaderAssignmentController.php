<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MeterReaderAssignment;
use App\Models\User;
use App\Models\WaterMeter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MeterReaderAssignmentController extends Controller
{
    private function authorizeAdminStaff(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $role = $user instanceof User ? (string) $user->getAttribute('role') : null;
        if (!in_array($role, ['admin', 'staff'], true)) {
            abort(403, 'Only admin/staff can manage meter reader assignments.');
        }
    }

    /**
     * Assign meters to a reader by Tag Numbers (bulk supported).
     * Route: POST meter-readers/{reader}/assign-meters
     */
    public function assignMeters(Request $request, User $reader)
    {
        $this->authorizeAdminStaff();

        if (!$reader->isMeterReader()) {
            abort(404);
        }

        // Accept either a textarea string "tags" or an array "tag_numbers"
        $validated = $request->validate([
            'tags'         => ['nullable', 'string'],
            'tag_numbers'  => ['nullable', 'array'],
            'tag_numbers.*'=> ['string', 'max:100'],
        ]);

        $tags = [];
        if (!empty($validated['tag_numbers']) && is_array($validated['tag_numbers'])) {
            $tags = $validated['tag_numbers'];
        } elseif (!empty($validated['tags'])) {
            // Split by comma, newline, or whitespace; keep alphanum + dashes/underscores
            $raw  = preg_split('/[\s,]+/u', $validated['tags']) ?: [];
            $tags = array_filter(array_map(function ($t) {
                $t = trim((string)$t);
                return $t !== '' ? $t : null;
            }, $raw));
        }

        $tags = array_values(array_unique($tags));

        if (empty($tags)) {
            return back()->with('error', 'Provide at least one Tag Number to assign.');
        }

        // Fetch meters keyed by tag_number and eager-load consumer for coverage checks
        $meters = WaterMeter::with(['consumer:id,barangay_id'])->whereIn('tag_number', $tags)->get()->keyBy('tag_number');

        $unknown = [];
        $assigned = 0;
        $skippedSameReader = 0;
        $reassigned = 0;
        $assignedTags = [];
        $outOfCoverage = [];
        $readerBarangayIds = $reader->barangays()->pluck('barangays.id')->all();

        DB::transaction(function () use ($tags, $meters, $reader, $readerBarangayIds, &$unknown, &$assigned, &$skippedSameReader, &$reassigned, &$assignedTags, &$outOfCoverage) {
            $now = now();

            foreach ($tags as $tag) {
                $meter = $meters->get($tag);
                if (!$meter) {
                    $unknown[] = $tag;
                    continue;
                }

                // Enforce barangay coverage: meter's consumer must be within reader's assigned barangays
                $consumerBarangayId = (int) ($meter->consumer->barangay_id ?? 0);
                if (!in_array($consumerBarangayId, $readerBarangayIds, true)) {
                    $outOfCoverage[] = $tag;
                    continue;
                }

                // If already assigned to this reader and active, skip
                $existingForReader = MeterReaderAssignment::where('water_meter_id', $meter->getKey())
                    ->where('reader_id', $reader->getKey())
                    ->active()
                    ->first();

                if ($existingForReader) {
                    $skippedSameReader++;
                    continue;
                }

                // Close any active assignments for this meter (across all readers)
                $closed = MeterReaderAssignment::where('water_meter_id', $meter->getKey())
                    ->active()
                    ->update([
                        'active' => false,
                        'end_at' => $now,
                    ]);

                if ($closed > 0) {
                    $reassigned++;
                }

                // Create new assignment
                MeterReaderAssignment::create([
                    'reader_id'      => $reader->getKey(),
                    'water_meter_id' => $meter->getKey(),
                    'start_at'       => $now,
                    'active'         => true,
                    'assigned_by'    => Auth::id(),
                ]);

                $assignedTags[] = $tag;
                $assigned++;
            }
        });

        if ($assigned > 0) {
            Log::info('Assigned meters to reader', [
                'reader_id' => $reader->getKey(),
                'assigned' => $assigned,
                'reassigned_closed' => $reassigned,
            ]);
        }

        $msg = "{$assigned} meter(s) assigned.";
        if ($skippedSameReader > 0) {
            $msg .= " {$skippedSameReader} already assigned to this reader and were skipped.";
        }
        if (!empty($unknown)) {
            $msg .= " Unknown tag(s): " . implode(', ', array_slice($unknown, 0, 10));
            if (count($unknown) > 10) {
                $msg .= sprintf(' ... and %d more.', count($unknown) - 10);
            }
        }
        if (!empty($outOfCoverage)) {
            $msg .= " Out-of-coverage tag(s): " . implode(', ', array_slice($outOfCoverage, 0, 10));
            if (count($outOfCoverage) > 10) {
                $msg .= sprintf(' ... and %d more.', count($outOfCoverage) - 10);
            }
        }
 
        return back()->with($assigned > 0 ? 'success' : 'warning', $msg);
    }
 
    /**
     * Assign meters to a reader from the Available list (IDs).
     * Route: POST meter-readers/{reader}/assign-from-available
     */
    public function assignFromAvailable(Request $request, User $reader)
    {
        $this->authorizeAdminStaff();
 
        if (!$reader->isMeterReader()) {
            abort(404);
        }
 
        $data = $request->validate([
            'water_meter_ids'   => ['required', 'array', 'min:1'],
            'water_meter_ids.*' => ['integer', 'exists:water_meters,id'],
        ]);
 
        $ids = array_values(array_unique($data['water_meter_ids']));
 
        // Preload meters and their consumers for coverage checks
        $meters = WaterMeter::with(['consumer:id,barangay_id'])->whereIn('id', $ids)->get()->keyBy('id');
 
        $assigned = 0;
        $skippedSameReader = 0;
        $reassigned = 0;
        $outOfCoverage = [];
        $missing = [];
        $readerBarangayIds = $reader->barangays()->pluck('barangays.id')->all();
 
        DB::transaction(function () use ($ids, $meters, $reader, $readerBarangayIds, &$assigned, &$skippedSameReader, &$reassigned, &$outOfCoverage, &$missing) {
            $now = now();
            foreach ($ids as $id) {
                $meter = $meters->get((int)$id);
                if (!$meter) {
                    $missing[] = $id;
                    continue;
                }
 
                // Enforce barangay coverage
                $consumerBarangayId = (int) ($meter->consumer->barangay_id ?? 0);
                if (!in_array($consumerBarangayId, $readerBarangayIds, true)) {
                    $outOfCoverage[] = $id;
                    continue;
                }
 
                // Skip if already assigned to this reader
                $existingForReader = MeterReaderAssignment::where('water_meter_id', $meter->getKey())
                    ->where('reader_id', $reader->getKey())
                    ->active()
                    ->first();
                if ($existingForReader) {
                    $skippedSameReader++;
                    continue;
                }
 
                // Close any existing active assignments for this meter
                $closed = MeterReaderAssignment::where('water_meter_id', $meter->getKey())
                    ->active()
                    ->update([
                        'active' => false,
                        'end_at' => $now,
                    ]);
                if ($closed > 0) {
                    $reassigned++;
                }
 
                // Create new assignment
                MeterReaderAssignment::create([
                    'reader_id'      => $reader->getKey(),
                    'water_meter_id' => $meter->getKey(),
                    'start_at'       => $now,
                    'active'         => true,
                    'assigned_by'    => Auth::id(),
                ]);
 
                $assigned++;
            }
        });
 
        $msg = "{$assigned} meter(s) assigned.";
        if ($skippedSameReader > 0) {
            $msg .= " {$skippedSameReader} already assigned to this reader and were skipped.";
        }
        if (!empty($outOfCoverage)) {
            $msg .= " Out-of-coverage meter ID(s): " . implode(', ', array_slice($outOfCoverage, 0, 10));
            if (count($outOfCoverage) > 10) {
                $msg .= sprintf(' ... and %d more.', count($outOfCoverage) - 10);
            }
        }
        if (!empty($missing)) {
            $msg .= " Some selected meter(s) were not found.";
        }
 
        return back()->with($assigned > 0 ? 'success' : 'warning', $msg);
    }
 
    /**
     * Close an assignment (end coverage) without deleting.
     * Route: POST meter-readers/{reader}/assignments/{assignment}/close
     */
    public function close(User $reader, MeterReaderAssignment $assignment)
    {
        $this->authorizeAdminStaff();

        if (!$reader->isMeterReader() || $assignment->reader_id !== $reader->getKey()) {
            abort(404);
        }

        if ($assignment->isActive()) {
            $assignment->update([
                'active' => false,
                'end_at' => now(),
            ]);
        }

        return back()->with('success', 'Assignment closed.');
    }

    /**
     * Unassign (idempotent close) - uses DELETE for UI semantics, but keeps history.
     * Route: DELETE meter-readers/{reader}/assignments/{assignment}
     */
    public function unassign(User $reader, MeterReaderAssignment $assignment)
    {
        $this->authorizeAdminStaff();

        if (!$reader->isMeterReader() || $assignment->reader_id !== $reader->getKey()) {
            abort(404);
        }

        if ($assignment->isActive()) {
            $assignment->update([
                'active' => false,
                'end_at' => now(),
            ]);
        }

        return back()->with('success', 'Assignment ended.');
    }
}