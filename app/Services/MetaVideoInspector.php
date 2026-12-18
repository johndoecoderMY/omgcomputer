<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class MetaVideoInspector
{
    public function durationSeconds(string $path): float
    {
        $process = new Process([
            (string) config('services.ffprobe.binary', 'ffprobe'),
            '-v',
            'error',
            '-show_entries',
            'format=duration',
            '-of',
            'json',
            $path,
        ]);
        $process->setTimeout(20);

        try {
            $process->run();
        } catch (ProcessStartFailedException $exception) {
            throw new RuntimeException('Video duration validation requires FFprobe. Install FFmpeg or configure FFPROBE_BINARY.', 0, $exception);
        } catch (ProcessTimedOutException $exception) {
            throw new RuntimeException('Video duration could not be checked in time. Choose a smaller or simpler MP4 file.', 0, $exception);
        }

        $result = json_decode($process->getOutput(), true);
        $duration = $result['format']['duration'] ?? null;
        if (! $process->isSuccessful() || ! is_numeric($duration) || (float) $duration <= 0) {
            throw new RuntimeException('Could not read the duration of this MP4. Choose a valid video file.');
        }

        return (float) $duration;
    }
}
