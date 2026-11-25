<?php

use App\Enums\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->string('pixelforge_id')->nullable()->unique();
            $table->string('status')->default(Status::PENDING->value);
            $table->string('size');
            $table->string('quality');
            $table->text('prompt');
            $table->json('reference_images')->nullable();
            $table->text('image_url')->nullable();
            $table->json('usage')->nullable();
            $table->json('rates')->nullable();
            $table->json('error')->nullable();
            $table->string('error_message')->nullable();
            $table->string('error_code')->nullable();

            $table->unsignedBigInteger('estimated_min_price_nano')->nullable();
            $table->unsignedBigInteger('estimated_max_price_nano')->nullable();
            $table->unsignedBigInteger('price_nano')->nullable();
            $table->unsignedBigInteger('user_price_nano')->nullable();

            $table->timestamp('image_url_expires_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['completed_at']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
