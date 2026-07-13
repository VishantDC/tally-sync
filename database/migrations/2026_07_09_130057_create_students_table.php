<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('admission_no')->unique();
            $table->string('mobile', 15);
            $table->string('parent_name');
            $table->text('address');
            $table->string('course');
            $table->string('batch');
            $table->decimal('total_fees', 12, 2)->default(0);
            $table->date('admission_date');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
