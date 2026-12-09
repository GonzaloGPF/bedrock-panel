<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver
    |--------------------------------------------------------------------------
    |
    | "bedrock" is the Bedrock dedicated server of this machine. "fake" gives believable data without any server,
    | to develop the panel and to try it.
    |
    */

    'driver' => env('MINECRAFT_DRIVER', 'fake'),

    /*
    |--------------------------------------------------------------------------
    | The server
    |--------------------------------------------------------------------------
    |
    | Where it is installed, the systemd service that runs it, the file its output is written to
    | (StandardOutput=append:...) and the FIFO that is its console (bedrock.socket). The times of the log are the
    | ones of the machine, in log_timezone.
    |
    */

    'server_path' => env('MINECRAFT_SERVER_PATH', '/home/minecraft/bedrock-server'),

    'service' => env('MINECRAFT_SERVICE', 'bedrock'),

    'systemctl' => env('MINECRAFT_SYSTEMCTL', '/usr/bin/systemctl'),

    'log_path' => env('MINECRAFT_LOG_PATH', '/home/minecraft/logs/bedrock.log'),

    'log_timezone' => env('MINECRAFT_LOG_TIMEZONE', 'Europe/Madrid'),

    'console_path' => env('MINECRAFT_CONSOLE_PATH', '/run/bedrock.stdin'),

    /*
    |--------------------------------------------------------------------------
    | Backups
    |--------------------------------------------------------------------------
    |
    | The world the server plays is copied every day at backup_time (the time of the panel) to backups_path, as a
    | .tar.gz. The last backups_kept backups are kept.
    |
    */

    'backups_path' => env('MINECRAFT_BACKUPS_PATH', '/home/minecraft/backups'),

    'backups_kept' => (int) env('MINECRAFT_BACKUPS_KEPT', 7),

    'backup_time' => env('MINECRAFT_BACKUP_TIME', '04:00'),

    /*
    |--------------------------------------------------------------------------
    | Upgrades
    |--------------------------------------------------------------------------
    |
    | The latest release comes from the endpoint the download page of minecraft.net uses, kept for release_ttl
    | seconds. An upgrade waits start_wait seconds for the new version to start.
    |
    */

    'releases_url' => env('MINECRAFT_RELEASES_URL', 'https://net-secondary.web.minecraft-services.net/api/v1.0/download/links'),

    'release_type' => 'serverBedrockLinux',

    'release_ttl' => 3600,

    'start_wait' => (int) env('MINECRAFT_START_WAIT', 120),

];
