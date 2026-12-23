<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bingo;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HousekeepingController extends Controller
{
    public function index(): View
    {
        return view('admin.housekeeping.index', [
            'pages' => Page::query()->whereIn('uri', Page::EDITABLE)->get()->sortBy(fn (Page $page): int => array_flip(Page::EDITABLE)[$page->uri])->values(),
            'years' => DB::table('bingos')
                ->selectRaw('distinct extract(year from date)::int as year')
                ->orderByDesc('year')
                ->pluck('year'),
        ]);
    }

    /**
     * Every bingo, or just those of one year, as a CSV file for spreadsheets.
     */
    public function exportBingos(?int $year = null): StreamedResponse
    {
        abort_if($year !== null && ($year < config('scrabble.first_year') || $year > config('scrabble.current_year')), 404);

        $bingos = fn (): Builder => Bingo::query()->when($year, fn (Builder $query) => $query->inYear($year));

        $latest = $bingos()->max('date');
        $filename = 'bingos-' . ($year !== null ? "{$year}." : '') . Carbon::parse((string) ($latest ?? 'now'))->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($bingos): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                throw new RuntimeException('Unable to open the output stream.');
            }

            fputcsv($out, ['date', 'player', 'bingo', 'phoney', 'score'], escape: '');

            foreach ($bingos()->with('player:id,firstname,lastname')->orderBy('date')->orderBy('id')->lazy() as $bingo) {
                fputcsv($out, [
                    $bingo->date->toDateString(),
                    $bingo->player->full_name,
                    $bingo->word,
                    $bingo->is_valid ? '' : 'x',
                    $bingo->score ?? '',
                ], escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
