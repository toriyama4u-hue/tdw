<?php
namespace App\Services;

interface BarangayServiceInterface
{
    public function getAllBarangays();
    public function getBarangay($id);
    public function createBarangay(array $data);
    public function updateBarangay($id, array $data);
    public function deleteBarangay($id);
}