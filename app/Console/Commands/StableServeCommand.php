<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as BaseServeCommand;
use Illuminate\Support\Collection;
use Symfony\Component\Process\Process;

class StableServeCommand extends BaseServeCommand
{
    /**
     * Start a new server process without stripping environment variables.
     *
     * The default Laravel command filters most env vars when auto-reload is
     * enabled. In this Windows + Herd setup that filtered environment causes
     * the PHP built-in server to fail binding even though the same command
     * works with the full environment. We keep the standard command behavior
     * and only preserve the full process environment.
     */
    protected function startProcess($hasEnvironment): Process
    {
        $process = new Process(
            $this->serverCommand(),
            public_path(),
            (new Collection($_ENV))
                ->mapWithKeys(fn ($value, $key) => [$key => $value])
                ->merge(['PHP_CLI_SERVER_WORKERS' => $this->phpServerWorkers])
                ->all(),
        );

        $this->trap(fn () => [SIGTERM, SIGINT, SIGHUP, SIGUSR1, SIGUSR2, SIGQUIT], function ($signal) use ($process) {
            if ($process->isRunning()) {
                $process->stop(10, $signal);
            }

            exit;
        });

        $process->start($this->handleProcessOutput());

        return $process;
    }
}
