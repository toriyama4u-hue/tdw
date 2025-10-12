<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumer;
use App\Models\WaterMeter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagLookupController extends Controller
{
    public function show(Request $request, string $tag): JsonResponse
    {
        $normalized = $this->normalizeTag($tag);

        // Prefer direct WaterMeter tag_number match
        $meter = WaterMeter::query()
            ->whereNotNull('tag_number')
            ->whereRaw("REPLACE(REPLACE(UPPER(tag_number), '-', ''), ' ', '') = ?", [$normalized])
            ->first();

        $consumer = null;

        if ($meter) {
            $consumer = $meter->consumer;
        } else {
            // Fallback: Consumer current_tag_number
            $consumer = Consumer::query()
                ->whereNotNull('current_tag_number')
                ->whereRaw("REPLACE(REPLACE(UPPER(current_tag_number), '-', ''), ' ', '') = ?", [$normalized])
                ->first();

            if ($consumer) {
                // Try to resolve their active/latest meter
                $meter = $consumer->waterMeters()
                    ->orderByDesc('installed_at')
                    ->orderByDesc('id')
                    ->first();
            }
        }

        if (!$meter && !$consumer) {
            return response()->json([
                'ok' => false,
                'message' => 'Tag not found.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'tag_number' => $meter?->tag_number ?? $consumer?->current_tag_number,
                'meter' => $meter ? [
                    'id' => $meter->id,
                    'serial_number' => $meter->serial_number,
                    'status' => $meter->status,
                ] : null,
                'consumer' => $consumer ? [
                    'id' => $consumer->id,
                    'name' => $consumer->name,
                    'address' => $consumer->address,
                    'account_number' => $consumer->account_number,
                    'barangay_id' => $consumer->barangay_id,
                ] : null,
            ],
        ]);
    }

    protected function normalizeTag(string $s): string
    {
        return strtoupper(str_replace([' ', '-'], '', $s));
    }
}