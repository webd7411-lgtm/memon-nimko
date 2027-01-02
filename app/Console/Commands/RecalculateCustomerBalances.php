<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Customer;
use App\Models\CustomerLedger;

class RecalculateCustomerBalances extends Command
{
    protected $signature = 'customers:recalculate-balances {--dry-run : Preview changes without modifying the database}';

    protected $description = 'Fix Paid on Sale payment amounts and recalculate closing_balance for all customers';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode (no database changes will be saved).');
        }

        // 1. Fix customer_payments rows created during sales where amount was capped at net instead of cash + card
        $salePayments = DB::table('customer_payments')
            ->where('note', 'like', 'Paid on Sale (%')
            ->get();

        $fixedPaymentsCount = 0;
        foreach ($salePayments as $cp) {
            if (!preg_match('/Paid on Sale \(([^)]+)\)/', (string) $cp->note, $m)) {
                continue;
            }
            $invoiceNo = trim($m[1]);
            $sale = DB::table('sales')->where('invoice_no', $invoiceNo)->first();
            if (!$sale) {
                continue;
            }

            $actualPaid = (float) ($sale->cash ?? 0) + (float) ($sale->card ?? 0);
            if ($actualPaid > 0 && abs((float) $cp->amount - $actualPaid) > 0.01) {
                $fixedPaymentsCount++;
                $this->line("Payment #{$cp->id} ({$invoiceNo}): {$cp->amount} -> {$actualPaid}");
                if (!$dryRun) {
                    DB::table('customer_payments')
                        ->where('id', $cp->id)
                        ->update([
                            'amount'     => $actualPaid,
                            'cash'       => (float) ($sale->cash ?? 0),
                            'card'       => (float) ($sale->card ?? 0),
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        // 2. Recalculate closing_balance for every customer
        $customers = Customer::all();
        $updatedLedgersCount = 0;

        foreach ($customers as $customer) {
            $opening = (float) ($customer->opening_balance ?? 0);

            $totalSales = (float) DB::table('sales')
                ->where('customer', (string) $customer->id)
                ->where(function ($q) {
                    $q->where('is_trial', 0)->orWhereNull('is_trial');
                })
                ->sum('total_net');

            $totalReturns = (float) DB::table('sales_returns')
                ->join('sales', 'sales_returns.sale_id', '=', 'sales.id')
                ->where('sales.customer', (string) $customer->id)
                ->sum('sales_returns.total_net');

            $totalPayments = (float) DB::table('customer_payments')
                ->where('customer_id', $customer->id)
                ->sum('amount');

            $trueBalance = round($opening + $totalSales - $totalReturns - $totalPayments, 2);

            $latestLedger = CustomerLedger::where('customer_id', $customer->id)
                ->orderBy('id', 'desc')
                ->first();

            $currentClosing = $latestLedger ? round((float) $latestLedger->closing_balance, 2) : $opening;

            if (abs($currentClosing - $trueBalance) > 0.01) {
                $updatedLedgersCount++;
                $this->line("Customer #{$customer->id} ({$customer->customer_name}): {$currentClosing} -> {$trueBalance}");

                if (!$dryRun) {
                    if ($latestLedger) {
                        $latestLedger->closing_balance = $trueBalance;
                        $latestLedger->save();
                    } else {
                        CustomerLedger::create([
                            'customer_id'      => $customer->id,
                            'admin_or_user_id' => 1,
                            'previous_balance' => $opening,
                            'opening_balance'  => $opening,
                            'closing_balance'  => $trueBalance,
                        ]);
                    }
                }
            }
        }

        $this->info("Done! Payments fixed: {$fixedPaymentsCount}, Customer ledgers updated: {$updatedLedgersCount}.");

        return self::SUCCESS;
    }
}
