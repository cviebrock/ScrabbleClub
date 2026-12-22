<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bingo;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HousekeepingController extends Controller
{
    public function index(): View
    {
        return view('admin.housekeeping.index', [
            'pages' => Page::query()->whereIn('uri', Page::EDITABLE)->get()->sortBy(fn (Page $page): int => array_search($page->uri, Page::EDITABLE, true))->values(),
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

        $bingos = fn () => DB::table('bingos')
            ->join('players', 'players.id', '=', 'bingos.player_id')
            ->when($year, fn ($query) => $query->whereBetween('bingos.date', Bingo::yearBounds($year)));

        $latest = $bingos()->max('bingos.date');
        $filename = 'bingos-' . ($year !== null ? "{$year}." : '') . date('Ymd', strtotime((string) ($latest ?? 'now'))) . '.csv';

        return response()->streamDownload(function () use ($bingos): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['date', 'player', 'bingo', 'phoney', 'score'], escape: '');

            foreach ($bingos()
                ->orderBy('bingos.date')->orderBy('bingos.id')
                ->select(['bingos.date', 'players.firstname', 'players.lastname', 'bingos.word', 'bingos.is_valid', 'bingos.score'])
                ->cursor() as $bingo) {
                fputcsv($out, [
                    substr((string) $bingo->date, 0, 10),
                    "{$bingo->firstname} {$bingo->lastname}",
                    strtoupper($bingo->word),
                    $bingo->is_valid ? '' : 'x',
                    $bingo->score ?? '',
                ], escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
