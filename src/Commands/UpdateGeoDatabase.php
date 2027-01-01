<?php

namespace JihadLabs\OrderVerification\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use JihadLabs\OrderVerification\Services\GeoLocator;
use MaxMind\Db\Reader;
use RuntimeException;
use Throwable;

class UpdateGeoDatabase extends Command
{
    protected $signature = 'jihadlabs:geoip-update';
    protected $description = 'Update the private offline DB-IP Lite city database (no customer IPs are sent).';

    public function handle(GeoLocator $geo): int
    {
        $directory = dirname($geo->path());
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $month = gmdate('Y-m');
        $compressed = $directory . '/download-' . bin2hex(random_bytes(8)) . '.gz';
        $temporary = $compressed . '.mmdb';
        $source = $target = null;
        try {
            Http::connectTimeout(10)->timeout(180)->withOptions(['sink' => $compressed])
                ->get('https://download.db-ip.com/free/dbip-city-lite-' . $month . '.mmdb.gz')->throw();
            if (filesize($compressed) > 150 * 1024 * 1024) {
                throw new RuntimeException('Database download is unexpectedly large.');
            }
            $source = gzopen($compressed, 'rb');
            $target = fopen($temporary, 'wb');
            $bytes = 0;
            while (! gzeof($source)) {
                $chunk = gzread($source, 1024 * 1024);
                if ($chunk === false || ($bytes += strlen($chunk)) > 300 * 1024 * 1024) {
                    throw new RuntimeException('Invalid database archive.');
                }
                fwrite($target, $chunk);
            }
            gzclose($source); $source = null;
            fclose($target); $target = null;
            $reader = new Reader($temporary);
            $metadata = $reader->metadata();
            if ($metadata->nodeCount < 1000 || ! $reader->get('8.8.8.8')) {
                $reader->close();
                throw new RuntimeException('Database validation failed.');
            }
            $reader->close();
            chmod($temporary, 0600);
            rename($temporary, $geo->path());
            $this->info('Offline city database updated: ' . gmdate('Y-m', $metadata->buildEpoch));
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Update failed; previous database retained. ' . $exception->getMessage());
            return self::FAILURE;
        } finally {
            if (is_resource($source)) gzclose($source);
            if (is_resource($target)) fclose($target);
            if (is_file($compressed)) unlink($compressed);
            if (is_file($temporary)) unlink($temporary);
        }
    }
}
