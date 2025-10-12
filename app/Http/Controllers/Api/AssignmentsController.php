<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MeterReaderAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentsController extends Controller
{
    /**
     * GET /api/assignments
     * Returns active meter assignments for the authenticated meter reader.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->isMeterReader()) {
            return response()->json(['ok' => false, 'message' => 'Only meter_reader can access assignments.'], 403);
        }

        $assignments = MeterReaderAssignment::query()
            ->with(['waterMeter.consumer'])
            ->where('reader_id', $user->id)
            ->active()
            ->orderByDesc('start_at')
            ->get();

        $data = $assignments->map(function (MeterReaderAssignment $a) {
            $meter = $a->waterMeter;
            $consumer = $meter?->consumer;

            return [
                'assignment_id' => $a->id,
                'start_at' => optional($a->start_at)->toDateTimeString(),
                'active' => $a->isActive(),
                'meter' => $meter ? [
                    'id' => $meter->id,
                    'serial_number' => $meter->serial_number,
                    'tag_number' => $meter->tag_number,
                    'status' => $meter->status,
                ] : null,
                'consumer' => $consumer ? [
                    'id' => $consumer->id,
                    'name' => $consumer->name,
                    'account_number' => $consumer->account_number,
                    'address' => $consumer->address,
                    'barangay_id' => $consumer->barangay_id,
                ] : null,
            ];
        });

        return response()->json([
            'ok' => true,
            'data' => $data,
        ]);
    }
}