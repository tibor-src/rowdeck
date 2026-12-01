<?php

namespace App\Desktop;

use Native\Desktop\Windows\Window;

final class MainWindow
{
    public const TITLE_BAR_STYLE = 'hiddenInset';

    public const TRAFFIC_LIGHT_X = 16;

    public const TRAFFIC_LIGHT_Y = 16;

    public static function apply(Window $window): Window
    {
        return $window
            ->width(1400)
            ->height(900)
            ->minWidth(960)
            ->minHeight(640)
            ->titleBarHiddenInset()
            ->trafficLightPosition(self::TRAFFIC_LIGHT_X, self::TRAFFIC_LIGHT_Y)
            ->rememberState();
    }
}
