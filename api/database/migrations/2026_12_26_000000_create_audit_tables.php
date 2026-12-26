<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('url', 2048);
            $t->string('type')->default('website');
            $t->string('verification_token', 64);
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });
        Schema::create('scans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->string('scanner');
            $t->string('status')->default('queued');
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('findings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('scan_id')->constrained()->cascadeOnDelete();
            $t->text('what_happened');
            $t->enum('severity', ['low', 'medium', 'high', 'critical']);
            $t->text('what_to_do');
            $t->text('evidence');
            $t->timestamps();
        });
        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->cascadeOnDelete();
            $t->string('channel')->default('email');
            $t->string('status')->default('pending');
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });
        Schema::create('script_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->text('page_url');
            $t->text('script_url');
            $t->char('content_hash', 64)->nullable();
            $t->boolean('approved')->default(false);
            $t->timestamp('first_seen_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['script_snapshots', 'alerts', 'findings', 'scans', 'sites'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
