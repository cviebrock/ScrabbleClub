const formatDate = (value) => new Date(value).toLocaleDateString('en-CA', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });

/**
 * A player's club rating after each night, with the rating they performed at.
 * Data: { points: [[ 'YYYY-MM-DD', rating, performance ], ...], min?: 'YYYY-MM-DD', max?: 'YYYY-MM-DD' }
 */
export default ({ points, min = null, max = null }) => ({
    color: ['#0284c7', '#cc6600'],
    grid: { left: 48, right: 16, top: 24, bottom: 32 },
    tooltip: {
        trigger: 'axis',
        formatter: (params) => `${formatDate(params[0].value[0])}<br>${params.map((p) => `${p.seriesName}: ${p.value[1]}`).join('<br>')}`,
    },
    xAxis: { type: 'time', min, max },
    yAxis: { type: 'value', scale: true },
    series: [
        {
            name: 'Club Rating',
            type: 'line',
            symbolSize: 4,
            areaStyle: { opacity: 0.25 },
            data: points.map(([date, rating]) => [date, rating]),
        },
        {
            name: 'Performance Rating',
            type: 'line',
            symbol: 'none',
            lineStyle: { width: 1 },
            data: points.map(([date, , performance]) => [date, performance]),
        },
    ],
});
