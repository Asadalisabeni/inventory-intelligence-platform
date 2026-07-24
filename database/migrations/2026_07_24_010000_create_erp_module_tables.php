<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 150);
                $table->text('address')->nullable();
                $table->boolean('is_default')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        $warehouseId = DB::table('warehouses')->where('code', 'MAIN')->value('id');
        if ($warehouseId === null) {
            $warehouseId = DB::table('warehouses')->insertGetId([
                'code' => 'MAIN',
                'name' => 'Main Warehouse',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasColumn('inventory_transactions', 'warehouse_id')) {
            Schema::table('inventory_transactions', function (Blueprint $table): void {
                $table->foreignId('warehouse_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('warehouses')
                    ->restrictOnDelete();
            });
        }
        DB::table('inventory_transactions')->whereNull('warehouse_id')->update(['warehouse_id' => $warehouseId]);

        if (! Schema::hasColumn('inventory_stocks', 'warehouse_id')) {
            Schema::table('inventory_stocks', function (Blueprint $table): void {
                // Keep a non-unique product index available for the existing
                // product foreign key before replacing the legacy unique index.
                $table->index('product_id', 'inventory_stocks_product_fk_index');
                $table->dropUnique(['product_id']);
                $table->foreignId('warehouse_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('warehouses')
                    ->restrictOnDelete();
            });
        }
        DB::table('inventory_stocks')->whereNull('warehouse_id')->update(['warehouse_id' => $warehouseId]);
        if (! Schema::hasIndex('inventory_stocks', ['product_id', 'warehouse_id'], 'unique')) {
            Schema::table('inventory_stocks', function (Blueprint $table): void {
                $table->unique(['product_id', 'warehouse_id']);
            });
        }

        Schema::create('inventory_transfers', function (Blueprint $table): void {
            $table->id();
            $table->string('transfer_number', 50)->unique();
            $table->dateTime('transfer_date');
            $table->foreignId('source_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('destination_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->string('unit', 20);
            $table->string('status', 20)->default('COMPLETED')->index();
            $table->text('notes');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table): void {
            $table->id();
            $table->string('opname_number', 50)->unique();
            $table->dateTime('opname_date');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('system_quantity', 15, 3);
            $table->decimal('physical_quantity', 15, 3);
            $table->decimal('difference', 15, 3);
            $table->string('unit', 20);
            $table->text('notes');
            $table->foreignId('inventory_transaction_id')
                ->nullable()
                ->constrained('inventory_transactions')
                ->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 50)->unique();
            $table->date('request_date');
            $table->date('needed_date')->nullable();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->string('unit', 20);
            $table->string('status', 20)->default('DRAFT')->index();
            $table->text('notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->foreignId('purchase_request_id')->nullable()->constrained('purchase_requests')->nullOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('received_quantity', 15, 3)->default(0);
            $table->string('unit', 20);
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->string('status', 20)->default('DRAFT')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('business_records', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 40)->index();
            $table->string('reference_number', 50)->unique();
            $table->string('title', 180);
            $table->string('party_name', 180)->nullable();
            $table->string('email', 180)->nullable();
            $table->string('phone', 50)->nullable();
            $table->date('record_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->string('status', 30)->default('ACTIVE')->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'record_date']);
        });

        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('type', 30)->index();
            $table->boolean('is_cash')->default(false)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('journal_number', 50)->unique();
            $table->date('journal_date')->index();
            $table->string('reference_type', 50)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->text('description');
            $table->string('status', 20)->default('POSTED')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->timestamps();
            $table->index(['account_id', 'journal_entry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('business_records');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('inventory_transfers');

        Schema::table('inventory_stocks', function (Blueprint $table): void {
            $table->dropUnique(['product_id', 'warehouse_id']);
            $table->dropConstrainedForeignId('warehouse_id');
            $table->unique('product_id');
        });
        Schema::table('inventory_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('warehouse_id');
        });

        Schema::dropIfExists('warehouses');
    }
};
