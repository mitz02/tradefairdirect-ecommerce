<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Buyer\BuyerProductHistory;
use Carbon\Carbon;

class CleanOldProductHistory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'history:clean-old';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete browsing history older than 1 day';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $oneDayAgo = Carbon::now()->subDay();
        
        $deleted = BuyerProductHistory::where('viewed_at', '<', $oneDayAgo)->delete();
        
        $this->info("Deleted {$deleted} old browsing history records.");
        
        return Command::SUCCESS;
    }
}
