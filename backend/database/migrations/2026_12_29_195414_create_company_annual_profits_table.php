<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_annual_profits', function (Blueprint $table): void {
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('net_profit_rub', 24, 2);
            $table->text('source_url');
            $table->timestampsTz();
            $table->primary(['company_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_annual_profits');
    }
};
