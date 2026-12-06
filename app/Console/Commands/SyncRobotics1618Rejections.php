<?php

namespace App\Console\Commands;

use App\Services\Robotics1618RejectionSummarySync;
use App\Services\Robotics1618Source;
use Illuminate\Console\Command;

class SyncRobotics1618Rejections extends Command
{
    protected $signature = 'robotics1618:sync-rejections';

    protected $description = 'Sync per-worker rejection reason summaries (AutoQA & Processing) from 1618 data.json';

    public function handle(Robotics1618Source $source, Robotics1618RejectionSummarySync $sync): int
    {
        $this->info('Mengambil metadata data.json dari 1618...');
        $metadata = $source->metadata();
        $count = $sync->syncFromMetadata($metadata);
        $this->info("Selesai: {$count} ringkasan rejection worker disinkronkan.");

        return self::SUCCESS;
    }
}
