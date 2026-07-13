<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tally_sync_histories', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 16);
            $table->string('operation');
            $table->nullableMorphs('entity');
            $table->string('company_name')->nullable();
            $table->string('tally_url')->nullable();
            $table->longText('request_xml')->nullable();
            $table->longText('response_raw')->nullable();
            $table->string('status')->nullable();
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('altered_count')->default(0);
            $table->unsignedInteger('errors_count')->default(0);
            $table->boolean('success')->default(false);
            $table->text('error_message')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['direction', 'operation']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tally_sync_histories');
    }
};
