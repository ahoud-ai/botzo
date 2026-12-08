<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An organization's listings (properties, products, courses) sent through the API, so the
        // assistant can suggest them. Public listing data only: no owner names or phone numbers.
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->string('external_id', 100);
            $table->string('title', 200);
            $table->string('category', 60)->nullable();
            $table->string('status', 20)->default('available');
            $table->decimal('price', 14, 2)->nullable();
            $table->string('currency', 8)->default('SAR');
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->text('description')->nullable();
            $table->json('details')->nullable();
            $table->text('search_text')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'external_id']);
            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_items');
    }
};
