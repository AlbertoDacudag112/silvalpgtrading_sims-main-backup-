<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('cost_price', 10, 2)->nullable()->default(0)->after('gas_price');
            $table->decimal('profit_margin', 5, 2)->nullable()->default(0)->after('cost_price');
        });

        $now = now();
        foreach (DB::table('products')->select('id', 'gas_price')->get() as $product) {
            $sellingPrice = (float) $product->gas_price;
            $defaultMargin = 20.0;
            $costPrice = $sellingPrice > 0
                ? round($sellingPrice / (1 + ($defaultMargin / 100)), 2)
                : 0.0;

            DB::table('products')->where('id', $product->id)->update([
                'cost_price' => $costPrice,
                'profit_margin' => $defaultMargin,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['cost_price', 'profit_margin']);
        });
    }
};
