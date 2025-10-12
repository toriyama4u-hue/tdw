<?php
namespace App\Services;

interface ConsumerServiceInterface
{
    public function getAllConsumers();
    public function getConsumer($id);
    public function createConsumer(array $data);
    public function updateConsumer($id, array $data);
    public function deleteConsumer($id);
}