/**
 * A tiny sparkline of how many players came on each night.
 * Data: { points: [[ 'YYYY-MM-DD', players ], ...] }
 */
export default ({ points }) => ({
    color: ['#0284c7'],
    grid: { left: 0, right: 0, top: 2, bottom: 2 },
    tooltip: {
        trigger: 'axis',
        confine: true,
        formatter: (params) => `${new Date(params[0].value[0]).toLocaleDateString('en-CA', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })}: ${params[0].value[1]}`,
    },
    xAxis: { type: 'time', show: false },
    yAxis: { type: 'value', show: false, min: 0 },
    series: [{ type: 'line', smooth: 0.8, smoothMonotone: 'x', symbol: 'none', lineStyle: { width: 1.5 }, areaStyle: { opacity: 0.25 }, data: points }],
});
