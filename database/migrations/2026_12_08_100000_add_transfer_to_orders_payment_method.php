<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_method', ['cash', 'card', 'transfer'])->change();
        });
    }

    public function down(): void
    {
        // ملاحظة: بيفشل لو في طلبات فعلية بطريقة transfer
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_method', ['cash', 'card'])->change();
        });
    }
};