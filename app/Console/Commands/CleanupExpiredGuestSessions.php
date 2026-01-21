<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GuestSession;
use Carbon\Carbon;

class CleanupExpiredGuestSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'guest:sessions:cleanup {--days=30 : Number of days of inactivity before cleanup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired guest sessions that have not been converted to users';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) $this->option('days');
        $cutoffDate = Carbon::now()->subDays($days);

        // Find expired sessions that haven't been converted
        $expiredSessions = GuestSession::where('converted_to_user', false)
            ->where(function ($query) use ($cutoffDate) {
                $query->where('expires_at', '<', now())
                    ->orWhere('last_activity', '<', $cutoffDate)
                    ->orWhereNull('last_activity');
            })
            ->get();

        $count = $expiredSessions->count();

        if ($count === 0) {
            $this->info('No expired guest sessions to clean up.');
            return 0;
        }

        // Delete expired sessions (orders will remain but guest_session_id will be null)
        foreach ($expiredSessions as $session) {
            // Keep orders but remove guest_session_id reference
            \App\Models\Buyer\BuyerOrder::where('guest_session_id', $session->id)
                ->update(['guest_session_id' => null]);
            
            $session->delete();
        }

        $this->info("Cleaned up {$count} expired guest session(s).");
        
        return 0;
    }
}
