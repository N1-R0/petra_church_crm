<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend users with explicit permissions JSON column and safely map legacy roles
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('giving_permissions');
            }
        });

        // Safely map legacy 'admin' -> 'general_admin' and 'finance' -> 'finance_admin'
        if (Schema::hasTable('users')) {
            DB::table('users')->where('role', 'admin')->update(['role' => 'general_admin']);
            DB::table('users')->where('role', 'finance')->update(['role' => 'finance_admin']);
        }
        if (Schema::hasTable('user_invitations')) {
            DB::table('user_invitations')->where('role', 'admin')->update(['role' => 'general_admin']);
            DB::table('user_invitations')->where('role', 'finance')->update(['role' => 'finance_admin']);
        }

        // 2. Role-permission tables for database-backed + customizable RBAC
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64)->unique();
                $table->string('label', 120);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name', 96)->unique();
                $table->string('group', 64)->index();
                $table->string('label', 160);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->unique(['role_id', 'permission_id']);
            });
        }

        // 3. Extend outreach_sessions with two-person team fields
        Schema::table('outreach_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('outreach_sessions', 'landmark')) {
                $table->string('landmark', 190)->nullable()->after('location');
            }
            if (! Schema::hasColumn('outreach_sessions', 'lead_user_id')) {
                $table->foreignId('lead_user_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('outreach_sessions', 'engagement_officer_id')) {
                $table->foreignId('engagement_officer_id')->nullable()->after('lead_user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('outreach_sessions', 'logging_officer_id')) {
                $table->foreignId('logging_officer_id')->nullable()->after('engagement_officer_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('outreach_sessions', 'assigned_officer_ids')) {
                $table->json('assigned_officer_ids')->nullable()->after('logging_officer_id');
            }
            if (! Schema::hasColumn('outreach_sessions', 'reminder_24h_sent_at')) {
                $table->timestamp('reminder_24h_sent_at')->nullable()->after('assigned_officer_ids');
            }
        });

        // 4. Extend outreach_contacts with do_not_contact_at timestamp
        Schema::table('outreach_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('outreach_contacts', 'do_not_contact_at')) {
                $table->timestamp('do_not_contact_at')->nullable()->after('do_not_contact');
            }
        });

        // 5. Extend prayer_requests for unified /connect guest & member submissions, confidentiality, and follow-up
        Schema::table('prayer_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('prayer_requests', 'guest_name')) {
                $table->string('guest_name', 180)->nullable()->after('member_id');
            }
            if (! Schema::hasColumn('prayer_requests', 'guest_phone')) {
                $table->string('guest_phone', 40)->nullable()->after('guest_name');
            }
            if (! Schema::hasColumn('prayer_requests', 'guest_email')) {
                $table->string('guest_email', 190)->nullable()->after('guest_phone');
            }
            if (! Schema::hasColumn('prayer_requests', 'area')) {
                $table->string('area', 120)->nullable()->after('guest_email');
            }
            if (! Schema::hasColumn('prayer_requests', 'category')) {
                $table->string('category', 80)->nullable()->after('request_text');
            }
            if (! Schema::hasColumn('prayer_requests', 'confidentiality_level')) {
                $table->string('confidentiality_level', 64)->default('Pastoral Restricted')->after('category')->index();
            }
            if (! Schema::hasColumn('prayer_requests', 'contact_requested')) {
                $table->boolean('contact_requested')->default(false)->after('confidentiality_level');
            }
            if (! Schema::hasColumn('prayer_requests', 'preferred_contact_method')) {
                $table->string('preferred_contact_method', 40)->nullable()->after('contact_requested');
            }
            if (! Schema::hasColumn('prayer_requests', 'submitted_source')) {
                $table->string('submitted_source', 64)->default('connect_public')->after('status');
            }
            if (! Schema::hasColumn('prayer_requests', 'pastoral_notes')) {
                $table->text('pastoral_notes')->nullable()->after('restricted');
            }
            if (! Schema::hasColumn('prayer_requests', 'follow_up_due_at')) {
                $table->timestamp('follow_up_due_at')->nullable()->after('pastoral_notes');
            }
            if (! Schema::hasColumn('prayer_requests', 'follow_up_method')) {
                $table->string('follow_up_method', 40)->nullable()->after('follow_up_due_at');
            }
            if (! Schema::hasColumn('prayer_requests', 'follow_up_outcome')) {
                $table->string('follow_up_outcome', 160)->nullable()->after('follow_up_method');
            }
            if (! Schema::hasColumn('prayer_requests', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('follow_up_outcome');
            }
            if (! Schema::hasColumn('prayer_requests', 'acknowledged_at')) {
                $table->timestamp('acknowledged_at')->nullable()->after('submitted_at');
            }
            if (! Schema::hasColumn('prayer_requests', 'followed_up_at')) {
                $table->timestamp('followed_up_at')->nullable()->after('acknowledged_at');
            }
        });

        // 6. Create testimonies table
        if (! Schema::hasTable('testimonies')) {
            Schema::create('testimonies', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('member_id')->nullable()->constrained('members')->nullOnDelete();
                $table->string('guest_name', 180)->nullable();
                $table->string('guest_phone', 40)->nullable();
                $table->string('guest_email', 190)->nullable();
                $table->text('testimony_text');
                $table->text('redacted_text')->nullable();
                $table->string('category', 80)->nullable()->index();
                $table->date('occurred_at')->nullable();
                $table->string('submitted_source', 64)->default('connect_public');
                $table->boolean('publication_consent')->default(false)->index();
                $table->boolean('contact_consent')->default(false);
                $table->string('status', 32)->default('Submitted')->index();
                $table->text('review_notes')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonies');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
