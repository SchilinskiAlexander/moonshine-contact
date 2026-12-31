<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 20)->default('new')->index();
            $table->string('name');
            $table->string('email');
            $table->string('subject')->nullable();
            $table->string('order_number', 50)->nullable();
            $table->text('message');
            $table->string('spam_reason', 50)->nullable();
            $table->string('ip_anonymized', 64)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('locale', 10)->nullable();
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->timestamp('mailed_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_submissions');
    }
};
