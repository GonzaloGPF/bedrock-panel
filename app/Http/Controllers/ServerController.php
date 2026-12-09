<?php

namespace App\Http\Controllers;

use App\Interfaces\MinecraftServerInterface;
use App\Services\Minecraft\BackupService;
use App\Services\Minecraft\ReleaseService;
use App\Services\ServerOperationService;
use Inertia\Inertia;
use Inertia\Response;

class ServerController extends Controller
{
    /**
     * The page of the server, for the admins. Everything is deferred, as the page polls it: the page is shown
     * right away, and the status arrives as soon as the log has been read.
     */
    public function show(MinecraftServerInterface $server, BackupService $backups, ReleaseService $releases, ServerOperationService $operations): Response
    {
        return Inertia::render('Server/ServerPage', [
            'status' => Inertia::defer(fn () => $server->status()),
            'backups' => Inertia::defer(fn () => $backups->backups()),
            'upgrade' => Inertia::defer(fn () => $this->upgrade($server, $releases)),
            'operation' => Inertia::defer(fn () => $operations->latest()),
        ]);
    }

    /**
     * The latest release, and whether it is newer than the version the server runs.
     *
     * @return array{latest: ?string, available: bool}
     */
    private function upgrade(MinecraftServerInterface $server, ReleaseService $releases): array
    {
        $latest = $releases->latest()['version'] ?? null;
        $installed = $server->status()['version'];

        return ['latest' => $latest, 'available' => $latest && $installed && $releases->isNewer($latest, $installed)];
    }
}
