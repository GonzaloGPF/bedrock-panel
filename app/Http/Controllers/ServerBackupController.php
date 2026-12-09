<?php

namespace App\Http\Controllers;

use App\Enums\MessageTypes;
use App\Enums\ServerOperationTypes;
use App\Services\ServerOperationService;
use Illuminate\Http\RedirectResponse;

class ServerBackupController extends Controller
{
    /**
     * Backs up the world the server plays now, in the queue, unless another operation has not finished.
     */
    public function store(ServerOperationService $operations): RedirectResponse
    {
        if ($operations->start(ServerOperationTypes::BACKUP)) {
            $this->flashMessage(tl('backup_started'));
        } else {
            $this->flashMessage(tl('operation_in_progress'), MessageTypes::WARNING);
        }

        return back();
    }
}
