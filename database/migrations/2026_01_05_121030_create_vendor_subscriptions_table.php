<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vendor_subscriptions')) {
            Schema::create('vendor_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
                $table->foreignId('package_id')->constrained('vendor_packages')->onDelete('restrict');
                $table->enum('status', ['active', 'expired', 'cancelled', 'pending'])->default('pending');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->decimal('amount_paid', 15, 2)->default(0);
                $table->string('payment_method')->nullable();
                $table->string('transaction_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                
                $table->index('vendor_id');
                $table->index('package_id');
                $table->index('status');
            });
        } else {
            // Table exists, migrate from old structure to new structure
            Schema::table('vendor_subscriptions', function (Blueprint $table) {
                // Handle old subscription_plan_id column
                if (Schema::hasColumn('vendor_subscriptions', 'subscription_plan_id') && !Schema::hasColumn('vendor_subscriptions', 'package_id')) {
                    try {
                        $table->dropForeign(['subscription_plan_id']);
                    } catch (\Exception $e) {
                        // Foreign key might not exist
                    }
                    $table->dropColumn('subscription_plan_id');
                    $table->foreignId('package_id')->after('vendor_id')->constrained('vendor_packages')->onDelete('restrict');
                } elseif (!Schema::hasColumn('vendor_subscriptions', 'package_id')) {
                    $table->foreignId('package_id')->after('vendor_id')->constrained('vendor_packages')->onDelete('restrict');
                }
                
                // Handle old start_date/end_date columns - migrate to starts_at/expires_at
                if (Schema::hasColumn('vendor_subscriptions', 'start_date')) {
                    if (!Schema::hasColumn('vendor_subscriptions', 'starts_at')) {
                        $table->timestamp('starts_at')->nullable()->after('status');
                    }
                } elseif (!Schema::hasColumn('vendor_subscriptions', 'starts_at')) {
                    $table->timestamp('starts_at')->nullable()->after('status');
                }
                
                if (Schema::hasColumn('vendor_subscriptions', 'end_date')) {
                    if (!Schema::hasColumn('vendor_subscriptions', 'expires_at')) {
                        $table->timestamp('expires_at')->nullable()->after('starts_at');
                    }
                } elseif (!Schema::hasColumn('vendor_subscriptions', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable()->after('starts_at');
                }
                
                // Migrate data after columns are created
                if (Schema::hasColumn('vendor_subscriptions', 'start_date') && Schema::hasColumn('vendor_subscriptions', 'starts_at')) {
                    \DB::statement('UPDATE vendor_subscriptions SET starts_at = start_date WHERE start_date IS NOT NULL');
                }
                
                if (Schema::hasColumn('vendor_subscriptions', 'end_date') && Schema::hasColumn('vendor_subscriptions', 'expires_at')) {
                    \DB::statement('UPDATE vendor_subscriptions SET expires_at = end_date WHERE end_date IS NOT NULL');
                }
                
                // Drop old columns after data migration
                if (Schema::hasColumn('vendor_subscriptions', 'start_date')) {
                    $table->dropColumn('start_date');
                }
                
                if (Schema::hasColumn('vendor_subscriptions', 'end_date')) {
                    $table->dropColumn('end_date');
                }
                
                // Drop old columns that are no longer needed
                if (Schema::hasColumn('vendor_subscriptions', 'next_billing_date')) {
                    $table->dropColumn('next_billing_date');
                }
                if (Schema::hasColumn('vendor_subscriptions', 'auto_renew')) {
                    $table->dropColumn('auto_renew');
                }
                if (Schema::hasColumn('vendor_subscriptions', 'cancellation_reason')) {
                    $table->dropColumn('cancellation_reason');
                }
                if (Schema::hasColumn('vendor_subscriptions', 'payment_reference')) {
                    $table->dropColumn('payment_reference');
                }
                
                // Add new columns if they don't exist
                if (!Schema::hasColumn('vendor_subscriptions', 'transaction_id')) {
                    $table->string('transaction_id')->nullable()->after('payment_method');
                }
                if (!Schema::hasColumn('vendor_subscriptions', 'notes')) {
                    $table->text('notes')->nullable()->after('transaction_id');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_subscriptions');
    }
};
