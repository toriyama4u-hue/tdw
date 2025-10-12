<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Bill;
use App\Models\Consumer;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\User;
use App\Models\WaterMeter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RecordsController extends Controller
{
    public function index()
    {
        $counts = [
            'consumers' => Consumer::count(),
            'water_meters' => WaterMeter::count(),
            'meter_readings' => MeterReading::count(),
            'bills' => Bill::count(),
            'payments' => Payment::count(),
            'users' => User::count(),
            'barangays' => Barangay::count(),
        ];

        return view('records.index', compact('counts'));
    }

    public function consumers(Request $request)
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

        // Add debug information to help troubleshoot sync issues
        $debugInfo = [
            'total_admin_consumers' => Consumer::count(),
            'total_users_with_consumer_role' => User::where('role', 'consumer')->count(),
            'last_sync_check' => now()->toDateTimeString()
        ];

        if ($request->has('export')) {
            return $this->exportConsumers($consumers);
        }

        return view('records.consumers', compact('consumers', 'debugInfo'));
    }

    public function waterMeters(Request $request)
    {
        $query = WaterMeter::with(['consumer', 'meterReadings']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                  ->orWhere('tag_number', 'like', "%{$search}%")
                  ->orWhereHas('consumer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $waterMeters = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        if ($request->has('export')) {
            return $this->exportWaterMeters($waterMeters);
        }

        return view('records.water_meters', compact('waterMeters'));
    }

    public function meterReadings(Request $request)
    {
        if (Gate::allows('manage-consumers') && !$request->boolean('archive')) {
            return redirect()->route('readings.manual.select_consumer');
        }
        $query = MeterReading::with(['consumer', 'waterMeter']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('consumer', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('waterMeter', fn ($wm) => $wm
                      ->where('serial_number', 'like', "%{$search}%")
                      ->orWhere('tag_number', 'like', "%{$search}%")
                  );
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('reading_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('reading_date', '<=', $request->date_to);
        }

        $meterReadings = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        if ($request->has('export')) {
            return $this->exportMeterReadings($meterReadings);
        }

        return view('records.meter_readings', compact('meterReadings'));
    }

    public function bills(Request $request)
    {
        $query = Bill::with(['consumer', 'waterMeter']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('consumer', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('waterMeter', fn ($wm) => $wm->where('tag_number', 'like', "%{$search}%"))
                  ->orWhere('billing_month', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $bills = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        // Add debug information for billing calculations
        $debugInfo = [
            'total_bills' => Bill::count(),
            'calculation_method' => 'Usage-based with minimum charge protection',
            'rates' => config('billing.rates', []),
            'minimum_charges' => config('billing.min_charge', []),
            'franchise_tax' => config('billing.franchise_tax', 0),
            'last_calculation_check' => now()->toDateTimeString()
        ];

        if ($request->has('export')) {
            return $this->exportBills($bills);
        }

        return view('records.bills', compact('bills', 'debugInfo'));
    }

    public function payments(Request $request)
    {
        $query = Payment::with(['bill.consumer']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('bill.consumer', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                  ->orWhere('method', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        if ($request->has('export')) {
            return $this->exportPayments($payments);
        }

        return view('records.payments', compact('payments'));
    }

    public function users(Request $request)
    {
        $query = User::with(['barangay']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('barangay_id')) {
            $query->where('barangay_id', $request->barangay_id);
        }

        $users = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        if ($request->has('export')) {
            return $this->exportUsers($users);
        }

        return view('records.users', compact('users'));
    }

    public function barangays(Request $request)
    {
        $query = Barangay::with(['consumers', 'users']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $barangays = $query->paginate(config('pagination.per_page', 10))->withQueryString();

        if ($request->has('export')) {
            return $this->exportBarangays($barangays);
        }

        return view('records.barangays', compact('barangays'));
    }

    public function barangayShow(Request $request, Barangay $barangay)
    {
        // Sitio options for filters (distinct values)
        $sitioOptions = Consumer::where('barangay_id', $barangay->id)
            ->whereNotNull('sitio')
            ->distinct()
            ->orderBy('sitio')
            ->pluck('sitio');

        // Quick stats for header
        $totals = Consumer::select(
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active"),
                DB::raw("SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive")
            )
            ->where('barangay_id', $barangay->id)
            ->first();

        // Sitio breakdown
        $sitioBreakdown = Consumer::select(
                'sitio',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active"),
                DB::raw("SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive")
            )
            ->where('barangay_id', $barangay->id)
            ->groupBy('sitio')
            ->orderBy('sitio')
            ->get();

        // Meter coverage (consumers with at least one meter)
        $withMeter = Consumer::where('barangay_id', $barangay->id)
            ->whereHas('waterMeters')
            ->count();

        // Consumers table (search + filters)
        $query = Consumer::where('barangay_id', $barangay->id);

        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('account_number', 'like', "%{$s}%")
                  ->orWhere('current_tag_number', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('sitio')) {
            $query->where('sitio', $request->string('sitio'));
        }

        $consumers = $query->orderBy('name')->paginate(config('pagination.per_page', 10))->withQueryString();

        return view('records.barangays_show', [
            'barangay'       => $barangay,
            'consumers'      => $consumers,
            'sitioOptions'   => $sitioOptions,
            'sitioBreakdown' => $sitioBreakdown,
            'totals'         => $totals,
            'withMeter'      => $withMeter,
        ]);
    }

    // Export methods
    private function exportConsumers($consumers)
    {
        $filename = 'consumers_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($consumers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Name', 'Email', 'Phone', 'Address', 'Status', 'Barangay', 'Created At']);

            foreach ($consumers as $consumer) {
                fputcsv($file, [
                    $consumer->id,
                    $consumer->name,
                    $consumer->email,
                    $consumer->phone,
                    $consumer->address,
                    $consumer->status,
                    $consumer->barangay?->name,
                    $consumer->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    private function exportWaterMeters($waterMeters)
    {
        $filename = 'water_meters_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($waterMeters) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Serial Number', 'Tag Number', 'Consumer', 'Installed At', 'Status', 'Created At']);

            foreach ($waterMeters as $wm) {
                fputcsv($file, [
                    $wm->id,
                    $wm->serial_number,
                    $wm->tag_number,
                    $wm->consumer?->name,
                    $wm->installed_at?->format('Y-m-d'),
                    $wm->status,
                    $wm->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    private function exportMeterReadings($meterReadings)
    {
        $filename = 'meter_readings_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($meterReadings) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Consumer', 'Water Meter', 'Tag Number', 'Reading Date', 'Volume', 'Status', 'Created At']);

            foreach ($meterReadings as $mr) {
                fputcsv($file, [
                    $mr->id,
                    $mr->consumer?->name,
                    $mr->waterMeter?->serial_number,
                    $mr->waterMeter?->tag_number,
                    $mr->reading_date->format('Y-m-d'),
                    $mr->volume,
                    $mr->status,
                    $mr->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    private function exportBills($bills)
    {
        $filename = 'bills_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($bills) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Consumer', 'Tag Number', 'Billing Month', 'Amount', 'Amount Paid', 'Status', 'Due Date', 'Created At']);

            foreach ($bills as $bill) {
                fputcsv($file, [
                    $bill->id,
                    $bill->consumer?->name,
                    $bill->waterMeter?->tag_number,
                    $bill->billing_month->format('Y-m'),
                    $bill->amount,
                    $bill->amount_paid,
                    $bill->status,
                    $bill->due_date?->format('Y-m-d'),
                    $bill->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    private function exportPayments($payments)
    {
        $filename = 'payments_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($payments) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Consumer', 'Amount', 'Status', 'Method', 'Paid At', 'Created At']);

            foreach ($payments as $payment) {
                fputcsv($file, [
                    $payment->id,
                    $payment->bill->consumer?->name,
                    $payment->amount,
                    $payment->status,
                    $payment->method,
                    $payment->paid_at?->format('Y-m-d H:i:s'),
                    $payment->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    private function exportUsers($users)
    {
        $filename = 'users_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($users) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Name', 'Email', 'Role', 'Barangay', 'Created At']);

            foreach ($users as $user) {
                fputcsv($file, [
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->role,
                    $user->barangay?->name,
                    $user->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    private function exportBarangays($barangays)
    {
        $filename = 'barangays_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($barangays) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Name', 'Description', 'Status', 'Consumers Count', 'Users Count', 'Created At']);

            foreach ($barangays as $barangay) {
                fputcsv($file, [
                    $barangay->id,
                    $barangay->name,
                    $barangay->description,
                    $barangay->status,
                    $barangay->consumers->count(),
                    $barangay->users->count(),
                    $barangay->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
