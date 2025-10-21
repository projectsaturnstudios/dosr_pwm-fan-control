#!/usr/bin/env php
<?php
/**
 * Example 2: Temperature-Based Fan Control
 * 
 * This example demonstrates automatic fan speed control based on temperature:
 * - Reading CPU temperature
 * - Automatic speed adjustment
 * - Temperature monitoring loop
 * - Custom temperature thresholds
 * 
 * Hardware Setup:
 * - PWM fan connected to /sys/class/pwm/pwmchip3/pwm0
 * - CPU with accessible thermal zone (/sys/class/thermal/thermal_zone0/temp)
 * 
 * Usage: sudo php 02_temperature_control.php [monitor_seconds]
 */

require __DIR__ . '/../vendor/autoload.php';

use DeptOfScrapyardRobotics\PWM\Fans\PWMFan;

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║       🌡️  PWM FAN - TEMPERATURE CONTROL 🌡️                ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Configuration
const FAN_DEVICE = '/sys/class/pwm/pwmchip3/pwm0';
const THERMAL_ZONE = 0;
const MIN_TEMP = 40.0;  // Fan off below this
const MAX_TEMP = 80.0;  // Fan at 100% above this
const MIN_SPEED = 25.0; // Minimum fan speed when active

$monitorSeconds = isset($argv[1]) ? (int)$argv[1] : 30;

try {
    // Initialize fan controller
    echo "🔧 Initializing fan controller...\n";
    $fan = new PWMFan(FAN_DEVICE);
    echo "  ✓ Fan initialized on " . FAN_DEVICE . "\n\n";

    // ═══════════════════════════════════════════════════════════════
    // Part 1: Single Temperature Check
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 1: Single Temperature Check\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    $currentTemp = $fan->getCPUTemp(THERMAL_ZONE);
    echo "  Current CPU temperature: " . round($currentTemp, 2) . "°C\n";
    echo "  Temperature thresholds:\n";
    echo "    Min (fan off): " . MIN_TEMP . "°C\n";
    echo "    Max (100% speed): " . MAX_TEMP . "°C\n";
    echo "    Min speed when active: " . MIN_SPEED . "%\n\n";

    // Apply auto control once
    echo "  Applying automatic control...\n";
    $fan->autoControl($currentTemp, MIN_TEMP, MAX_TEMP, MIN_SPEED);
    echo "  Fan speed set to: " . $fan->getSpeed() . "%\n";
    echo "  Fan running: " . ($fan->isRunning() ? 'Yes' : 'No') . "\n\n";

    sleep(3);

    // ═══════════════════════════════════════════════════════════════
    // Part 2: Temperature Monitoring Loop
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 2: Temperature Monitoring ({$monitorSeconds}s)\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Starting temperature monitoring loop...\n";
    echo "  Press Ctrl+C to stop early\n\n";
    echo "  Time  | Temp (°C) | Fan Speed | Status\n";
    echo "  ------|-----------|-----------|-------\n";

    $startTime = time();
    $iteration = 0;

    while ((time() - $startTime) < $monitorSeconds) {
        $currentTemp = $fan->getCPUTemp(THERMAL_ZONE);
        $fan->autoControl($currentTemp, MIN_TEMP, MAX_TEMP, MIN_SPEED);
        
        $elapsed = str_pad((string)(time() - $startTime), 4, ' ', STR_PAD_LEFT);
        $temp = str_pad(number_format($currentTemp, 1), 9, ' ', STR_PAD_LEFT);
        $speed = str_pad(number_format($fan->getSpeed(), 1) . '%', 9, ' ', STR_PAD_LEFT);
        $status = $fan->isRunning() ? 'ON ' : 'OFF';
        
        echo "  {$elapsed}s |{$temp} |{$speed} | {$status}\n";
        
        sleep(2); // Check every 2 seconds
        $iteration++;
    }

    echo "\n  Monitoring complete. {$iteration} temperature checks performed.\n";

    // ═══════════════════════════════════════════════════════════════
    // Part 3: Custom Temperature Scenarios
    // ═══════════════════════════════════════════════════════════════
    echo "\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 3: Custom Temperature Scenarios\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Testing different temperature scenarios:\n\n";

    $scenarios = [
        ['temp' => 35.0, 'desc' => 'Cool (below threshold)'],
        ['temp' => 50.0, 'desc' => 'Warm (moderate)'],
        ['temp' => 65.0, 'desc' => 'Hot (high speed)'],
        ['temp' => 85.0, 'desc' => 'Very hot (max speed)'],
    ];

    foreach ($scenarios as $scenario) {
        echo "  Scenario: {$scenario['desc']} - {$scenario['temp']}°C\n";
        $fan->autoControl($scenario['temp'], MIN_TEMP, MAX_TEMP, MIN_SPEED);
        echo "    → Fan speed: " . $fan->getSpeed() . "%\n";
        echo "    → Status: " . ($fan->isRunning() ? 'Running' : 'Stopped') . "\n\n";
    }

    // ═══════════════════════════════════════════════════════════════
    // Part 4: Final Status and Cleanup
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 4: Final Status\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    $finalTemp = $fan->getCPUTemp(THERMAL_ZONE);
    echo "  Final CPU temperature: " . round($finalTemp, 2) . "°C\n";
    echo "  Final fan speed: " . $fan->getSpeed() . "%\n";
    echo "  Fan status: " . ($fan->isRunning() ? 'Running' : 'Stopped') . "\n";

    echo "\n  Returning fan to automatic control for current temperature...\n";
    $fan->autoControl($finalTemp, MIN_TEMP, MAX_TEMP, MIN_SPEED);
    echo "  Fan will continue running at: " . $fan->getSpeed() . "%\n";

    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║          ✨ TEMPERATURE CONTROL COMPLETE ✨               ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";
    echo "💡 Tip: Run with 'sudo php 02_temperature_control.php 60'\n";
    echo "   to monitor for 60 seconds instead of 30.\n\n";

} catch (\Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "   Code: " . $e->getCode() . "\n";
    exit(1);
}

