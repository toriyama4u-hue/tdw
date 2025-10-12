<?php
namespace App\Repositories;

use App\Models\WaterMeter;

class WaterMeterRepository implements WaterMeterRepositoryInterface
{
    public function all()
    {
        return WaterMeter::all();
    }

    public function find($id)
    {
        return WaterMeter::find($id);
    }

    public function create(array $data)
    {
        return WaterMeter::create($data);
    }

    public function update($id, array $data)
    {
        $meter = WaterMeter::find($id);
        if ($meter) {
            $meter->update($data);
            return $meter;
        }
        return null;
    }

    public function delete($id)
    {
        $meter = WaterMeter::find($id);
        if ($meter) {
            $meter->delete();
            return true;
        }
        return false;
    }
}