<?php

namespace App\Http\Controllers;

use App\Interfaces\MinecraftServerInterface;
use App\Services\Minecraft\BackupService;
use App\Services\ServerOperationService;
use Inertia\Inertia;
use Inertia\Response;

class ServerController extends Controller
{
    /**
     * The page of the server, for the admins. Everything is deferred, as the page polls it: the page is shown
     * right away, and the status arrives as soon as the log has been read.
     */
    public function show(MinecraftServerInterface $server, BackupService $backups, ServerOperationService $operations): Response
    {
        return Inertia::render('Server/ServerPage', [
            'status' => Inertia::defer(fn () => $server->status()),
            'backups' => Inertia::defer(fn () => $backups->backups()),
            'operation' => Inertia::defer(fn () => $operations->latest()),
        ]);
    }
}
