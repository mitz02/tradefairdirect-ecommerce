<?php

namespace App\Console\Commands;

use App\Models\SponsoredProduct;
use Illuminate\Console\Command;

class DeactivateExpiredSponsoredProducts extends Command
{
    protected $signature = 'sponsored-products:deactivate-expired';

    protected $description = 'Deactivate sponsored products whose end_date has passed (duration expired)';

    public function handle(): int
    {
        $count = SponsoredProduct::where('is_active', true)
            ->where('end_date', '<', now()->startOfDay())
            ->update(['is_active' => false]);

        if ($count > 0) {
            $this->info("Deactivated {$count} expired sponsored product(s).");
        }

        return 0;
    }
}
