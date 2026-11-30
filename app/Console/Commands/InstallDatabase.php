<?php

namespace App\Console\Commands;

use App\Support\MongoSchema;
use Illuminate\Console\Command;

class InstallDatabase extends Command
{
    protected $signature = 'mototaxi:install-database';

    protected $description = 'Crée les collections MongoDB, leurs validateurs et leurs index (solution de secours à la migration)';

    public function handle(): int
    {
        MongoSchema::install();
        $this->info('Collections et index MongoDB créés : ' . implode(', ', MongoSchema::COLLECTIONS));

        return self::SUCCESS;
    }
}
