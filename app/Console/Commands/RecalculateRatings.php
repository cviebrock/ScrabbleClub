<?php

namespace App\Console\Commands;

use App\Actions\UpdateRatingsForDate;
use App\Models\Game;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

#[Signature('ratings:recalculate
    {--from= : The first date to recalculate, as YYYY-MM-DD (default: the first night with games)}')]
#[Description('Recalculate every rating from a date onwards, using only complete games')]
class RecalculateRatings extends Command
{
    public function handle(UpdateRatingsForDate $updateRatings): int
    {
        $from = $this->option('from');

        if ($from !== null && Validator::make(['from' => $from], ['from' => ['date_format:Y-m-d']])->fails()) {
            $this->error('The --from date must be written as YYYY-MM-DD.');

            return self::FAILURE;
        }

        $from ??= Game::query()->min('date');

        if ($from === null) {
            $this->info('There are no games, so there is nothing to rate.');

            return self::SUCCESS;
        }

        $nights = $updateRatings->handle(Carbon::parse($from));

        $this->info("Recalculated ratings for {$nights} nights, from {$from}.");

        return self::SUCCESS;
    }
}
