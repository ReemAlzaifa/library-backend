<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['preparing', 'sent', 'received', 'returned'])->default('preparing')->change();
        });
    }

    public function down(): void
    {
        // ملاحظة: بيفشل لو في طلبات فعلية بحالة returned
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['preparing', 'sent', 'received'])->default('preparing')->change();
        });
    }
};
