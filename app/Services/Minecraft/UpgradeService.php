<?php

namespace App\Services\Minecraft;

use App\Interfaces\MinecraftServerInterface;
use App\Models\ServerOperation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use RuntimeException;
use Throwable;

/**
 * Upgrades the server to a release of minecraft.net. The download is checked before the server is stopped, the
 * files of the players (the settings, who can play and the worlds) are carried to the new installation, and the
 * server has to start again afterwards. The previous installation is kept next to it (.bak): when something goes
 * wrong once they are swapped, it is put back and started.
 */
class UpgradeService
{
    /** minecraft.net refuses the downloads of clients that do not look like a browser */
    private const string USER_AGENT = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36';

    /** The files of the players in the installation */
    private const array KEPT_FILES = ['server.properties', 'allowlist.json', 'permissions.json'];

    private const int WAIT_STEP_SECONDS = 3;

    public function __construct(private readonly MinecraftServerInterface $server) {}

    public function run(ServerOperation $operation): void
    {
        $serverPath = config()->string('minecraft.server_path');
        $previous = "$serverPath.bak";
        $zip = storage_path('app/private/'.basename((string) $operation->target));
        $stopped = false;
        $swapped = false;

        try {
            $this->download($operation, $zip);

            $operation->addLog('Stopping the server');
            $this->server->stop();
            $stopped = true;

            $operation->addLog('Keeping the current installation in '.basename($previous));
            File::deleteDirectory($previous);
            $this->move($serverPath, $previous);
            $swapped = true;

            $operation->addLog('Unzipping the new version');
            $this->execute(['unzip', '-q', $zip, '-d', $serverPath]);
            $this->keepPlayerFiles($operation, $previous, $serverPath);

            $operation->addLog('Starting the server');
            $since = now()->startOfSecond();
            $this->server->start();
            $this->waitUntilStarted($operation, $since);
        } catch (Throwable $exception) {
            $this->recover($operation, $serverPath, $previous, $stopped, $swapped);

            throw $exception;
        } finally {
            File::delete($zip);
        }
    }

    /**
     * Downloads the release, only from minecraft.net, and checks it is a sound zip with a server in it.
     */
    private function download(ServerOperation $operation, string $zip): void
    {
        $url = (string) $operation->target;

        if (parse_url($url, PHP_URL_HOST) !== 'www.minecraft.net') {
            throw new RuntimeException("The release is not from minecraft.net: $url");
        }

        $operation->addLog('Downloading '.basename($url));
        File::ensureDirectoryExists(dirname($zip));
        Http::withUserAgent(self::USER_AGENT)->timeout(600)->sink($zip)->get($url)->throw();

        $operation->addLog('Checking the download');
        $this->execute(['unzip', '-tq', $zip]);

        if (! str_contains($this->execute(['unzip', '-Z1', $zip]), 'bedrock_server')) {
            throw new RuntimeException('The download has no bedrock_server in it');
        }
    }

    private function keepPlayerFiles(ServerOperation $operation, string $from, string $to): void
    {
        foreach (self::KEPT_FILES as $file) {
            if (File::exists("$from/$file")) {
                $operation->addLog("Keeping $file");
                File::copy("$from/$file", "$to/$file");
            }
        }

        if (File::isDirectory("$from/worlds")) {
            $operation->addLog('Keeping the worlds');

            if (! File::copyDirectory("$from/worlds", "$to/worlds")) {
                throw new RuntimeException('The worlds could not be copied');
            }
        }
    }

    /**
     * Asks the server until it says it has started after $since (not a start of before, which the panel still
     * remembers), or the time runs out.
     */
    private function waitUntilStarted(ServerOperation $operation, Carbon $since): void
    {
        $operation->addLog('Waiting for the server to start');

        for ($waited = 0; $waited < config()->integer('minecraft.start_wait'); $waited += self::WAIT_STEP_SECONDS) {
            $status = $this->server->status();

            if ($status['online'] && $status['startedAt'] && Carbon::parse($status['startedAt'])->gte($since)) {
                $operation->addLog("The server has started, with the version {$status['version']}");

                return;
            }

            Sleep::for(self::WAIT_STEP_SECONDS)->seconds();
        }

        throw new RuntimeException('The server did not start');
    }

    /**
     * Leaves the server as it was: the previous installation back in its place, if they were swapped, and running.
     */
    private function recover(ServerOperation $operation, string $serverPath, string $previous, bool $stopped, bool $swapped): void
    {
        try {
            if ($swapped) {
                $operation->addLog('Putting the previous installation back');
                $this->server->stop();
                File::deleteDirectory($serverPath);
                $this->move($previous, $serverPath);
            }

            if ($stopped) {
                $operation->addLog('Starting the server again');
                $this->server->start();
            }
        } catch (Throwable $exception) {
            $operation->addLog('The server could not be recovered: '.$exception->getMessage());
        }
    }

    private function move(string $from, string $to): void
    {
        if (! File::moveDirectory($from, $to)) {
            throw new RuntimeException("$from could not be moved to $to");
        }
    }

    /**
     * Runs a command, without a shell, and gives its output. A command that fails throws.
     *
     * @param  list<string>  $command
     */
    private function execute(array $command): string
    {
        $result = Process::timeout(300)->run($command);

        if ($result->failed()) {
            throw new RuntimeException($command[0].' failed: '.trim($result->errorOutput() ?: $result->output()));
        }

        return $result->output();
    }
}
