<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('base_url');
            $table->boolean('active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('inn', 12)->nullable()->unique();
            $table->string('sector')->nullable();
            $table->timestampsTz();
        });

        Schema::create('instruments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('isin', 12)->nullable()->unique();
            $table->string('kind', 32);
            $table->timestampsTz();
            $table->index('company_id');
        });

        Schema::create('instrument_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->restrictOnDelete();
            $table->string('exchange', 16);
            $table->string('board', 16);
            $table->string('ticker', 36);
            $table->string('currency', 3);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->timestampsTz();
            $table->unique(['exchange', 'board', 'ticker', 'valid_from'], 'listings_venue_ticker_start_unique');
            $table->index(['instrument_id', 'valid_from']);
        });

        Schema::create('import_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->string('dataset', 40);
            $table->jsonb('scope');
            $table->string('status', 20);
            $table->timestampTz('started_at')->useCurrent();
            $table->timestampTz('finished_at')->nullable();
            $table->jsonb('counts')->nullable();
            $table->text('error')->nullable();
            $table->unique(['id', 'source_id'], 'import_runs_id_source_unique');
            $table->index(['source_id', 'dataset', 'started_at']);
        });

        Schema::create('source_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->foreignId('import_run_id');
            $table->string('dataset', 40);
            $table->string('external_key', 255);
            $table->text('source_url')->nullable();
            $table->timestampTz('fetched_at')->useCurrent();
            $table->char('payload_hash', 64);
            $table->jsonb('raw_payload');
            $table->foreign(['import_run_id', 'source_id'], 'source_records_run_source_fk')
                ->references(['id', 'source_id'])->on('import_runs')->restrictOnDelete();
            $table->unique(['source_id', 'dataset', 'external_key', 'payload_hash'], 'source_records_version_unique');
            $table->unique(['id', 'source_id'], 'source_records_id_source_unique');
            $table->index('import_run_id');
        });

        Schema::create('prices_daily', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('instrument_listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_record_id');
            $table->date('trade_date');
            $table->decimal('open', 20, 8);
            $table->decimal('high', 20, 8);
            $table->decimal('low', 20, 8);
            $table->decimal('close', 20, 8);
            $table->decimal('volume', 24, 0)->nullable();
            $table->timestampsTz();
            $table->foreign(['source_record_id', 'source_id'], 'prices_daily_record_source_fk')
                ->references(['id', 'source_id'])->on('source_records')->restrictOnDelete();
            $table->unique(['instrument_listing_id', 'trade_date', 'source_id'], 'prices_daily_listing_date_source_unique');
        });

        Schema::create('dividends', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_record_id');
            $table->string('external_key', 255);
            $table->string('period', 32)->nullable();
            $table->decimal('amount', 20, 8);
            $table->string('currency', 3);
            $table->string('status', 24);
            $table->timestampTz('announced_at')->nullable();
            $table->date('record_date')->nullable();
            $table->date('last_buy_date')->nullable();
            $table->date('ex_date')->nullable();
            $table->date('payment_date')->nullable();
            $table->timestampsTz();
            $table->foreign(['source_record_id', 'source_id'], 'dividends_record_source_fk')
                ->references(['id', 'source_id'])->on('source_records')->restrictOnDelete();
            $table->unique(['source_id', 'external_key'], 'dividends_source_key_unique');
            $table->index(['instrument_id', 'record_date']);
        });

        Schema::create('change_history', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 40);
            $table->unsignedBigInteger('entity_id');
            $table->foreignId('source_record_id')->constrained()->restrictOnDelete();
            $table->timestampTz('changed_at')->useCurrent();
            $table->jsonb('old_value');
            $table->jsonb('new_value');
            $table->index(['entity_type', 'entity_id', 'changed_at'], 'change_history_entity_date_index');
        });

        DB::statement('CREATE UNIQUE INDEX listings_current_ticker_unique ON instrument_listings (exchange, board, ticker) WHERE valid_to IS NULL');

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE instrument_listings ADD CONSTRAINT listings_valid_period CHECK (valid_to IS NULL OR valid_to >= valid_from)');
            DB::statement("ALTER TABLE import_runs ADD CONSTRAINT import_runs_valid_status CHECK (status IN ('running', 'succeeded', 'partial', 'failed'))");
            DB::statement('ALTER TABLE import_runs ADD CONSTRAINT import_runs_valid_times CHECK (finished_at IS NULL OR finished_at >= started_at)');
            DB::statement('ALTER TABLE prices_daily ADD CONSTRAINT prices_daily_valid_candle CHECK (low > 0 AND low <= open AND low <= close AND high >= open AND high >= close AND (volume IS NULL OR volume >= 0))');
            DB::statement('ALTER TABLE dividends ADD CONSTRAINT dividends_nonnegative_amount CHECK (amount >= 0)');
        }
    }

    public function down(): void
    {
        foreach ([
            'change_history',
            'dividends',
            'prices_daily',
            'source_records',
            'import_runs',
            'instrument_listings',
            'instruments',
            'companies',
            'sources',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
