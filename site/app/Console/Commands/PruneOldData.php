<?php

namespace App\Console\Commands;

use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\WaiterCall;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes what the privacy policy says is no longer kept (config shop.legal): orders older than keep_orders_years
 * (their lines, history and rating go with them; a CliQ receipt file too), waiter calls of the same age, contact
 * messages older than keep_messages_months, and customers left with no order and no points record. The loyalty
 * ledger is never pruned: a balance is the sum of its rows. Runs daily from routes/console.php.
 */
#[Signature('shop:prune {--dry-run : Count what would be deleted without deleting it}')]
#[Description('Delete orders, waiter calls, contact messages and customers older than the privacy policy keeps them')]
class PruneOldData extends Command
{
    public function handle(): int
    {
        $ordersBefore = now()->subYears((int) config('shop.legal.keep_orders_years'));
        $messagesBefore = now()->subMonths((int) config('shop.legal.keep_messages_months'));
        $dry = (bool) $this->option('dry-run');

        $orders = Order::where('created_at', '<', $ordersBefore);
        $calls = WaiterCall::where('created_at', '<', $ordersBefore);
        $messages = ContactMessage::where('created_at', '<', $messagesBefore);
        $customers = Customer::where('created_at', '<', $ordersBefore)->whereDoesntHave('orders')->whereDoesntHave('loyaltyEntries');

        if ($dry) {
            $this->info(sprintf('Would delete %d orders, %d waiter calls, %d contact messages, %d customers.', $orders->count(), $calls->count(), $messages->count(), $customers->count()));

            return self::SUCCESS;
        }

        $deletedOrders = 0;
        $orders->chunkById(200, function ($chunk) use (&$deletedOrders): void {
            foreach ($chunk as $order) {
                if ($order->receipt_path) {
                    Storage::disk('local')->delete($order->receipt_path);
                }
                $order->delete();
                $deletedOrders++;
            }
        });
        $deletedCalls = $calls->delete();
        $deletedMessages = $messages->delete();
        // After the orders, so a customer whose last order just went is deleted too
        $deletedCustomers = Customer::where('created_at', '<', $ordersBefore)->whereDoesntHave('orders')->whereDoesntHave('loyaltyEntries')->delete();

        $this->info(sprintf('Deleted %d orders, %d waiter calls, %d contact messages, %d customers.', $deletedOrders, $deletedCalls, $deletedMessages, $deletedCustomers));

        return self::SUCCESS;
    }
}
