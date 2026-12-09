<?php

namespace App\Http\Controllers;

use App\Enums\MessageTypes;
use App\Enums\ServerOperationTypes;
use App\Interfaces\MinecraftServerInterface;
use App\Services\Minecraft\ReleaseService;
use App\Services\ServerOperationService;
use Illuminate\Http\RedirectResponse;

class ServerUpgradeController extends Controller
{
    /**
     * Upgrades the server to the latest release, in the queue, when it is newer than the installed one and no other
     * operation is on the way.
     */
    public function store(MinecraftServerInterface $server, ReleaseService $releases, ServerOperationService $operations): RedirectResponse
    {
        $latest = $releases->latest();
        $installed = $server->status()['version'];

        if (! $latest || ($installed && ! $releases->isNewer($latest['version'], $installed))) {
            $this->flashMessage(tl('no_upgrade'), MessageTypes::WARNING);
        } elseif ($operations->start(ServerOperationTypes::UPGRADE, $latest['url'])) {
            $this->flashMessage(trans('labels.upgrade_started', ['version' => $latest['version']]));
        } else {
            $this->flashMessage(tl('operation_in_progress'), MessageTypes::WARNING);
        }

        return back();
    }
}
