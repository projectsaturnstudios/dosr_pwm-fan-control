#!/usr/bin/env php
<?php
/**
 * Example 3: Advanced Fan Effects
 * 
 * This example demonstrates advanced fan control features:
 * - Smooth ramping (up and down)
 * - Pulsing effects
 * - Custom speed curves
 * - Coordinated effects
 * 
 * Hardware Setup:
 * - PWM fan connected to /sys/class/pwm/pwmchip3/pwm0
 * 
 * Usage: sudo php 03_advanced_effects.php
 */

require __DIR__ . '/../vendor/autoload.php';

use DeptOfScrapyardRobotics\PWM\Fans\PWMFan;

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║         ⚡ PWM FAN - ADVANCED EFFECTS ⚡                   ║\n";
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
    // Part 1: Smooth Ramping
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 1: Smooth Ramping\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Starting from 0%, ramping up to 100% over 3 seconds...\n";
    $fan->setSpeed(0);
    sleep(1);
    $fan->rampUp(100.0, 3000, 30);
    echo "  ✓ Ramp up complete. Current speed: " . $fan->getSpeed() . "%\n\n";

    sleep(1);

    echo "  Ramping down to 25% over 3 seconds...\n";
    $fan->rampDown(25.0, 3000, 30);
    echo "  ✓ Ramp down complete. Current speed: " . $fan->getSpeed() . "%\n\n";

    sleep(1);

    // ═══════════════════════════════════════════════════════════════
    // Part 2: Pulsing Effects
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 2: Pulsing Effects\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Slow pulse: 30% to 80%, 3 cycles, 2s per cycle...\n";
    $fan->pulse(30.0, 80.0, 3, 2000);
    echo "  ✓ Slow pulse complete\n\n";

    sleep(1);

    echo "  Fast pulse: 40% to 90%, 5 cycles, 1s per cycle...\n";
    $fan->pulse(40.0, 90.0, 5, 1000);
    echo "  ✓ Fast pulse complete\n\n";

    sleep(1);

    echo "  Subtle pulse: 50% to 65%, 4 cycles, 1.5s per cycle...\n";
    $fan->pulse(50.0, 65.0, 4, 1500);
    echo "  ✓ Subtle pulse complete\n\n";

    sleep(1);

    // ═══════════════════════════════════════════════════════════════
    // Part 3: Custom Speed Curves
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 3: Custom Speed Curves\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Staircase pattern (20%, 40%, 60%, 80%, 100%)...\n";
    $speeds = [20, 40, 60, 80, 100];
    foreach ($speeds as $speed) {
        $fan->setSpeed($speed);
        echo "    → {$speed}%\n";
        sleep(1);
    }
    echo "  ✓ Staircase complete\n\n";

    sleep(1);

    echo "  Wave pattern (up and down through presets)...\n";
    $wave = [25, 50, 75, 100, 75, 50, 25];
    foreach ($wave as $speed) {
        $fan->setSpeed($speed);
        echo "    → {$speed}%\n";
        usleep(500000); // 0.5 seconds
    }
    echo "  ✓ Wave complete\n\n";

    sleep(1);

    // ═══════════════════════════════════════════════════════════════
    // Part 4: Coordinated Effects
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 4: Coordinated Effects\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    echo "  Effect 1: Startup sequence...\n";
    $fan->setSpeed(0);
    echo "    → Fan off\n";
    sleep(1);
    $fan->rampUp(50.0, 2000, 20);
    echo "    → Ramped to 50%\n";
    sleep(1);
    $fan->pulse(50.0, 75.0, 2, 1500);
    echo "    → Pulsed 50-75%\n";
    echo "  ✓ Startup sequence complete\n\n";

    sleep(1);

    echo "  Effect 2: Attention getter...\n";
    for ($i = 0; $i < 3; $i++) {
        $fan->rampUp(100.0, 500, 10);
        $fan->rampDown(25.0, 500, 10);
        echo "    → Burst #{$i + 1}\n";
    }
    echo "  ✓ Attention getter complete\n\n";

    sleep(1);

    echo "  Effect 3: Cool down sequence...\n";
    $fan->setSpeed(100);
    echo "    → Starting at 100%\n";
    sleep(1);
    $fan->rampDown(50.0, 2000, 20);
    echo "    → Ramped to 50%\n";
    sleep(1);
    $fan->rampDown(0.0, 3000, 30);
    echo "    → Ramped to 0%\n";
    echo "  ✓ Cool down sequence complete\n\n";

    // ═══════════════════════════════════════════════════════════════
    // Part 5: Final Status
    // ═══════════════════════════════════════════════════════════════
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Part 5: Final Status\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    $status = $fan->getStatus();
    echo "  Final Fan Status:\n";
    echo "    Speed: " . $status['speed'] . "%\n";
    echo "    Running: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
    echo "    Last Speed: " . $status['lastSpeed'] . "%\n";

    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║           ✨ ADVANCED EFFECTS COMPLETE ✨                 ║\n";
    echo "║                                                            ║\n";
    echo "║  Demonstrated Effects:                                     ║\n";
    echo "║   ✓ Smooth ramping (up/down)                              ║\n";
    echo "║   ✓ Pulsing patterns (slow/fast/subtle)                   ║\n";
    echo "║   ✓ Custom speed curves (staircase/wave)                  ║\n";
    echo "║   ✓ Coordinated sequences (startup/attention/cooldown)    ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    echo "\n";

} catch (\Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "   Code: " . $e->getCode() . "\n";
    exit(1);
}

