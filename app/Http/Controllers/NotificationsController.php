<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\MeterReading;
use App\Models\User;
use App\Models\MeterReaderAssignment;
use App\Models\WaterMeter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationsController extends Controller
{
    /**
     * List computed notifications with ability to acknowledge (hide) items per session.
     */
    public function index(Request $request)
    {
        $dismissed = collect($request->session()->get('dismissed_notifications', []))->values();

        // Compute notification sources (no duplication of core data)
        $pendingReadings = MeterReading::where('status', 'pending')->count();
        $overdueBills = Bill::whereIn('status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', Carbon::today())
            ->count();
        $unpaidBills = Bill::where('status', 'unpaid')->count();

        // Readers/Assignments activity (last 7 days)
        $sevenDaysAgo = Carbon::today()->subDays(7);
        $newReaders = User::meterReaders()
            ->whereDate('created_at', '>=', $sevenDaysAgo)
            ->count();
        $newAssignments = MeterReaderAssignment::whereDate('start_at', '>=', $sevenDaysAgo)->count();

        // Near-deadline: within 3 days before end of month, meters with no reading in current month
        $daysUntilEnd = Carbon::today()->diffInDays(Carbon::today()->endOfMonth());
        $nearDeadlineCount = 0;
        if ($daysUntilEnd <= 3) {
            $monthStart = Carbon::today()->startOfMonth();
            $monthEnd = Carbon::today()->endOfMonth();
            $nearDeadlineCount = WaterMeter::whereHas('currentAssignment')
                ->whereDoesntHave('meterReadings', function ($q) use ($monthStart, $monthEnd) {
                    $q->whereBetween('reading_date', [$monthStart, $monthEnd]);
                })
                ->count();
        }

        $items = collect([
            [
                'key' => 'pending_meter_readings',
                'title' => 'Pending Meter Readings',
                'message' => "{$pendingReadings} reading(s) require validation before billing.",
                'link' => route('meter_readings.index'),
                'severity' => $pendingReadings > 10 ? 'high' : ($pendingReadings > 0 ? 'medium' : 'low'),
                'count' => $pendingReadings,
            ],
            [
                'key' => 'overdue_bills',
                'title' => 'Overdue Bills',
                'message' => "{$overdueBills} bill(s) are past the due date.",
                'link' => route('billing.index'),
                'severity' => $overdueBills > 10 ? 'high' : ($overdueBills > 0 ? 'medium' : 'low'),
                'count' => $overdueBills,
            ],
            [
                'key' => 'unpaid_bills',
                'title' => 'Unpaid Bills',
                'message' => "{$unpaidBills} bill(s) are currently unpaid.",
                'link' => route('billing.index'),
                'severity' => $unpaidBills > 25 ? 'high' : ($unpaidBills > 0 ? 'medium' : 'low'),
                'count' => $unpaidBills,
            ],
            [
                'key' => 'new_meter_readers',
                'title' => 'New Meter Readers',
                'message' => "{$newReaders} reader(s) added in the last 7 days.",
                'link' => route('meter-readers.index'),
                'severity' => $newReaders > 5 ? 'medium' : 'low',
                'count' => $newReaders,
            ],
            [
                'key' => 'new_meter_assignments',
                'title' => 'New Meter Assignments',
                'message' => "{$newAssignments} assignment(s) created in the last 7 days.",
                'link' => route('meter-readers.index'),
                'severity' => $newAssignments > 10 ? 'medium' : 'low',
                'count' => $newAssignments,
            ],
            [
                'key' => 'near_deadline_unsubmitted',
                'title' => 'Unsubmitted Readings Near Deadline',
                'message' => "{$nearDeadlineCount} meter(s) lack a reading this month with ≤ 3 days remaining.",
                'link' => route('meter_readings.index'),
                'severity' => $nearDeadlineCount > 0 ? 'high' : 'low',
                'count' => $nearDeadlineCount,
            ],
        ])
        // Hide zero-count notifications and those acknowledged this session
        ->filter(fn ($n) => $n['count'] > 0)
        ->reject(fn ($n) => $dismissed->contains($n['key']))
        ->values();

        return view('notifications.index', [
            'items' => $items,
            'dismissed' => $dismissed,
        ]);
    }

    /**
     * Acknowledge a single notification key (session-based).
     */
    public function ack(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string'],
        ]);

        $dismissed = collect($request->session()->get('dismissed_notifications', []));
        if (!$dismissed->contains($data['key'])) {
            $dismissed = $dismissed->push($data['key'])->unique()->values();
            $request->session()->put('dismissed_notifications', $dismissed->all());
        }

        return back()->with('status', 'Notification acknowledged.');
    }

    /**
     * Acknowledge multiple notifications at once (session-based).
     */
    public function ackAll(Request $request)
    {
        $keys = collect($request->input('keys', []))
            ->filter(fn ($k) => is_string($k) && $k !== '')
            ->unique()
            ->values();

        if ($keys->isNotEmpty()) {
            $existing = collect($request->session()->get('dismissed_notifications', []));
            $merged = $existing->merge($keys)->unique()->values();
            $request->session()->put('dismissed_notifications', $merged->all());
        }

        return back()->with('status', 'All visible notifications acknowledged.');
    }
}