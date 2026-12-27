<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            // In the smallest unit of the currency: 4500 is 45.00 USD.
            $table->unsignedInteger('price')->nullable()->after('isPremium');
            $table->string('currency', 3)->default('usd')->after('price');
        });

        // Until now every paid class cost the 4500 that was written in the code.
        DB::table('classes')->where('isPremium', true)->update(['price' => 4500]);

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // A payment stays on record when the student deletes the account.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->restrictOnDelete();
            $table->string('status')->default('pending');
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->string('stripe_session_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['classe_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn(['price', 'currency']);
        });
    }
};
