<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Table jr_users
        Schema::create('jr_users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('password_hash'); // ou password
            $table->enum('role', ['agent', 'super_admin'])->default('agent');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
            $table->index(['is_active', 'role']);
        });

        // 2. Table jr_clients
        Schema::create('jr_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('phone', 40)->unique();
            $table->string('organization', 160)->nullable();
            $table->string('email', 190)->nullable();
            $table->timestamps();
            $table->index('name');
        });

        // 3. Table jr_ticket_counters
        Schema::create('jr_ticket_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('ticket_year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        // 4. Table jr_complaints
        Schema::create('jr_complaints', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 24)->unique();
            $table->foreignId('client_id')->constrained('jr_clients');
            $table->foreignId('created_by')->constrained('jr_users');
            $table->foreignId('assigned_to')->nullable()->constrained('jr_users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->enum('category', ['Technique', 'Facturation', 'Qualité de service', 'Livraison', 'Autre'])->default('Autre');
            $table->enum('priority', ['Basse', 'Moyenne', 'Haute', 'Critique'])->default('Moyenne');
            $table->enum('status', ['En attente', 'En cours de traitement', 'Escaladée', 'Résolue', 'Fermée / Rejetée'])->default('En attente');
            $table->text('closed_reason')->nullable();
            $table->dateTime('first_response_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['priority', 'status']);
            $table->index(['assigned_to', 'status']);
        });

        // 5. Table jr_complaint_notes
        Schema::create('jr_complaint_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('jr_complaints')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('jr_users');
            $table->text('note');
            $table->timestamps();
            $table->index(['complaint_id', 'created_at']);
        });

        // 6. Table jr_audit_log
        Schema::create('jr_audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->nullable()->constrained('jr_complaints')->nullOnDelete();
            $table->foreignId('user_id')->constrained('jr_users');
            $table->string('action', 80);
            $table->text('details')->nullable();
            $table->timestamps();
            $table->index(['complaint_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jr_audit_log');
        Schema::dropIfExists('jr_complaint_notes');
        Schema::dropIfExists('jr_complaints');
        Schema::dropIfExists('jr_ticket_counters');
        Schema::dropIfExists('jr_clients');
        Schema::dropIfExists('jr_users');
    }
};
