<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hie_variables', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('test_runs', function (Blueprint $table) {
            $table->id();
            $table->string('endpoint_key')->index();
            $table->string('area_key')->nullable()->index();
            $table->string('name');
            $table->string('method', 10);
            $table->text('url');
            $table->unsignedSmallInteger('status')->nullable();
            $table->boolean('ok')->default(false);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->json('request')->nullable();
            $table->json('response_headers')->nullable();
            $table->longText('response_body')->nullable();
            $table->text('error')->nullable();
            $table->json('captured')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_runs');
        Schema::dropIfExists('hie_variables');
    }
};
