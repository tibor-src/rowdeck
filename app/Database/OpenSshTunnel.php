<?php

namespace App\Database;

use RuntimeException;
use Symfony\Component\Process\Process;

final class OpenSshTunnel
{
    /**
     * @return array{pid: int, port: int}
     */
    public function start(
        SshTunnelConfig $config,
        string $destinationHost,
        int $destinationPort,
        ?string $errorLogPath = null,
    ): array {
        $localPort = $this->freePort();
        $argv = SshTunnelCommand::argv($config, $destinationHost, $destinationPort, $localPort);
        $errorLogPath ??= sys_get_temp_dir().'/rowdeck-ssh-'.$localPort.'.log';
        $askpass = null;
        $env = [];

        if (is_string($config->password) && $config->password !== '') {
            $askpass = $this->writeAskpass($config->password);
            $env = [
                'DISPLAY' => ':0',
                'SSH_ASKPASS' => $askpass,
                'SSH_ASKPASS_REQUIRE' => 'force',
            ];
        }

        $command = sprintf(
            'nohup %s >/dev/null 2>%s & echo $!',
            implode(' ', array_map(escapeshellarg(...), $argv)),
            escapeshellarg($errorLogPath),
        );

        $process = Process::fromShellCommandline($command);
        $process->setEnv($env);
        $process->setTimeout(15);
        $process->mustRun();

        $pid = (int) trim($process->getOutput());

        if ($pid < 1) {
            $this->cleanupAskpass($askpass);
            throw new RuntimeException('Could not start the SSH tunnel.');
        }

        try {
            $this->waitUntilListening($localPort, $pid, $errorLogPath);
        } catch (RuntimeException $e) {
            $this->stop($pid);
            $this->cleanupAskpass($askpass);
            throw $e;
        }

        $this->cleanupAskpass($askpass);

        return ['pid' => $pid, 'port' => $localPort];
    }

    public function stop(int $pid): void
    {
        if ($pid < 1) {
            return;
        }

        if (function_exists('posix_kill')) {
            posix_kill($pid, SIGTERM);
            usleep(150000);

            if (posix_kill($pid, 0)) {
                posix_kill($pid, SIGKILL);
            }

            return;
        }

        Process::fromShellCommandline('kill '.escapeshellarg((string) $pid))->run();
    }

    public function isRunning(int $pid): bool
    {
        if ($pid < 1) {
            return false;
        }

        if (function_exists('posix_kill')) {
            return posix_kill($pid, 0);
        }

        $process = Process::fromShellCommandline('kill -0 '.escapeshellarg((string) $pid));
        $process->run();

        return $process->isSuccessful();
    }

    public function isListening(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);

        if (is_resource($socket)) {
            fclose($socket);

            return true;
        }

        return false;
    }

    private function waitUntilListening(int $port, int $pid, string $errorLogPath): void
    {
        $deadline = microtime(true) + 8;

        while (microtime(true) < $deadline) {
            if ($this->isListening($port)) {
                return;
            }

            if (! $this->isRunning($pid)) {
                $error = is_file($errorLogPath) ? trim((string) file_get_contents($errorLogPath)) : '';

                throw new RuntimeException($error !== '' ? $error : 'The SSH tunnel exited before the local port opened.');
            }

            usleep(100000);
        }

        throw new RuntimeException('Timed out waiting for the SSH tunnel to open.');
    }

    private function freePort(): int
    {
        $socket = @stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw new RuntimeException('Could not allocate a local port for the SSH tunnel.');
        }

        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        if (! is_string($name) || ! preg_match('/:(\d+)$/', $name, $matches)) {
            throw new RuntimeException('Could not read the allocated local port.');
        }

        return (int) $matches[1];
    }

    private function writeAskpass(string $password): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rowdeck-askpass-');

        if ($path === false) {
            throw new RuntimeException('Could not create an SSH askpass helper.');
        }

        $script = "#!/bin/sh\nprintf '%s' ".escapeshellarg($password)."\n";
        file_put_contents($path, $script);
        chmod($path, 0700);

        return $path;
    }

    private function cleanupAskpass(?string $path): void
    {
        if (is_string($path) && is_file($path)) {
            @unlink($path);
        }
    }
}
