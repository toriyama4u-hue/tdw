<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Consumer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\BarangayServiceInterface;

class BarangaysController extends Controller
{
    protected BarangayServiceInterface $barangayService;

    public function __construct(BarangayServiceInterface $barangayService)
    {
        $this->barangayService = $barangayService;
    }

    /**
     * Store a newly created barangay.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:barangays,name'],
            'status' => ['required', 'in:active,inactive'],
            'description' => ['nullable', 'string'],
        ]);

        $this->barangayService->createBarangay([
            'name' => $data['name'],
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Barangay created.');
    }

    /**
     * Update the specified barangay.
     */
    public function update(Request $request, Barangay $barangay): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:barangays,name,' . $barangay->id],
            'status' => ['required', 'in:active,inactive'],
            'description' => ['nullable', 'string'],
        ]);

        $this->barangayService->updateBarangay($barangay->id, [
            'name' => $data['name'],
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Barangay updated.');
    }

    /**
     * Remove the specified barangay if no links exist.
     */
    public function destroy(Barangay $barangay): RedirectResponse
    {
        $consumerCount = Consumer::where('barangay_id', $barangay->id)->count();
        $meterReaderCount = User::where('barangay_id', $barangay->id)->where('role', 'meter_reader')->count();

        if ($consumerCount > 0 || $meterReaderCount > 0) {
            return back()->with('error', 'Cannot delete barangay with linked consumers or meter readers.');
        }

        $this->barangayService->deleteBarangay($barangay->id);

        return back()->with('success', 'Barangay deleted.');
    }
}