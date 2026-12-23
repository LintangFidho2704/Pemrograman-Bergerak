<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('users', function(Blueprint $t) {
            $t->id(); $t->string('login_id')->unique(); $t->string('name'); $t->string('password');
            $t->string('role')->default('crew'); $t->string('position')->default('Barista');
            $t->string('status')->default('active'); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('shifts', function(Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->time('start_time')->nullable(); $t->time('end_time')->nullable();
            $t->boolean('is_off')->default(false); $t->string('color',20)->default('#e89a28'); $t->unsignedSmallInteger('tolerance')->nullable(); $t->timestamps();
        });
        Schema::create('schedules', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->foreignId('shift_id')->constrained()->restrictOnDelete();
            $t->date('date'); $t->boolean('published')->default(false); $t->timestamps(); $t->unique(['user_id','date']);
        });
        Schema::create('attendances', function(Blueprint $t) {
            $t->id(); $t->foreignId('schedule_id')->unique()->constrained()->restrictOnDelete(); $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('date'); $t->string('shift_name'); $t->time('shift_start'); $t->time('shift_end');
            $t->unsignedSmallInteger('tolerance')->default(15); $t->dateTime('check_in'); $t->dateTime('check_out')->nullable();
            $t->unsignedInteger('duration_seconds')->nullable(); $t->string('status'); $t->string('location_mode');
            $t->decimal('distance_m',10,2); $t->decimal('latitude',10,7)->nullable(); $t->decimal('longitude',10,7)->nullable();
            $t->decimal('accuracy',10,2)->nullable(); $t->decimal('checkout_distance_m',10,2)->nullable();
            $t->string('checkout_location_mode')->nullable(); $t->decimal('checkout_latitude',10,7)->nullable(); $t->decimal('checkout_longitude',10,7)->nullable(); $t->decimal('checkout_accuracy',10,2)->nullable();
            $t->timestamps();
        });
        Schema::create('requests', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->string('type'); $t->date('date'); $t->text('reason');
            $t->time('proposed_in')->nullable(); $t->time('proposed_out')->nullable(); $t->string('attachment')->nullable(); $t->string('attachment_name')->nullable();
            $t->string('status')->default('pending'); $t->text('decision_reason')->nullable(); $t->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete(); $t->timestamps();
        });
        Schema::create('outlet_settings', function(Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('address'); $t->decimal('latitude',10,7); $t->decimal('longitude',10,7);
            $t->unsignedInteger('radius')->default(100); $t->unsignedInteger('tolerance')->default(15); $t->unsignedInteger('max_accuracy')->default(50);
            $t->boolean('simulation')->default(true); $t->timestamps();
        });
        Schema::create('notifications', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->string('title'); $t->text('message');
            $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('activity_logs', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->restrictOnDelete(); $t->string('action'); $t->string('subject');
            $t->json('before')->nullable(); $t->json('after')->nullable(); $t->text('reason')->nullable(); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['activity_logs','notifications','outlet_settings','requests','attendances','schedules','shifts','users'] as $table) Schema::dropIfExists($table);
    }
};
