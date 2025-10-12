<?php
namespace App\Repositories;

use App\Models\Consumer;

class ConsumerRepository implements ConsumerRepositoryInterface
{
    public function all()
    {
        return Consumer::all();
    }
    public function find($id)
    {
        return Consumer::find($id);
    }
    public function create(array $data)
    {
        return Consumer::create($data);
    }
    public function update($id, array $data)
    {
        $consumer = Consumer::find($id);
        if ($consumer) {
            $consumer->update($data);
            return $consumer;
        }
        return null;
    }
    public function delete($id)
    {
        $consumer = Consumer::find($id);
        if ($consumer) {
            $consumer->delete();
            return true;
        }
        return false;
    }
}
