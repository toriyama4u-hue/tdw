<?php
namespace App\Services;

interface WaterMeterServiceInterface
{
    public function getAllWaterMeters();
    public function getWaterMeter($id);
    public function createWaterMeter(array $data);
    public function updateWaterMeter($id, array $data);
    public function deleteWaterMeter($id);
}