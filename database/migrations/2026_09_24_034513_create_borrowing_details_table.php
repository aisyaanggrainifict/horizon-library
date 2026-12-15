<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrowing_details', function (Blueprint $table) {
            $table->id('id_detail');

            $table->foreignId('id_borrowing')
                ->constrained('borrowings', 'id_borrowing')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('id_book')
                ->constrained('books', 'id_book')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowing_details');
    }
};