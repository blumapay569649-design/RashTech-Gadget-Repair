<?php

namespace App\Console\Commands;

use App\Models\SparePart;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('reports:weekly')]
#[Description('Email owners a weekly sales summary')]
class SendWeeklyReport extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $owners = User::where('role', 'owner')->where('status', 'active')->get();
        $total = Transaction::where('payment_date', '>=', now()->subWeek())->sum('amount');
        $count = Transaction::where('payment_date', '>=', now()->subWeek())->count();
        $lowStock = SparePart::where('stock_quantity', '<=', 5)->count();
        foreach ($owners as $o) {
            try {
                Mail::raw(
                    "Weekly summary (last 7 days)\nSales: ".number_format((float) $total, 2)." ({$count} payments)\nLow-stock parts: {$lowStock}\n",
                    function ($m) use ($o) {
                        $m->to($o->email)->subject('RashTech weekly report');
                    }
                );
            } catch (\Throwable $e) {
                // ignore
            }
        }
        $this->info('Sent weekly report to '.$owners->count().' owners.');

        return self::SUCCESS;
    }
}
