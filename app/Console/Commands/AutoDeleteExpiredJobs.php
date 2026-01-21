<?php

namespace App\Console\Commands;

use App\Models\AdminJobSetting;
use App\Models\VendorJob;
use App\Models\VendorNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AutoDeleteExpiredJobs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jobs:auto-delete-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically delete expired jobs and all related data based on admin settings';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $settings = AdminJobSetting::getSettings();

        // Check if auto-delete is enabled
        if (!$settings->auto_delete_enabled) {
            $this->info('Auto-delete is disabled. Skipping...');
            return 0;
        }

        // Calculate the expiration date based on settings
        $periodValue = $settings->auto_delete_period_value;
        $periodUnit = $settings->auto_delete_period_unit;

        $expirationDate = match($periodUnit) {
            'days' => now()->subDays($periodValue),
            'weeks' => now()->subWeeks($periodValue),
            'months' => now()->subMonths($periodValue),
            default => now()->subWeeks($periodValue),
        };

        $this->info("Deleting jobs created before: {$expirationDate->format('Y-m-d H:i:s')}");

        // Get expired jobs
        $expiredJobs = VendorJob::where('created_at', '<', $expirationDate)->get();

        if ($expiredJobs->isEmpty()) {
            $this->info('No expired jobs found.');
            return 0;
        }

        $deletedCount = 0;
        $deletedApplications = 0;
        $deletedFiles = 0;

        foreach ($expiredJobs as $job) {
            DB::transaction(function () use ($job, &$deletedCount, &$deletedApplications, &$deletedFiles) {
                // Get all applications for this job
                $applications = $job->applications;

                foreach ($applications as $application) {
                    // Delete application files
                    if ($application->application_files && is_array($application->application_files)) {
                        foreach ($application->application_files as $filePath) {
                            if ($filePath) {
                                // Handle both storage paths and full paths
                                $path = str_starts_with($filePath, '/storage/') 
                                    ? str_replace('/storage/', '', $filePath)
                                    : $filePath;
                                
                                if (Storage::exists($path)) {
                                    Storage::delete($path);
                                    $deletedFiles++;
                                }
                            }
                        }
                    }

                    // Delete resume if exists
                    if ($application->resume_path) {
                        $resumePath = str_starts_with($application->resume_path, '/storage/') 
                            ? str_replace('/storage/', '', $application->resume_path)
                            : $application->resume_path;
                        
                        if (Storage::exists($resumePath)) {
                            Storage::delete($resumePath);
                            $deletedFiles++;
                        }
                    }

                    $deletedApplications++;
                }

                // Delete related vendor notifications for this job
                // Notifications have data->job_id in JSON format
                VendorNotification::where('type', 'job_application')
                    ->where('data->job_id', $job->id)
                    ->delete();

                // Delete the job (this will cascade delete applications due to foreign key)
                $job->delete();
                $deletedCount++;
            });
        }

        $this->info("Successfully deleted:");
        $this->info("- {$deletedCount} jobs");
        $this->info("- {$deletedApplications} applications");
        $this->info("- {$deletedFiles} files");

        return 0;
    }
}
