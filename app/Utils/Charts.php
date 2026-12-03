<?php

namespace App\Utils;

use Illuminate\Support\HtmlString;

/**
 * Minimal replacement for the old consoletvs/charts v5 API (Charts::create(...)),
 * which is not available for Laravel 13. Only the bar chart on Highcharts is
 * supported, which is all the application uses.
 *
 * Usage (unchanged from before):
 *   $chart = Charts::create('bar', 'highcharts')->title(' ')->values([...])->labels([...]);
 *   {!! Charts::assets(['highcharts']) !!}  {!! $chart->html() !!}  {!! $chart->script() !!}
 */
class Charts
{
    protected static $templates = [
        'material' => ['#2196F3', '#F44336', '#FFC107'],
    ];

    protected static $assets = [
        'highcharts' => [
            '/plugins/chart/highchart/highcharts.js',
            '/plugins/chart/highchart/offline-exporting.js',
            '/plugins/chart/highchart/map.js',
            '/plugins/chart/highchart/data.js',
            '/plugins/chart/highchart/world.js',
        ],
    ];

    protected $id;
    protected $type;
    protected $library;
    protected $title = '';
    protected $template = 'material';
    protected $values = [];
    protected $labels = [];
    protected $elementLabel = 'Element';
    protected $width = 0;
    protected $height = 400;
    protected $legend = true;

    public function __construct($type = 'bar', $library = 'highcharts')
    {
        $this->type = $type;
        $this->library = $library;
        $this->id = 'chart_' . bin2hex(random_bytes(6));
    }

    public static function create($type = 'bar', $library = 'highcharts')
    {
        return new static($type, $library);
    }

    /**
     * <script> tags for the requested libraries.
     */
    public static function assets($libraries = [])
    {
        $html = '';
        foreach ((array) $libraries as $library) {
            foreach (static::$assets[$library] ?? [] as $path) {
                $html .= '<script src="' . e(rtrim(config('app.url'), '/') . $path) . '"></script>' . "\n";
            }
        }

        return new HtmlString($html);
    }

    /**
     * Stylesheets for the requested libraries (none are needed for highcharts).
     */
    public static function styles($libraries = [])
    {
        return new HtmlString('');
    }

    public function title($title)
    {
        $this->title = $title;

        return $this;
    }

    public function template($template)
    {
        $this->template = $template;

        return $this;
    }

    public function values($values)
    {
        $this->values = array_values((array) $values);

        return $this;
    }

    public function labels($labels)
    {
        $this->labels = array_values((array) $labels);

        return $this;
    }

    public function elementLabel($label)
    {
        $this->elementLabel = $label;

        return $this;
    }

    public function dimensions($width = 0, $height = 400)
    {
        $this->width = $width;
        $this->height = $height;

        return $this;
    }

    public function legend($legend)
    {
        $this->legend = (bool) $legend;

        return $this;
    }

    /**
     * The element the chart is rendered into.
     */
    public function html()
    {
        $style = $this->height ? 'height: ' . (int) $this->height . 'px;' : '';
        if ($this->width) {
            $style .= ' width: ' . (int) $this->width . 'px;';
        }

        return new HtmlString('<div id="' . $this->id . '" style="' . $style . '"></div>');
    }

    /**
     * The inline script that draws the chart.
     */
    public function script()
    {
        $options = [
            'colors' => static::$templates[$this->template] ?? static::$templates['material'],
            'chart' => array_filter([
                'renderTo' => $this->id,
                'height' => $this->height ?: null,
                'width' => $this->width ?: null,
                'plotBackgroundColor' => null,
                'plotBorderWidth' => null,
                'plotShadow' => false,
                'type' => 'column',
            ], function ($v, $k) {
                return $v !== null || in_array($k, ['plotBackgroundColor', 'plotBorderWidth']);
            }, ARRAY_FILTER_USE_BOTH),
            'credits' => ['enabled' => false],
            'plotOptions' => ['series' => ['colorByPoint' => true]],
            'xAxis' => [
                'title' => ['text' => ''],
                'categories' => array_map('strval', $this->labels),
            ],
            'yAxis' => ['title' => ['text' => (string) $this->elementLabel]],
            'legend' => ['enabled' => $this->legend],
            'series' => [[
                'name' => (string) $this->elementLabel,
                'data' => array_map('floatval', $this->values),
            ]],
        ];

        if (trim((string) $this->title) !== '') {
            $options['title'] = ['text' => (string) $this->title];
        }

        $json = json_encode($options, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

        // The tooltip formatter is a JS function, so it is spliced in after encoding.
        $tooltip = "function() { return this.x + '<br><span style=\"color:' + this.color + ';\">\\u25CF </span> <b>' + this.series.name + ':</b> ' + __number_f(this.y); }";
        $json = substr($json, 0, -1) . ',"tooltip":{"formatter":' . $tooltip . '}}';

        return new HtmlString(
            '<script type="text/javascript">$(function () { new Highcharts.Chart(' . $json . '); });</script>'
        );
    }
}
