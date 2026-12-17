<?php

namespace Modules\DeleteOnFetch\Console\Commands;

use Illuminate\Console\Command;
use Modules\DeleteOnFetch\Entities\PendingDeletion;
use App\Mailbox;
use Modules\DeleteOnFetch\Providers\DeleteOnFetchServiceProvider;

class ProcessPendingDeletions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'deleteonfetch:process-pending-deletions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete messages from the mail server whose delayed-deletion time has arrived';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $due = PendingDeletion::due()->orderBy('mailbox_id')->get()->groupBy('mailbox_id');

        foreach ($due as $mailboxId => $rows) {
            $mailbox = Mailbox::find($mailboxId);

            if (!$mailbox) {
                // Mailbox itself was removed - nothing left to clean up remotely.
                PendingDeletion::whereIn('id', $rows->pluck('id'))->delete();
                continue;
            }

            try {
                $client = \MailHelper::getMailboxClient($mailbox);
            } catch (\Exception $e) {
                $this->fail($rows, $e->getMessage());
                continue;
            }

            foreach ($rows->groupBy('folder') as $folderPath => $folderRows) {
                try {
                    $folder = \MailHelper::getImapFolder($client, $folderPath);
                } catch (\Exception $e) {
                    $this->fail($folderRows, $e->getMessage());
                    continue;
                }

                $this->deleteRows($folder, $folderRows);
            }
        }
    }

    /**
     * Delete from the server the messages of the due rows of one folder, each found by its Message-ID.
     *
     * @param \Webklex\PHPIMAP\Folder $folder
     * @param \Illuminate\Support\Collection $folderRows
     * @return void
     */
    public function deleteRows($folder, $folderRows)
    {
        // The messages of this folder, by Message-ID, loaded only if a position (uid) no longer matches.
        $byMessageId = null;

        foreach ($folderRows as $row) {
            try {
                if ((string) $row->message_id === '') {
                    // Recorded before the Message-ID was kept: on POP3 the uid is only the position of the
                    // message on the server and may belong to another message by now, so nothing is deleted.
                    // The message gets a new row, with its Message-ID, the next time it is fetched.
                    $row->delete();
                    continue;
                }

                $message = $folder->query()->getMessageByUid($row->uid);
                if (!$message || DeleteOnFetchServiceProvider::messageId($message) !== $row->message_id) {
                    // Not at that position any more: find it by Message-ID.
                    if ($byMessageId === null) {
                        $byMessageId = [];
                        foreach ($folder->query()->all()->leaveUnread()->get() as $candidate) {
                            $byMessageId[DeleteOnFetchServiceProvider::messageId($candidate)] = $candidate;
                        }
                    }
                    $message = $byMessageId[$row->message_id] ?? null;
                }

                if ($message && DeleteOnFetchServiceProvider::messageId($message) === $row->message_id) {
                    $message->delete();
                }
                // Whether found-and-deleted or already gone, the goal is met.
                $row->delete();
            } catch (\Exception $e) {
                $this->fail(collect([$row]), $e->getMessage());
            }
        }
    }

    /**
     * Record a failed deletion attempt, giving up (and logging) once MAX_ATTEMPTS is reached.
     *
     * @param \Illuminate\Support\Collection $rows
     * @param string $error
     * @return void
     */
    protected function fail($rows, $error)
    {
        foreach ($rows as $row) {
            $row->attempts++;
            $row->last_error = $error;

            if ($row->attempts >= PendingDeletion::MAX_ATTEMPTS) {
                \Log::warning('DeleteOnFetch: giving up on pending deletion after '.$row->attempts.' attempts', [
                    'mailbox_id' => $row->mailbox_id,
                    'folder'     => $row->folder,
                    'uid'        => $row->uid,
                    'error'      => $error,
                ]);
                $row->delete();
            } else {
                $row->save();
            }
        }
    }
}
