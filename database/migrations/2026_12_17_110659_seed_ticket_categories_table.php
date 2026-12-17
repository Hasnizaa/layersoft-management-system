<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ticket_categories') && DB::table('ticket_categories')->count() === 0) {
            DB::table('ticket_categories')->insert([
                ['name_en' => 'Technical Support', 'name_ms' => 'Sokongan Teknikal', 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['name_en' => 'Product/Service Inquiry', 'name_ms' => 'Pertanyaan Produk/Perkhidmatan', 'is_active' => true, 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now()],
                ['name_en' => 'Billing/Finance', 'name_ms' => 'Bil/Kewangan', 'is_active' => true, 'sort_order' => 3, 'created_at' => now(), 'updated_at' => now()],
                ['name_en' => 'Feature Request', 'name_ms' => 'Permintaan Ciri', 'is_active' => true, 'sort_order' => 4, 'created_at' => now(), 'updated_at' => now()],
                ['name_en' => 'Other', 'name_ms' => 'Lain-lain', 'is_active' => true, 'sort_order' => 5, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }

    public function down(): void
    {
        DB::table('ticket_categories')->whereIn('name_en', [
            'Technical Support', 'Product/Service Inquiry', 'Billing/Finance', 'Feature Request', 'Other',
        ])->delete();
    }
};
