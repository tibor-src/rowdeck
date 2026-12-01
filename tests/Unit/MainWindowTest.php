<?php

use App\Desktop\MainWindow;
use Native\Desktop\Windows\Window;

it('hides the native title bar and keeps traffic lights inset', function () {
    $config = MainWindow::apply(new Window('main'))->toArray();

    expect($config['titleBarStyle'])->toBe(MainWindow::TITLE_BAR_STYLE)
        ->and($config['frame'])->toBeTrue()
        ->and($config['windowButtonVisibility'])->toBeTrue()
        ->and($config['trafficLightPosition'])->toBe([
            'x' => MainWindow::TRAFFIC_LIGHT_X,
            'y' => MainWindow::TRAFFIC_LIGHT_Y,
        ])
        ->and($config['width'])->toBe(1400)
        ->and($config['height'])->toBe(900)
        ->and($config['minWidth'])->toBe(960)
        ->and($config['minHeight'])->toBe(640)
        ->and($config['rememberState'])->toBeTrue();
});
