<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // adresa (de exemplu Gmail) unde vin notificările; null = emailul contului
            $table->string('notification_email')->nullable()->after('phone');
            $table->boolean('notify_orders')->default(true)->after('notification_email');

            // autentificarea în doi pași: codul se păstrează doar ca hash
            $table->string('two_factor_code')->nullable();
            $table->timestamp('two_factor_expires_at')->nullable();
            $table->unsignedTinyInteger('two_factor_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'notification_email', 'notify_orders',
                'two_factor_code', 'two_factor_expires_at', 'two_factor_attempts',
            ]);
        });
    }
};
