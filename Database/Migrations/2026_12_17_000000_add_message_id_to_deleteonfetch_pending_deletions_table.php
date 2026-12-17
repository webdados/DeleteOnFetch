<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class AddMessageIdToDeleteonfetchPendingDeletionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * On POP3 the uid is only the position of the message on the server, which changes when other messages are
     * deleted, so the Message-ID is what identifies the message.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('deleteonfetch_pending_deletions', function (Blueprint $table) {
            $table->string('message_id', 255)->nullable()->after('uid');
            $table->index(['mailbox_id', 'message_id'], 'deleteonfetch_pd_msgid_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('deleteonfetch_pending_deletions', function (Blueprint $table) {
            $table->dropIndex('deleteonfetch_pd_msgid_idx');
            $table->dropColumn('message_id');
        });
    }
}
