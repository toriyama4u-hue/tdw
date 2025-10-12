<?php

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;

// Bootstrap a minimal Illuminate environment (uses existing .env and config)
putenv('APP_ENV=local');
$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Find a bill and create a payment
$bill = App\Models\Bill::first();
if (!$bill) {
    echo "No bill found to test\n";
    exit(1);
}

$originalStatus = $bill->status;
echo "Bill #{$bill->id} original status: {$originalStatus}, amount_paid: {$bill->amount_paid}\n";

$payment = App\Models\Payment::create([
    'bill_id' => $bill->id,
    'amount' => min(1.00, max(0.01, (float) ($bill->amount - $bill->amount_paid))),
    'status' => 'completed',
    'method' => 'cash',
    'paid_at' => date('Y-m-d H:i:s'),
]);

echo "Created payment #{$payment->id} for bill {$bill->id} amount {$payment->amount}\n";

$bill->refresh();
echo "After create: status: {$bill->status}, amount_paid: {$bill->amount_paid}\n";

// Cleanup test payment
$payment->delete();
$bill->refresh();
echo "After delete payment: status: {$bill->status}, amount_paid: {$bill->amount_paid}\n";

echo "Done\n";
