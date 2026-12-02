<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'member_id')) {
                $table->foreignUuid('member_id')->nullable()->unique()->after('id')->constrained('members')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'giving_permissions')) {
                $table->json('giving_permissions')->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'communication_preferences')) {
                $table->json('communication_preferences')->nullable()->after('giving_permissions');
            }
        });

        Schema::table('user_invitations', function (Blueprint $table) {
            if (! Schema::hasColumn('user_invitations', 'member_id')) {
                $table->foreignUuid('member_id')->nullable()->after('id')->constrained('members')->nullOnDelete();
            }
            if (! Schema::hasColumn('user_invitations', 'giving_permissions')) {
                $table->json('giving_permissions')->nullable()->after('role');
            }
            if (! Schema::hasColumn('user_invitations', 'delivery_status')) {
                $table->string('delivery_status', 32)->default('pending')->after('send_count');
            }
            if (! Schema::hasColumn('user_invitations', 'delivery_error')) {
                $table->string('delivery_error', 255)->nullable()->after('delivery_status');
            }
        });

        if (! Schema::hasTable('contribution_types')) {
            Schema::create('contribution_types', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name', 80)->unique();
                $table->string('slug', 80)->unique();
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        Schema::table('donations', function (Blueprint $table) {
            if (! Schema::hasColumn('donations', 'contribution_type_id')) {
                $table->foreignUuid('contribution_type_id')->nullable()->after('member_id')->constrained('contribution_types')->nullOnDelete();
            }
            if (! Schema::hasColumn('donations', 'contribution_type')) {
                $table->string('contribution_type', 64)->default('Offering')->index()->after('fund');
            }
            if (! Schema::hasColumn('donations', 'service_id')) {
                $table->foreignUuid('service_id')->nullable()->after('donation_date')->constrained('devotion_sessions')->nullOnDelete();
            }
            if (! Schema::hasColumn('donations', 'is_anonymous')) {
                $table->boolean('is_anonymous')->default(false)->index()->after('member_id');
            }
            if (! Schema::hasColumn('donations', 'external_reference')) {
                $table->string('external_reference', 120)->nullable()->unique()->after('payment_method');
            }
            if (! Schema::hasColumn('donations', 'verification_code')) {
                $table->string('verification_code', 64)->nullable()->unique()->after('receipt_number');
            }
            if (! Schema::hasColumn('donations', 'recorded_by')) {
                $table->foreignId('recorded_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('donations', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('recorded_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('donations', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }
            if (! Schema::hasColumn('donations', 'reversed_by')) {
                $table->foreignId('reversed_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('donations', 'reversed_at')) {
                $table->timestamp('reversed_at')->nullable()->after('reversed_by');
            }
            if (! Schema::hasColumn('donations', 'reversal_reason')) {
                $table->text('reversal_reason')->nullable()->after('reversed_at');
            }
            if (! Schema::hasColumn('donations', 'correction_history')) {
                $table->json('correction_history')->nullable()->after('reversal_reason');
            }
        });

        if (! Schema::hasTable('pledges')) {
            Schema::create('pledges', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('title', 160);
                $table->decimal('pledged_amount', 14, 2);
                $table->decimal('amount_paid', 14, 2)->default(0);
                $table->char('currency', 3)->default('NGN');
                $table->date('start_date')->index();
                $table->date('due_date')->nullable()->index();
                $table->string('status', 24)->default('Active')->index();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('donations', function (Blueprint $table) {
            if (! Schema::hasColumn('donations', 'pledge_id')) {
                $table->foreignUuid('pledge_id')->nullable()->after('service_id')->constrained('pledges')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('contribution_disputes')) {
            Schema::create('contribution_disputes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('member_id')->constrained('members')->cascadeOnDelete();
                $table->foreignUuid('contribution_id')->nullable()->constrained('donations')->nullOnDelete();
                $table->string('request_type', 64)->index();
                $table->text('description');
                $table->string('supporting_reference', 160)->nullable();
                $table->string('status', 32)->default('Submitted')->index();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_summary')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_disputes');

        if (Schema::hasColumn('donations', 'pledge_id')) {
            Schema::table('donations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pledge_id');
            });
        }

        Schema::dropIfExists('pledges');

        Schema::table('donations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('donations', 'contribution_type_id') ? 'contribution_type_id' : null,
                Schema::hasColumn('donations', 'contribution_type') ? 'contribution_type' : null,
                Schema::hasColumn('donations', 'service_id') ? 'service_id' : null,
                Schema::hasColumn('donations', 'is_anonymous') ? 'is_anonymous' : null,
                Schema::hasColumn('donations', 'external_reference') ? 'external_reference' : null,
                Schema::hasColumn('donations', 'verification_code') ? 'verification_code' : null,
                Schema::hasColumn('donations', 'recorded_by') ? 'recorded_by' : null,
                Schema::hasColumn('donations', 'verified_by') ? 'verified_by' : null,
                Schema::hasColumn('donations', 'verified_at') ? 'verified_at' : null,
                Schema::hasColumn('donations', 'reversed_by') ? 'reversed_by' : null,
                Schema::hasColumn('donations', 'reversed_at') ? 'reversed_at' : null,
                Schema::hasColumn('donations', 'reversal_reason') ? 'reversal_reason' : null,
                Schema::hasColumn('donations', 'correction_history') ? 'correction_history' : null,
            ]);
            if ($columns) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('contribution_types');

        Schema::table('user_invitations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('user_invitations', 'member_id') ? 'member_id' : null,
                Schema::hasColumn('user_invitations', 'giving_permissions') ? 'giving_permissions' : null,
                Schema::hasColumn('user_invitations', 'delivery_status') ? 'delivery_status' : null,
                Schema::hasColumn('user_invitations', 'delivery_error') ? 'delivery_error' : null,
            ]);
            if ($columns) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('users', 'member_id') ? 'member_id' : null,
                Schema::hasColumn('users', 'giving_permissions') ? 'giving_permissions' : null,
                Schema::hasColumn('users', 'communication_preferences') ? 'communication_preferences' : null,
            ]);
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
