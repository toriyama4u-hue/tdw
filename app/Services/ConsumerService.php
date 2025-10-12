<?php
namespace App\Services;

use App\Repositories\ConsumerRepositoryInterface;

class ConsumerService implements ConsumerServiceInterface
{
    protected ConsumerRepositoryInterface $consumerRepository;

    public function __construct(ConsumerRepositoryInterface $consumerRepository)
    {
        $this->consumerRepository = $consumerRepository;
    }

    public function getAllConsumers()
    {
        return $this->consumerRepository->all();
    }

    public function getConsumer($id)
    {
        return $this->consumerRepository->find($id);
    }

    public function createConsumer(array $data)
    {
        return $this->consumerRepository->create($data);
    }

    public function updateConsumer($id, array $data)
    {
        return $this->consumerRepository->update($id, $data);
    }

    public function deleteConsumer($id)
    {
        return $this->consumerRepository->delete($id);
    }
}
