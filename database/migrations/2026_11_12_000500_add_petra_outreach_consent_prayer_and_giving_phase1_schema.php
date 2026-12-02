<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audit_logs') && DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE audit_logs ALTER COLUMN event TYPE VARCHAR(120)');
        }

        if (! Schema::hasTable('outreach_sessions')) {
            Schema::create('outreach_sessions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->date('outreach_date')->index();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('location', 180)->nullable();
                $table->unsignedInteger('contact_target')->nullable();
                $table->unsignedInteger('volunteer_target')->nullable();
                $table->string('status', 32)->default('Active')->index();
                $table->boolean('is_default_public')->default(false)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('outreach_contacts')) {
            Schema::create('outreach_contacts', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('full_name', 180)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('normalized_phone', 40)->nullable()->index();
                $table->string('email', 190)->nullable();
                $table->string('normalized_email', 190)->nullable()->index();
                $table->string('area', 120)->nullable()->index();
                $table->string('landmark', 190)->nullable();
                $table->string('preferred_contact_method', 40)->nullable();
                $table->text('support_needs')->nullable();
                $table->boolean('follow_up_consent')->default(false);
                $table->boolean('promotional_consent')->default(false)->index();
                $table->boolean('pastoral_contact_consent')->default(false);
                $table->boolean('do_not_contact')->default(false)->index();
                $table->string('source', 40)->default('public_link')->index();
                $table->string('status', 40)->default('New')->index();
                $table->boolean('possible_match_flag')->default(false)->index();
                $table->uuid('possible_match_contact_id')->nullable();
                $table->uuid('possible_match_member_id')->nullable();
                $table->foreignUuid('linked_member_id')->nullable()->constrained('members')->nullOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('next_follow_up_at')->nullable()->index();
                $table->timestamp('last_contacted_at')->nullable();
                $table->timestamp('converted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('outreach_encounters')) {
            Schema::create('outreach_encounters', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('outreach_contact_id')->constrained('outreach_contacts')->cascadeOnDelete();
                $table->foreignUuid('outreach_session_id')->nullable()->constrained('outreach_sessions')->nullOnDelete();
                $table->string('location', 180)->nullable();
                $table->string('landmark', 190)->nullable();
                $table->foreignId('captured_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->boolean('follow_up_required')->default(false);
                $table->boolean('prayer_requested')->default(false);
                $table->timestamp('encountered_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('outreach_follow_ups')) {
            Schema::create('outreach_follow_ups', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('outreach_contact_id')->constrained('outreach_contacts')->cascadeOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('due_at')->nullable()->index();
                $table->timestamp('next_follow_up_at')->nullable();
                $table->timestamp('last_contacted_at')->nullable();
                $table->string('follow_up_method', 40)->nullable();
                $table->string('outcome', 64)->nullable();
                $table->string('status', 32)->default('Pending')->index();
                $table->text('notes')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('consent_records')) {
            Schema::create('consent_records', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('outreach_contact_id')->nullable()->constrained('outreach_contacts')->cascadeOnDelete();
                $table->foreignUuid('member_id')->nullable()->constrained('members')->cascadeOnDelete();
                $table->string('purpose', 64)->index();
                $table->boolean('granted');
                $table->string('notice_version', 40)->default('v2-petra');
                $table->string('source', 64)->default('public_outreach_form');
                $table->timestamp('captured_at');
                $table->timestamp('withdrawn_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('prayer_requests')) {
            Schema::create('prayer_requests', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('outreach_contact_id')->nullable()->constrained('outreach_contacts')->nullOnDelete();
                $table->foreignUuid('member_id')->nullable()->constrained('members')->nullOnDelete();
                $table->text('request_text');
                $table->string('status', 32)->default('Open')->index();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('restricted')->default(true);
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('external_donors')) {
            Schema::create('external_donors', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('full_name', 180);
                $table->string('email', 190)->nullable();
                $table->string('phone', 40)->nullable();
                $table->boolean('consent_granted')->default(false);
                $table->foreignUuid('linked_member_id')->nullable()->constrained('members')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('donations', function (Blueprint $table) {
            if (! Schema::hasColumn('donations', 'donor_type')) {
                $table->string('donor_type', 32)->default('member')->index()->after('member_id');
            }
            if (! Schema::hasColumn('donations', 'external_donor_id')) {
                $table->foreignUuid('external_donor_id')->nullable()->after('donor_type')->constrained('external_donors')->nullOnDelete();
            }
            if (! Schema::hasColumn('donations', 'entry_source')) {
                $table->string('entry_source', 32)->default('staff_recorded')->index()->after('status');
            }
            if (! Schema::hasColumn('donations', 'self_reported_at')) {
                $table->timestamp('self_reported_at')->nullable()->after('entry_source');
            }
            if (! Schema::hasColumn('donations', 'reconciliation_notes')) {
                $table->text('reconciliation_notes')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('donations', 'bank_match_reference')) {
                $table->string('bank_match_reference', 160)->nullable()->after('external_reference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            if (Schema::hasColumn('donations', 'external_donor_id')) {
                $table->dropConstrainedForeignId('external_donor_id');
            }
            $columns = array_filter([
                Schema::hasColumn('donations', 'donor_type') ? 'donor_type' : null,
                Schema::hasColumn('donations', 'entry_source') ? 'entry_source' : null,
                Schema::hasColumn('donations', 'self_reported_at') ? 'self_reported_at' : null,
                Schema::hasColumn('donations', 'reconciliation_notes') ? 'reconciliation_notes' : null,
                Schema::hasColumn('donations', 'bank_match_reference') ? 'bank_match_reference' : null,
            ]);
            if ($columns) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('external_donors');
        Schema::dropIfExists('prayer_requests');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('outreach_follow_ups');
        Schema::dropIfExists('outreach_encounters');
        Schema::dropIfExists('outreach_contacts');
        Schema::dropIfExists('outreach_sessions');
    }
};
