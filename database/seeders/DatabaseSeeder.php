<?php

namespace Database\Seeders;

use App\Models\Analysis;
use App\Models\Patient;
use App\Models\Result;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@lab.com'],
            ['name' => 'Admin Lab', 'password' => Hash::make('password')]
        );

        $analyses = [
            ['name' => 'Full Blood Count', 'code' => 'FBC', 'category' => 'Hematology', 'unit' => 'cells/uL', 'normal_range' => '4.5-11.0', 'price' => 500, 'tube_color' => 'EDTA (Purple)'],
            ['name' => 'Hemoglobin', 'code' => 'HGB', 'category' => 'Hematology', 'unit' => 'g/dL', 'normal_range' => '12.0-17.5', 'price' => 300, 'tube_color' => 'EDTA (Purple)'],
            ['name' => 'Glucose (Fasting)', 'code' => 'GLU', 'category' => 'Biochemistry', 'unit' => 'mg/dL', 'normal_range' => '70-100', 'price' => 250, 'tube_color' => 'SST (Gold)'],
            ['name' => 'Creatinine', 'code' => 'CREAT', 'category' => 'Biochemistry', 'unit' => 'mg/dL', 'normal_range' => '0.6-1.2', 'price' => 280, 'tube_color' => 'SST (Gold)'],
            ['name' => 'ALT (SGPT)', 'code' => 'ALT', 'category' => 'Liver Function', 'unit' => 'UI/L', 'normal_range' => '7-56', 'price' => 350, 'tube_color' => 'SST (Gold)'],
            ['name' => 'TSH (Thyroid)', 'code' => 'TSH', 'category' => 'Hormones', 'unit' => 'uIU/mL', 'normal_range' => '0.4-4.0', 'price' => 800, 'tube_color' => 'SST (Gold)'],
            ['name' => 'CRP', 'code' => 'CRP', 'category' => 'Immunology', 'unit' => 'mg/L', 'normal_range' => '< 5', 'price' => 600, 'tube_color' => 'SST (Gold)'],
            ['name' => 'Urine Analysis', 'code' => 'UA', 'category' => 'Urinology', 'unit' => '-', 'normal_range' => 'Normal', 'price' => 200, 'tube_color' => 'Urine Cup'],
        ];

        foreach ($analyses as $data) {
            Analysis::firstOrCreate(['code' => $data['code']], array_merge($data, ['is_active' => true]));
        }

        $patients = [
            ['first_name' => 'Ahmed', 'last_name' => 'Benali', 'gender' => 'male', 'date_of_birth' => '1985-03-15', 'phone' => '+213 555 100 001', 'email' => 'ahmed.benali@example.com', 'national_id' => '85031500001'],
            ['first_name' => 'Fatima', 'last_name' => 'Zohra', 'gender' => 'female', 'date_of_birth' => '1990-07-22', 'phone' => '+213 555 100 002', 'email' => 'fatima.zohra@example.com', 'national_id' => '90072200002'],
            ['first_name' => 'Mohamed', 'last_name' => 'Khelil', 'gender' => 'male', 'date_of_birth' => '1978-11-30', 'phone' => '+213 555 100 003', 'email' => 'mohamed.khelil@example.com', 'national_id' => '78113000003'],
            ['first_name' => 'Sara', 'last_name' => 'Mansouri', 'gender' => 'female', 'date_of_birth' => '1995-05-10', 'phone' => '+213 555 100 004', 'email' => 'sara.mansouri@example.com', 'national_id' => '95051000004'],
            ['first_name' => 'Karim', 'last_name' => 'Aissaoui', 'gender' => 'male', 'date_of_birth' => '1982-09-18', 'phone' => '+213 555 100 005', 'national_id' => '82091800005'],
        ];

        foreach ($patients as $data) {
            Patient::firstOrCreate(['national_id' => $data['national_id']], $data);
        }

        $allPatients = Patient::all();
        $allAnalyses = Analysis::all();
        $statuses = ['pending', 'completed', 'validated'];

        foreach ($allPatients as $patient) {
            $selected = $allAnalyses->random(min(3, $allAnalyses->count()));
            foreach ($selected as $analysis) {
                Result::create([
                    'patient_id'  => $patient->id,
                    'analysis_id' => $analysis->id,
                    'user_id'     => $admin->id,
                    'value'       => rand(50, 150) / 10,
                    'status'      => $statuses[array_rand($statuses)],
                    'is_abnormal' => rand(0, 4) === 0,
                    'sample_date' => now()->subDays(rand(0, 30)),
                    'comment'     => null,
                ]);
            }
        }
    }
}

