<?php
namespace App\Services;

use App\Repositories\BarangayRepositoryInterface;

class BarangayService implements BarangayServiceInterface
{
    protected BarangayRepositoryInterface $barangayRepository;

    public function __construct(BarangayRepositoryInterface $barangayRepository)
    {
        $this->barangayRepository = $barangayRepository;
    }

    public function getAllBarangays()
    {
        return $this->barangayRepository->all();
    }

    public function getBarangay($id)
    {
        return $this->barangayRepository->find($id);
    }

    public function createBarangay(array $data)
    {
        return $this->barangayRepository->create($data);
    }

    public function updateBarangay($id, array $data)
    {
        return $this->barangayRepository->update($id, $data);
    }

    public function deleteBarangay($id)
    {
        return $this->barangayRepository->delete($id);
    }
}