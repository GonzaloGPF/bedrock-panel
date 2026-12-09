<?php

use App\Enums\OperationStatuses;
use App\Enums\ServerOperationTypes;
use App\Interfaces\MinecraftServerInterface;
use App\Jobs\RunServerOperation;
use App\Models\ServerOperation;
use App\Services\Minecraft\BackupService;
use App\Services\Minecraft\FakeServerService;
use App\Services\Minecraft\ReleaseService;
use App\Services\Minecraft\UpgradeService;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;

const RELEASE_URL = 'https://www.minecraft.net/bedrockdedicatedserver/bin-linux/bedrock-server-1.26.66.1.zip';

beforeEach(function () {
    Sleep::fake();
    $this->base = storage_path('framework/testing/upgrade-'.Str::random(8));
    $this->path = "{$this->base}/bedrock-server";
    File::ensureDirectoryExists("{$this->path}/worlds/Bedrock level");
    File::put("{$this->path}/server.properties", "level-name=Bedrock level\n");
    File::put("{$this->path}/allowlist.json", '[{"name":"Steve"}]');
    File::put("{$this->path}/worlds/Bedrock level/level.dat", 'our world');
    File::put("{$this->path}/bedrock_server", 'the old version');
    config(['minecraft.server_path' => $this->path]);

    $this->server = new FakeServerService;
    app()->instance(MinecraftServerInterface::class, $this->server);

    Http::fake(['www.minecraft.net/*' => Http::response('the zip')]);
});

afterEach(function () {
    File::deleteDirectory($this->base);
});

/**
 * Fakes unzip: the zip is sound and has a server, which it unpacks with its default settings.
 */
function fakeUnzip(bool $unpacks = true): void
{
    Process::fake([
        "'unzip' '-tq'*" => Process::result(),
        "'unzip' '-Z1'*" => Process::result("bedrock_server\nserver.properties\n"),
        "'unzip' '-q'*" => function (PendingProcess $process) use ($unpacks) {
            if (! $unpacks) {
                return Process::result(errorOutput: 'the disk is full', exitCode: 1);
            }

            File::ensureDirectoryExists($process->command[4]);
            File::put("{$process->command[4]}/bedrock_server", 'the new version');
            File::put("{$process->command[4]}/server.properties", "level-name=Bedrock level\n");

            return Process::result();
        },
    ]);
}

function runUpgrade(string $url = RELEASE_URL): ServerOperation
{
    $operation = ServerOperation::factory()->create(['type' => ServerOperationTypes::UPGRADE, 'target' => $url]);
    (new RunServerOperation($operation))->handle(app(BackupService::class), app(UpgradeService::class));

    return $operation->fresh();
}

it('installs the new version, keeping the settings, who can play and the worlds, and waits for it to start', function () {
    fakeUnzip();
    File::put("{$this->path}/server.properties", "level-name=Bedrock level\nmax-players=5\n");

    $operation = runUpgrade();

    expect($operation->status)->toBe(OperationStatuses::SUCCEEDED)
        ->and($this->server->commands)->toBe(['stop', 'start'])
        ->and(File::get("{$this->path}/bedrock_server"))->toBe('the new version')
        ->and(File::get("{$this->path}/server.properties"))->toBe("level-name=Bedrock level\nmax-players=5\n")
        ->and(File::get("{$this->path}/allowlist.json"))->toBe('[{"name":"Steve"}]')
        ->and(File::get("{$this->path}/worlds/Bedrock level/level.dat"))->toBe('our world')
        ->and(File::get("{$this->path}.bak/bedrock_server"))->toBe('the old version')
        ->and(collect($operation->log)->last()['message'])->toBe('The server has started, with the version 1.26.52.3');
});

it('puts the previous installation back and starts it when the new one cannot be installed', function () {
    fakeUnzip(unpacks: false);

    $operation = runUpgrade();

    expect($operation->status)->toBe(OperationStatuses::FAILED)
        ->and($this->server->commands)->toBe(['stop', 'stop', 'start'])
        ->and(File::get("{$this->path}/bedrock_server"))->toBe('the old version')
        ->and(collect($operation->log)->pluck('message')->all())->toContain('Putting the previous installation back', 'Error: unzip failed: the disk is full');
});

it('does not stop the server for a download that is not a server, nor from another place', function (string $url, ?string $list, string $error) {
    Process::fake(["'unzip' '-tq'*" => Process::result(), "'unzip' '-Z1'*" => Process::result((string) $list)]);
    Http::fake(['*' => Http::response('the zip')]);

    $operation = runUpgrade($url);

    expect($operation->status)->toBe(OperationStatuses::FAILED)
        ->and($this->server->commands)->toBe([])
        ->and(collect($operation->log)->last()['message'])->toBe("Error: $error");
})->with([
    'not a server' => [RELEASE_URL, "readme.txt\n", 'The download has no bedrock_server in it'],
    'another place' => ['https://example.com/bedrock-server-1.26.66.1.zip', null, 'The release is not from minecraft.net: https://example.com/bedrock-server-1.26.66.1.zip'],
]);

it('knows the latest release from minecraft.net, and whether it is newer than the installed version', function () {
    Http::fake(['*' => Http::response(['result' => ['links' => [
        ['downloadType' => 'serverBedrockWindows', 'downloadUrl' => 'https://www.minecraft.net/bin-win/bedrock-server-1.26.66.1.zip'],
        ['downloadType' => 'serverBedrockLinux', 'downloadUrl' => RELEASE_URL],
    ]]])]);
    $releases = app(ReleaseService::class);

    expect($releases->latest())->toBe(['version' => '1.26.66.1', 'url' => RELEASE_URL])
        ->and($releases->isNewer('1.26.66.1', '1.26.52.3'))->toBeTrue()
        ->and($releases->isNewer('1.26.66.1', '1.26.66'))->toBeFalse()
        ->and($releases->isNewer('1.26.52.3', '1.26.66.1'))->toBeFalse();
});
