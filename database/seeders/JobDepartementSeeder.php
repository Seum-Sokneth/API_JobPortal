<?php

namespace Database\Seeders;

use App\Models\JobDepartement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobDepartementSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'Information Technology (IT)',
            'Software Development',
            'Web Development',
            'Mobile Application Development',
            'Cybersecurity',
            'Networking & Infrastructure',
            'Data Science & Analytics',
            'Artificial Intelligence (AI)',
            'Engineering',
            'Accounting & Finance',
            'Banking & Financial Services',
            'Human Resources (HR)',
            'Administration',
            'Marketing',
            'Digital Marketing',
            'Sales',
            'Business Development',
            'Customer Service',
            'Customer Support',
            'Business Management',
            'Project Management',
            'Operations',
            'Logistics & Supply Chain',
            'Procurement',
            'Healthcare & Medical',
            'Pharmaceutical',
            'Education & Training',
            'Hospitality & Tourism',
            'Hotel Management',
            'Food & Beverage',
            'Construction',
            'Architecture & Design',
            'Mechanical Engineering',
            'Electrical Engineering',
            'Civil Engineering',
            'Manufacturing & Production',
            'Quality Assurance (QA)',
            'Legal & Compliance',
            'Research & Development',
            'Media & Communications',
            'Graphic Design',
            'UI/UX Design',
            'Content Writing',
            'Real Estate',
            'Retail & E-commerce',
            'Transportation',
            'Security & Safety',
            'Government & Public Administration',
            'Agriculture & Farming',
            'Telecommunications',
            'Insurance',
            'Audit & Taxation',
            'Business Analysis',
            'Environmental & Sustainability',
            'Social Services & Nonprofit',
            'Sports & Fitness',
            'Energy & Utilities',
            'Maintenance & Repair',
            'Events & Entertainment',
            'General Labor',
        ];

        foreach ($departments as $name) {
            JobDepartement::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }
    }
}
