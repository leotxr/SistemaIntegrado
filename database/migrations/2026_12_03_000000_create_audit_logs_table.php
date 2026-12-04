<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('core_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 100);
            $table->string('action', 100);
            $table->string('subject_type', 150);
            $table->string('subject_id', 100);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->dateTime('occurred_at');

            $table->index(['subject_type', 'subject_id', 'occurred_at']);
            $table->index(['actor_id', 'occurred_at']);
            $table->index(['category', 'occurred_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('core_audit_logs');
    }
};
