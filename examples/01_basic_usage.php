#!/usr/bin/env php
<?php
/**
 * Example 1: Basic Fan Control
 * 
 * This example demonstrates the core PWMFan functionality:
 * - Initialization
 * - Basic on/off control
 * - Speed control (percentage)
 * - Speed presets
 * - Status checking
 * 
 * Hardware Setup:
 * - PWM fan connected to /sys/class/pwm/pwmchip3/pwm0
 * 
 * Usage: sudo php 01_basic_usage.php
 */

require __DIR__ . '/../vendor/autoload.php';

use DeptOfScrapyardRobotics\PWM\Fans\PWMFan;

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║           🌀 PWM FAN CONTROL - BASIC USAGE 🌀             ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Configuration
const FAN_DEVICE = '/sys/class/pwm/pwmchip3/pwm0';

try {
    // Initialize fan controller
    echo "🔧 Initializing fan controller...\n";
    $fan = new PWMFan(FAN_DEVICE);
    echo "  ✓ Fan initialized on " . FAN_DEVICE . "\n\n";

    // ═══════════════════════════════════════════════════════════════
    // Part 1: Basic Speed Control
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 1: Basic Speed Control\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Setting fan to 25% speed...\n";
    $fan->setSpeed(25.0);
    echo "  Current speed: " . $fan->getSpeed() . "%\n";
    echo "  Running: " . ($fan->isRunning() ? 'Yes' : 'No') . "\n";
    sleep(3);

    echo "\n  Setting fan to 50% speed...\n";
    $fan->setSpeed(50.0);
    echo "  Current speed: " . $fan->getSpeed() . "%\n";
    sleep(3);

    echo "\n  Setting fan to 75% speed...\n";
    $fan->setSpeed(75.0);
    echo "  Current speed: " . $fan->getSpeed() . "%\n";
    sleep(3);

    echo "\n  Setting fan to 100% speed...\n";
    $fan->setSpeed(100.0);
    echo "  Current speed: " . $fan->getSpeed() . "%\n";
    sleep(3);

    // ═══════════════════════════════════════════════════════════════
    // Part 2: On/Off Control
    // ═══════════════════════════════════════════════════════════════
    echo "\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 2: On/Off Control\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Turning fan off...\n";
    $fan->off();
    echo "  Running: " . ($fan->isRunning() ? 'Yes' : 'No') . "\n";
    echo "  Current speed: " . $fan->getSpeed() . "%\n";
    sleep(2);

    echo "\n  Turning fan back on (returns to last speed)...\n";
    $fan->on();
    echo "  Running: " . ($fan->isRunning() ? 'Yes' : 'No') . "\n";
    echo "  Current speed: " . $fan->getSpeed() . "%\n";
    sleep(3);

    // ═══════════════════════════════════════════════════════════════
    // Part 3: Speed Presets
    // ═══════════════════════════════════════════════════════════════
    echo "\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 3: Speed Presets\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    $presets = ['low', 'medium', 'high', 'full'];
    
    foreach ($presets as $preset) {
        echo "  Setting preset: {$preset}...\n";
        $fan->setPreset($preset);
        echo "  Current speed: " . $fan->getSpeed() . "%\n";
        sleep(2);
    }

    // ═══════════════════════════════════════════════════════════════
    // Part 4: Status Information
    // ═══════════════════════════════════════════════════════════════
    echo "\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 4: Status Information\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    $status = $fan->getStatus();
    echo "  Detailed Fan Status:\n";
    echo "    Enabled: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
    echo "    Speed: " . $status['speed'] . "%\n";
    echo "    Last Speed: " . $status['lastSpeed'] . "%\n";
    echo "    Frequency: " . $status['frequency'] . " Hz\n";
    echo "    Duty Cycle: " . round($status['dutyCycle'], 2) . "%\n";
    echo "    Device Path: " . $status['devicePath'] . "\n";

    // Clean shutdown
    echo "\n  Shutting down fan...\n";
    $fan->setSpeed(0);

    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║               ✨ BASIC USAGE COMPLETE ✨                  ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";

} catch (\Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "   Code: " . $e->getCode() . "\n";
    exit(1);
}

