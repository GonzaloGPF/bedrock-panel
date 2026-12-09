<?php

namespace App\Http\Controllers;

use App\Enums\MessageTypes;
use App\Http\Requests\ServerMessageRequest;
use App\Interfaces\MinecraftServerInterface;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class ServerMessageController extends Controller
{
    /**
     * Writes a message in the chat of the players, through the console of the server.
     */
    public function store(ServerMessageRequest $request, MinecraftServerInterface $server): RedirectResponse
    {
        try {
            $server->command('say '.$request->string('message')->trim());
            $this->flashMessage(tl('message_sent'));
        } catch (RuntimeException) {
            $this->flashMessage(tl('server_without_console'), MessageTypes::DANGER);
        }

        return back();
    }
}
