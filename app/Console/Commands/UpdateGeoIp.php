<?php

namespace App\Console\Commands;

use App\Support\GeoIp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Downloads DB-IP's free "IP to Country Lite" database (CC BY 4.0, updated
 * monthly) for the country column of the visitor statistics.
 */
class UpdateGeoIp extends Command
{
    protected $signature = 'visitors:update-geoip';

    protected $description = 'Download the free IP-to-country database (DB-IP Lite) for visitor statistics';

    public function handle(): int
    {
        // The new month's file appears early in the month; fall back to last month's.
        foreach ([now(), now()->subMonthNoOverflow()] as $month) {
            $url = 'https://download.db-ip.com/free/dbip-country-lite-' . $month->format('Y-m') . '.mmdb.gz';
            try {
                $response = Http::timeout(120)->get($url);
            } catch (\Throwable $e) {
                $this->warn('Download failed: ' . $e->getMessage());
                continue;
            }
            if (!$response->successful()) {
                continue;
            }

            $data = @gzdecode($response->body());
            if ($data === false || strlen($data) < 100_000) {
                $this->error('The downloaded file is not a valid database.');

                return self::FAILURE;
            }

            @mkdir(dirname(GeoIp::path()), 0775, true);
            $tmp = GeoIp::path() . '.tmp';
            file_put_contents($tmp, $data);
            rename($tmp, GeoIp::path());
            GeoIp::reset();
            $this->info('Country database updated (' . $month->format('Y-m') . ').');

            return self::SUCCESS;
        }

        $this->error('Could not download the country database. Visitor countries stay empty until it works.');

        return self::FAILURE;
    }
}
