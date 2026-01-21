<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VendorJob;
use App\Models\Vendor;
use Carbon\Carbon;

class VendorJobSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $vendors = Vendor::all();
        
        if ($vendors->isEmpty()) {
            $this->command->warn('No vendors found. Run VendorSeeder first.');
            return;
        }

        // Jobs for Tech Haven Store
        $techVendor = $vendors->first();
        
        if ($techVendor) {
            $jobs = [
                [
                    'title' => 'Senior Full Stack Developer',
                    'department' => 'Technology',
                    'description' => "We are looking for an experienced Full Stack Developer to join our technology team. You will work on building and maintaining our e-commerce platform.\n\nRequirements:\n- 5+ years of experience in web development\n- Proficiency in Laravel, Vue.js, and MySQL\n- Experience with RESTful APIs and microservices\n- Strong problem-solving skills\n- Experience with cloud platforms (AWS/Azure)\n\nResponsibilities:\n- Develop and maintain web applications\n- Write clean, maintainable code\n- Collaborate with cross-functional teams\n- Optimize application performance\n- Mentor junior developers",
                    'location' => 'Lagos, Nigeria',
                    'salary_type' => 'fixed',
                    'salary_amount' => 500000,
                    'status' => 'open',
                    'approval_status' => 'approved',
                    'required_file_types' => json_encode(['cv', 'cover_letter', 'portfolio']),
                ],
                [
                    'title' => 'Digital Marketing Specialist',
                    'department' => 'Marketing',
                    'description' => "Join our marketing team to drive online sales and brand awareness through digital marketing strategies.\n\nRequirements:\n- 3+ years experience in digital marketing\n- Proficiency in Google Analytics and SEO\n- Experience with social media advertising\n- Strong analytical skills\n- Excellent communication skills\n\nResponsibilities:\n- Develop and execute marketing campaigns\n- Manage social media accounts\n- Analyze campaign performance\n- Optimize conversion rates\n- Create engaging content",
                    'location' => 'Lagos, Nigeria',
                    'salary_type' => 'range',
                    'salary_min' => 200000,
                    'salary_max' => 300000,
                    'status' => 'open',
                    'approval_status' => 'approved',
                    'required_file_types' => json_encode(['cv', 'cover_letter']),
                ],
            ];

            foreach ($jobs as $jobData) {
                VendorJob::create(array_merge($jobData, [
                    'vendor_id' => $techVendor->user_id,
                ]));
            }

            $this->command->info('✓ Created 2 jobs for Tech Haven Store');
        }

        // Jobs for Fresh Organic Market
        if ($vendors->count() >= 2) {
            $ecoVendor = $vendors->skip(1)->first();
            
            $jobs = [
                [
                    'title' => 'Store Manager',
                    'department' => 'Operations',
                    'description' => "Seeking an experienced Store Manager to oversee daily operations of our organic market.\n\nRequirements:\n- 4+ years retail management experience\n- Knowledge of organic products\n- Strong leadership skills\n- Inventory management experience\n- Customer service excellence\n\nResponsibilities:\n- Manage store operations\n- Supervise staff members\n- Ensure product quality\n- Handle customer inquiries\n- Monitor inventory levels",
                    'location' => 'Abuja, Nigeria',
                    'salary_type' => 'fixed',
                    'salary_amount' => 250000,
                    'status' => 'open',
                    'approval_status' => 'approved',
                    'required_file_types' => json_encode(['cv', 'cover_letter']),
                ],
                [
                    'title' => 'Delivery Driver',
                    'department' => 'Logistics',
                    'description' => "We need reliable delivery drivers to ensure timely delivery of fresh products to our customers.\n\nRequirements:\n- Valid driver's license\n- 2+ years driving experience\n- Knowledge of Lagos routes\n- Good communication skills\n- Reliable and punctual\n\nResponsibilities:\n- Deliver products to customers\n- Maintain delivery schedule\n- Ensure product safety during transit\n- Collect payments when required\n- Maintain vehicle cleanliness",
                    'location' => 'Lagos, Nigeria',
                    'salary_type' => 'fixed',
                    'salary_amount' => 80000,
                    'status' => 'open',
                    'approval_status' => 'approved',
                    'required_file_types' => json_encode(['cv']),
                ],
            ];

            foreach ($jobs as $jobData) {
                VendorJob::create(array_merge($jobData, [
                    'vendor_id' => $ecoVendor->user_id,
                ]));
            }

            $this->command->info('✓ Created 2 jobs for Fresh Organic Market');
        }

        // Jobs for Fashion Hub
        if ($vendors->count() >= 3) {
            $fashionVendor = $vendors->skip(2)->first();
            
            $jobs = [
                [
                    'title' => 'Fashion Sales Associate',
                    'department' => 'Sales',
                    'description' => "Looking for passionate sales associates to help customers find their perfect style.\n\nRequirements:\n- Passion for fashion and trends\n- 1+ year retail experience\n- Excellent customer service skills\n- Fashion styling knowledge\n- Team player attitude\n\nResponsibilities:\n- Assist customers with product selection\n- Provide styling advice\n- Process sales transactions\n- Maintain store presentation\n- Meet sales targets",
                    'location' => 'Lagos, Nigeria',
                    'salary_type' => 'fixed',
                    'salary_amount' => 60000,
                    'status' => 'open',
                    'approval_status' => 'approved',
                    'required_file_types' => json_encode(['cv']),
                ],
            ];

            foreach ($jobs as $jobData) {
                VendorJob::create(array_merge($jobData, [
                    'vendor_id' => $fashionVendor->user_id,
                ]));
            }

            $this->command->info('✓ Created 1 job for Trendy Fashion Hub');
        }

        $totalJobs = VendorJob::count();
        $this->command->info('');
        $this->command->info("Total jobs created: {$totalJobs}");
    }
}

