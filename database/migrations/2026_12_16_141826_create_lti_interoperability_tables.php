<?php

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
        Schema::create('lti_platform_keys', function (Blueprint $table) {
            $table->id();
            $table->string('kid')->unique();
            $table->string('algorithm')->default('RS256');
            $table->text('public_key');
            $table->text('private_key');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lti_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('client_id')->unique();
            $table->string('deployment_id');
            $table->string('oidc_login_url');
            $table->string('launch_url');
            $table->string('jwks_url')->nullable();
            $table->text('public_key')->nullable();
            $table->json('scopes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lti_nonces', function (Blueprint $table) {
            $table->id();
            $table->string('nonce')->unique();
            $table->string('state')->unique();
            $table->foreignId('lti_tool_id')->constrained('lti_tools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lti_line_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('lti_tool_id')->constrained('lti_tools')->cascadeOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->string('label');
            $table->decimal('score_maximum', 6, 2)->default(100.00);
            $table->string('resource_id')->nullable();
            $table->string('tag')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'lti_tool_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lti_line_items');
        Schema::dropIfExists('lti_nonces');
        Schema::dropIfExists('lti_tools');
        Schema::dropIfExists('lti_platform_keys');
    }
};
