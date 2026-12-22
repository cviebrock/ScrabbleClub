/**
 * How often each letter appears in bingos, against its share of the tile bag.
 * Data: { letters: ['A', ...], frequency: [percent, ...], tiles: [percent, ...] }
 */
export default ({ letters, frequency, tiles }) => ({
    color: ['#0284c7', '#cc6600'],
    grid: { left: 48, right: 16, top: 32, bottom: 28 },
    legend: { top: 0 },
    tooltip: { trigger: 'axis', valueFormatter: (value) => `${Number(value).toFixed(1)}%` },
    xAxis: { type: 'category', data: letters },
    yAxis: { type: 'value', name: 'Frequency (%)', min: 0 },
    series: [
        { name: 'Bingo letter frequency', type: 'bar', data: frequency },
        { name: 'Tile distribution', type: 'line', symbol: 'none', lineStyle: { type: 'dashed', width: 1 }, data: tiles },
    ],
});
