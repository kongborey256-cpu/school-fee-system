<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_fees', function (Blueprint $table) {
            $table->foreignId('fee_id')->nullable()->change();
        });

        Schema::table('student_fees', function (Blueprint $table) {
            $table->foreignId('fee_structure_id')->nullable()->constrained('fee_structures')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->unique(['student_id', 'fee_structure_id']);
        });
    }

    public function down(): void
    {
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'fee_structure_id']);
            $table->dropForeign(['fee_structure_id']);
            $table->dropColumn(['fee_structure_id', 'amount_minor', 'currency']);
        });

        Schema::table('student_fees', function (Blueprint $table) {
            $table->foreignId('fee_id')->nullable(false)->change();
        });
    }
};
