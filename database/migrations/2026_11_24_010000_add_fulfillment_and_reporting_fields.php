<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fulfillment_method', 20)->default('delivery')->index();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_category')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('product_category');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('fulfillment_method');
        });
    }
};
