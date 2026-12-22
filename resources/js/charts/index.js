import * as echarts from 'echarts/core';
import { BarChart, LineChart, SunburstChart } from 'echarts/charts';
import { AriaComponent, GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { SVGRenderer } from 'echarts/renderers';

import attendance from './attendance';
import letters from './letters';
import rating from './rating';
import tails from './tails';

echarts.use([BarChart, LineChart, SunburstChart, AriaComponent, GridComponent, LegendComponent, TooltipComponent, SVGRenderer]);

/**
 * Each module turns the plain data the server put in `data-options` into an ECharts option.
 */
const builders = { attendance, letters, rating, tails };

document.querySelectorAll('[data-chart]').forEach((element) => {
    const build = builders[element.dataset.chart];

    if (! build) {
        return;
    }

    const chart = echarts.init(element, null, { renderer: 'svg' });
    chart.setOption({ aria: { enabled: true }, ...build(JSON.parse(element.dataset.options)) });

    new ResizeObserver(() => chart.resize()).observe(element);
});
