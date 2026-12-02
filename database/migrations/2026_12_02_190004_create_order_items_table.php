<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->date('return_date')->index();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};