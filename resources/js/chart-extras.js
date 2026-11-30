// The ECharts chart types and components beyond Caelrik's own chart types, for charts whose
// Chart::options() use them: a chunk of its own, loaded only by those charts (chart.js).
import {
  BoxplotChart,
  CandlestickChart,
  FunnelChart,
  GaugeChart,
  HeatmapChart,
  SankeyChart,
  SunburstChart,
  TreemapChart,
} from 'echarts/charts';
import {
  CalendarComponent,
  DataZoomComponent,
  DatasetComponent,
  MarkAreaComponent,
  MarkLineComponent,
  MarkPointComponent,
  PolarComponent,
  ToolboxComponent,
  TransformComponent,
  VisualMapComponent,
} from 'echarts/components';
import { use } from 'echarts/core';
import { UniversalTransition } from 'echarts/features';

use([
  HeatmapChart, TreemapChart, SunburstChart, FunnelChart, SankeyChart, CandlestickChart, BoxplotChart, GaugeChart,
  CalendarComponent, DataZoomComponent, DatasetComponent, MarkAreaComponent, MarkLineComponent, MarkPointComponent,
  PolarComponent, ToolboxComponent, TransformComponent, VisualMapComponent,
  UniversalTransition,
]);
