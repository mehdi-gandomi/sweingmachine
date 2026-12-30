<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Schema;

/** Notify operators (panel database notification) when a chat enters
 *  the human queue: user pressed human support or the bot could not
 *  answer. Browser notification + sound happen in the inbox page. */
class OperatorNotifier
{
    public function waiting(Consultation $chat): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }
        $operators = User::where('legal_admin', true)->get();
        foreach ($operators as $operator) {
            Notification::make()
                ->title(__('inbox.new_waiting'))
                ->body($chat->title)
                ->warning()
                ->sendToDatabase($operator);
        }
    }
}
