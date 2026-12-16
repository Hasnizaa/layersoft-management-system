<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    /**
     * Seed default leave types.
     */
    public function run(): void
    {
        $types = [
            [
                'code' => 'AL',
                'name' => 'Cuti Tahunan',
                'requires_attachment' => false,
            ],
            [
                'code' => 'MC',
                'name' => 'Cuti Sakit',
                'requires_attachment' => true,
            ],
        ];

        foreach ($types as $type) {
            LeaveType::updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'requires_attachment' => $type['requires_attachment'],
                ]
            );
        }
    }
}
