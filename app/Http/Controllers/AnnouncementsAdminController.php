<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;

class AnnouncementsAdminController extends Controller
{
    /**
     * Display a simple list + create form for announcements.
     */
    public function index(Request $request)
    {
        $announcements = Announcement::query()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('admin.announcements.index', compact('announcements'));
    }

    /**
     * Store a newly created announcement.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'        => ['required', 'string', 'max:160'],
            'message'      => ['required', 'string', 'max:2000'],
            'severity'     => ['nullable', 'in:info,warning,error,success'],
            'published_at' => ['nullable', 'date'],
            'expires_at'   => ['nullable', 'date', 'after:published_at'],
        ]);

        $data['severity'] = $data['severity'] ?? 'info';
        $data['published_at'] = $data['published_at'] ?? now();

        $a = Announcement::create($data);

        // Instrument publish for end-to-end diagnosis
        try {
            Log::info('[AdminAnnouncements] published', [
                'id' => $a->id,
                'title' => $a->title,
                'severity' => $a->severity,
                'published_at' => optional($a->published_at)->toIso8601String(),
                'created_at' => optional($a->created_at)->toIso8601String(),
                'updated_at' => optional($a->updated_at)->toIso8601String(),
            ]);
        } catch (\Throwable $e) {}

        // Bust consumer announcements cache so new items appear immediately on consumer notifications page.
        cache()->forget('consumer_announcements_latest_10');

        // Fan-out to Consumer Portal notifications so it appears under Consumers -> Notifications
        try {
            $publishedAt = $a->published_at;
            if (is_null($publishedAt) || $publishedAt->lte(now())) {
                if (Schema::connection('consumer')->hasTable('portal_notifications')) {
                    // Chunk all portal consumers and bulk-insert rows to reduce memory usage
                    PortalConsumer::query()->select('id')->chunkById(500, function ($chunk) use ($a) {
                        $now = now();
                        $rows = [];
                        foreach ($chunk as $c) {
                            $rows[] = [
                                'consumer_id' => $c->id,
                                'title'       => (string) $a->title,
                                'message'     => (string) $a->message,
                                'created_at'  => $a->published_at ?? $now,
                                'updated_at'  => $now,
                            ];
                        }
                        if (!empty($rows)) {
                            DB::connection('consumer')->table('portal_notifications')->insert($rows);
                        }
                    });
                } else {
                    Log::warning('[AdminAnnouncements] consumer portal_notifications table missing; fan-out skipped.');
                }
            } else {
                Log::info('[AdminAnnouncements] announcement scheduled for future publish; fan-out deferred.', [
                    'id' => $a->id,
                    'publish_at' => optional($a->published_at)->toIso8601String(),
                ]);
            }
        } catch (\Throwable $e) {
            try { Log::warning('[AdminAnnouncements] fan-out error', ['error' => $e->getMessage()]); } catch (\Throwable $e2) {}
        }

        return back()->with('status', 'Announcement published.');
    }
}