<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('sender_name', 120);
            $table->string('sender_contact', 150);
            $table->string('subject', 180);
            $table->text('message');
            $table->boolean('privacy_consent')->default(false);
            $table->string('status', 20)->default('unread')->index();
            $table->foreignId('handled_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
