<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Consumer as AdminConsumer;
use App\Models\WaterMeter as AdminWaterMeter;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;

class BackfillConsumerIdentifiersSeeder extends Seeder
{
    public function run(): void
    {
        // 1) Backfill Admin consumers.current_tag_number from latest tagged meter
        $adminWithoutTag = AdminConsumer::query()
            ->whereNull('current_tag_number')
            ->get();

        foreach ($adminWithoutTag as $c) {
            $meter = AdminWaterMeter::query()
                ->where('consumer_id', $c->id)
                ->whereNotNull('tag_number')
                ->orderByRaw('COALESCE(installed_at, created_at) DESC')
                ->first();

            if ($meter) {
                $c->current_tag_number = $meter->tag_number;
                $c->save();
            }
        }

        // 2) Optional CSV backfill for account_number
        // Place CSV at storage/app/backfill/account_numbers.csv with headers: consumer_id,account_number
        $csv = storage_path('app/backfill/account_numbers.csv');
        if (is_file($csv) && is_readable($csv)) {
            if (($fh = fopen($csv, 'r')) !== false) {
                $header = fgetcsv($fh);
                if (is_array($header)) {
                    $header = array_map(fn($h) => strtolower(trim($h)), $header);
                    while (($row = fgetcsv($fh)) !== false) {
                        $data = [];
                        foreach ($header as $idx => $key) {
                            $data[$key] = $row[$idx] ?? null;
                        }
                        $id = $data['consumer_id'] ?? null;
                        $acct = $data['account_number'] ?? null;
                        if (!$id || !$acct) {
                            continue;
                        }
                        $consumer = AdminConsumer::find($id);
                        if (!$consumer) continue;

                        // enforce uniqueness across consumers
                        $dup = AdminConsumer::query()
                            ->where('account_number', $acct)
                            ->where('id', '!=', $consumer->id)
                            ->exists();
                        if ($dup) {
                            // skip conflicting mapping
                            continue;
                        }

                        $consumer->account_number = $acct;
                        $consumer->save();
                    }
                }
                fclose($fh);
            }
        }

        // 3) Mirror Admin -> Portal consumers (account_number/current_tag_number)
        $admins = AdminConsumer::query()->get();
        foreach ($admins as $a) {
            $portal = PortalConsumer::query()
                ->when(!empty($a->email), function ($q) use ($a) {
                    $q->where('email', $a->email);
                }, function ($q) use ($a) {
                    $q->where('name', $a->name)
                      ->where('phone', $a->phone);
                })
                ->first();

            if ($portal) {
                $changed = false;
                if (!empty($a->account_number) && $portal->account_number !== $a->account_number) {
                    $portal->account_number = $a->account_number;
                    $changed = true;
                }
                if (!empty($a->current_tag_number) && $portal->current_tag_number !== $a->current_tag_number) {
                    $portal->current_tag_number = $a->current_tag_number;
                    $changed = true;
                }
                if ($changed) {
                    $portal->save();
                }
            }
        }
    }
}