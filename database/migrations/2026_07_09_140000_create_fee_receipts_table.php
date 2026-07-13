<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_number')->unique();
            $table->date('receipt_date');
            $table->decimal('amount_paid', 12, 2);
            $table->enum('payment_mode', ['cash', 'bank']);
            $table->string('payment_ledger');
            $table->text('remarks')->nullable();
            $table->timestamp('tally_synced_at')->nullable();
            $table->text('tally_sync_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_receipts');
    }
};
