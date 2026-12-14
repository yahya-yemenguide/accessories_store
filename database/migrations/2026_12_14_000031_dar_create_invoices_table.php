<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('order_id');
            $table->string('invoice_number', 80);
            $table->string('invoice_type', 30);
            $table->foreignId('related_invoice_id')->nullable();
            $table->foreignId('return_request_id')->nullable();
            $table->string('currency_code', 3);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('discount_total', 18, 2)->default(0);
            $table->decimal('delivery_fee', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2);
            $table->json('snapshot_data');
            $table->string('pdf_path', 500)->nullable();
            $table->foreignId('issued_by')->nullable();
            $table->dateTime('issued_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['invoice_number'], 'unique_invoices_9f0730079d');
            $table->index(['order_id', 'issued_at'], 'index_invoices_430261f543');
            $table->foreign('order_id', 'fk_invoices_7a44e7ac18')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('related_invoice_id', 'fk_invoices_f2654dd5d0')->references('id')->on('invoices')->restrictOnDelete();
            $table->foreign('return_request_id', 'fk_invoices_e28ea99106')->references('id')->on('return_requests')->restrictOnDelete();
            $table->foreign('issued_by', 'fk_invoices_86859f581b')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
