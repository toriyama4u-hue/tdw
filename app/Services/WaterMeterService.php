<?php
namespace App\Services;

use App\Repositories\WaterMeterRepositoryInterface;

class WaterMeterService implements WaterMeterServiceInterface
{
    protected WaterMeterRepositoryInterface $waterMeterRepository;

    public function __construct(WaterMeterRepositoryInterface $waterMeterRepository)
    {
        $this->waterMeterRepository = $waterMeterRepository;
    }

    public function getAllWaterMeters()
    {
        return $this->waterMeterRepository->all();
    }

    public function getWaterMeter($id)
    {
        return $this->waterMeterRepository->find($id);
    }

    public function createWaterMeter(array $data)
    {
        return $this->waterMeterRepository->create($data);
    }

    public function updateWaterMeter($id, array $data)
    {
        return $this->waterMeterRepository->update($id, $data);
    }

    public function deleteWaterMeter($id)
    {
        return $this->waterMeterRepository->delete($id);
    }
}