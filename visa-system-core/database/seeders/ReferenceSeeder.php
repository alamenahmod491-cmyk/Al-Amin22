<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use App\Models\VisaCategory;
use Illuminate\Database\Seeder;

/** Structural lookups only. No universities, countries' rules or requirements are invented here. */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['student', 'Student Visa'], ['visit', 'Visit Visa'], ['business', 'Business Visa']] as [$code, $name]) {
            VisaCategory::updateOrCreate(['code' => $code], ['name' => $name]);
        }
        $types = [
            ['passport', 'Passport', 'identity', true], ['transcript', 'Academic Transcript', 'education', false],
            ['certificate', 'Educational Certificate', 'education', false], ['english_certificate', 'English Test Certificate', 'language', true],
            ['bank_statement', 'Bank Statement', 'financial', false], ['sponsor_documents', 'Sponsor Documents', 'financial', false],
            ['employment_letter', 'Employment Document', 'employment', false], ['business_documents', 'Business Documents', 'employment', false],
            ['invitation_letter', 'Invitation Letter', 'travel', false], ['travel_itinerary', 'Travel Itinerary', 'travel', false],
            ['accommodation', 'Accommodation Proof', 'travel', false], ['other', 'Other Supporting Document', 'other', false],
        ];
        foreach ($types as [$code, $name, $cat, $exp]) {
            DocumentType::updateOrCreate(['code' => $code], ['name' => $name, 'category' => $cat, 'requires_expiry' => $exp]);
        }
    }
}
