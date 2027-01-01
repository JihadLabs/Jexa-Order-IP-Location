<?php

namespace JihadLabs\OrderVerification\Services;

use Illuminate\Support\Facades\Log;
use MaxMind\Db\Reader;
use RuntimeException;
use Throwable;

class GeoLocator
{
    private ?Reader $reader = null;

    private string $databasePath;

    public function __construct()
    {
        $this->databasePath = storage_path('app/private/jihadlabs-order-verification/city.mmdb');
    }

    public function path(): string
    {
        return $this->databasePath;
    }

    public function ensureDatabase(): void
    {
        if (is_file($this->databasePath)) {
            return;
        }

        $directory = dirname($this->databasePath);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create the private GeoIP database directory.');
        }

        $lock = fopen($this->databasePath . '.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Unable to lock the private GeoIP database.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the private GeoIP database.');
            }

            if (is_file($this->databasePath)) {
                return;
            }

            $compressedPath = dirname(__DIR__, 2) . '/data/city.mmdb.gz';
            if (! is_file($compressedPath)) {
                throw new RuntimeException('The bundled GeoIP database is missing.');
            }

            $temporaryPath = $this->databasePath . '.' . bin2hex(random_bytes(8)) . '.tmp';
            $source = gzopen($compressedPath, 'rb');
            if ($source === false) {
                throw new RuntimeException('Unable to read the bundled GeoIP database.');
            }

            $target = fopen($temporaryPath, 'xb');
            if ($target === false) {
                gzclose($source);
                throw new RuntimeException('Unable to create a temporary GeoIP database.');
            }

            try {
                $bytes = 0;
                while (! gzeof($source)) {
                    $chunk = gzread($source, 1024 * 1024);
                    if ($chunk === false || ($chunk === '' && ! gzeof($source))) {
                        throw new RuntimeException('The bundled GeoIP database archive is invalid.');
                    }
                    if ($chunk === '') {
                        break;
                    }
                    if (($bytes += strlen($chunk)) > 300 * 1024 * 1024) {
                        throw new RuntimeException('The bundled GeoIP database archive is invalid or too large.');
                    }

                    $offset = 0;
                    while ($offset < strlen($chunk)) {
                        $written = fwrite($target, substr($chunk, $offset));
                        if ($written === false || $written === 0) {
                            throw new RuntimeException('Unable to write the temporary GeoIP database.');
                        }
                        $offset += $written;
                    }
                }

                if (! gzclose($source)) {
                    throw new RuntimeException('The bundled GeoIP database archive is invalid.');
                }
                $source = null;

                if (! fflush($target)) {
                    throw new RuntimeException('Unable to flush the temporary GeoIP database.');
                }
                fclose($target);
                $target = null;

                $reader = new Reader($temporaryPath);
                try {
                    $metadata = $reader->metadata();
                    if ($metadata->nodeCount < 1000 || ! is_array($reader->get('8.8.8.8'))) {
                        throw new RuntimeException('The bundled GeoIP database failed validation.');
                    }
                } finally {
                    $reader->close();
                }

                chmod($temporaryPath, 0600);
                if (is_file($this->databasePath)) {
                    return;
                }
                if (! rename($temporaryPath, $this->databasePath)) {
                    throw new RuntimeException('Unable to install the private GeoIP database.');
                }
                chmod($this->databasePath, 0600);
            } finally {
                if (is_resource($source)) {
                    gzclose($source);
                }
                if (is_resource($target)) {
                    fclose($target);
                }
                if (is_file($temporaryPath)) {
                    unlink($temporaryPath);
                }
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array{
     *     lookup_status: string,
     *     country_code: ?string,
     *     country_name: ?string,
     *     region: ?string,
     *     city: ?string,
     *     database_release: ?string
     * }
     */
    public function lookup(string $ip): array
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return $this->emptyLocation('invalid_ip');
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return $this->emptyLocation('private_network');
        }

        try {
            $this->ensureDatabase();
            $this->reader ??= new Reader($this->databasePath);
            $record = $this->reader->get($ip);
            $metadata = $this->reader->metadata();
        } catch (Throwable $exception) {
            $this->closeReader();
            Log::warning('GeoIP lookup unavailable', [
                'type' => get_class($exception),
            ]);

            return $this->emptyLocation('unavailable');
        }

        $release = gmdate('Y-m', $metadata->buildEpoch);
        if (! is_array($record)) {
            return $this->emptyLocation('not_found', $release);
        }

        $country = is_array($record['country'] ?? null) ? $record['country'] : [];
        $city = is_array($record['city'] ?? null) ? $record['city'] : [];
        $subdivisions = is_array($record['subdivisions'] ?? null) ? $record['subdivisions'] : [];
        $region = is_array($subdivisions[0] ?? null) ? $subdivisions[0] : [];

        return [
            'lookup_status' => 'located',
            'country_code' => is_string($country['iso_code'] ?? null) ? strtoupper($country['iso_code']) : null,
            'country_name' => $this->englishName($country['names'] ?? null),
            'region' => $this->englishName($region['names'] ?? null),
            'city' => $this->englishName($city['names'] ?? null),
            'database_release' => $release,
        ];
    }

    private function englishName(mixed $names): ?string
    {
        if (! is_array($names)) {
            return null;
        }

        foreach (['en', 'en-US'] as $language) {
            if (is_string($names[$language] ?? null) && $names[$language] !== '') {
                return $names[$language];
            }
        }

        return null;
    }

    private function emptyLocation(string $status, ?string $release = null): array
    {
        return [
            'lookup_status' => $status,
            'country_code' => null,
            'country_name' => null,
            'region' => null,
            'city' => null,
            'database_release' => $release,
        ];
    }

    private function closeReader(): void
    {
        if ($this->reader !== null) {
            $this->reader->close();
            $this->reader = null;
        }
    }

    public function __destruct()
    {
        $this->closeReader();
    }
}
