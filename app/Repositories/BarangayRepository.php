<?php
namespace App\Repositories;

use App\Models\Barangay;

class BarangayRepository implements BarangayRepositoryInterface
{
    public function all()
    {
        return Barangay::all();
    }

    public function find($id)
    {
        return Barangay::find($id);
    }

    public function create(array $data)
    {
        return Barangay::create($data);
    }

    public function update($id, array $data)
    {
        $barangay = Barangay::find($id);
        if ($barangay) {
            $barangay->update($data);
            return $barangay;
        }
        return null;
    }

    public function delete($id)
    {
        $barangay = Barangay::find($id);
        if ($barangay) {
            $barangay->delete();
            return true;
        }
        return false;
    }
}