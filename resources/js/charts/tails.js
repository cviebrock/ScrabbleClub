/**
 * The most common endings of bingos, as rings of one, two and three final letters.
 * Data: { tree: [{ name, value?, itemStyle: { color }, children?: [...] }, ...], total }
 */
export default ({ tree, total }) => ({
    tooltip: {
        formatter: ({ name, value }) => `<strong>${name}</strong>: ${value} (${(100 * value / total).toFixed(1)}%)`,
    },
    series: [{
        type: 'sunburst',
        radius: ['8%', '98%'],
        sort: undefined,
        nodeClick: false,
        data: tree,
        label: { rotate: 'radial', minAngle: 6, color: '#fff' },
        levels: [
            {},
            { r0: '8%', r: '36%', label: { rotate: 0 } },
            { r0: '36%', r: '66%' },
            { r0: '66%', r: '98%' },
        ],
    }],
});
