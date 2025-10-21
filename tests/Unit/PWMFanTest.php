<?php

use DeptOfScrapyardRobotics\PWM\Fans\PWMFan;
use Pwm\Pwm;
use Pwm\Exception as PwmException;

beforeEach(function () {
    // Note: These tests require the PWM extension to be loaded
    // and a valid PWM device path for integration tests
});

describe('PWMFan Construction', function () {
    it('can be instantiated with device path', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        expect($fan)->toBeInstanceOf(PWMFan::class)
            ->and($fan->getSpeed())->toBe(0.0)
            ->and($fan->isRunning())->toBeFalse();
    });

    it('accepts custom frequency', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0', 2000);
        
        expect($fan)->toBeInstanceOf(PWMFan::class);
    });
});

describe('PWMFan Speed Control', function () {
    it('sets speed within valid range', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(50.0);
        
        expect($fan->getSpeed())->toBe(50.0)
            ->and($fan->isRunning())->toBeTrue();
    });

    it('rejects speed below 0', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(-10.0);
    })->throws(InvalidArgumentException::class);

    it('rejects speed above 100', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(150.0);
    })->throws(InvalidArgumentException::class);

    it('returns itself for method chaining', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $result = $fan->setSpeed(50.0);
        
        expect($result)->toBe($fan);
    });

    it('turns off when speed is set to 0', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(50.0);
        expect($fan->isRunning())->toBeTrue();
        
        $fan->setSpeed(0.0);
        expect($fan->isRunning())->toBeFalse()
            ->and($fan->getSpeed())->toBe(0.0);
    });
});

describe('PWMFan On/Off Control', function () {
    it('turns on at last known speed', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(75.0);
        $fan->off();
        
        expect($fan->isRunning())->toBeFalse()
            ->and($fan->getSpeed())->toBe(0.0);
        
        $fan->on();
        
        expect($fan->isRunning())->toBeTrue()
            ->and($fan->getSpeed())->toBe(75.0);
    });

    it('turns off successfully', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(50.0);
        $fan->off();
        
        expect($fan->isRunning())->toBeFalse()
            ->and($fan->getSpeed())->toBe(0.0);
    });

    it('returns itself for chaining', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $result = $fan->on();
        expect($result)->toBe($fan);
        
        $result = $fan->off();
        expect($result)->toBe($fan);
    });
});

describe('PWMFan Presets', function () {
    it('sets low preset (25%)', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setPreset('low');
        
        expect($fan->getSpeed())->toBe(25.0);
    });

    it('sets medium preset (50%)', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setPreset('medium');
        
        expect($fan->getSpeed())->toBe(50.0);
    });

    it('sets high preset (75%)', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setPreset('high');
        
        expect($fan->getSpeed())->toBe(75.0);
    });

    it('sets full preset (100%)', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setPreset('full');
        
        expect($fan->getSpeed())->toBe(100.0);
    });

    it('sets off preset (0%)', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(50.0);
        $fan->setPreset('off');
        
        expect($fan->getSpeed())->toBe(0.0)
            ->and($fan->isRunning())->toBeFalse();
    });

    it('rejects invalid preset', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setPreset('turbo');
    })->throws(InvalidArgumentException::class);

    it('handles case-insensitive presets', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setPreset('HIGH');
        
        expect($fan->getSpeed())->toBe(75.0);
    });
});

describe('PWMFan Status', function () {
    it('returns complete status information', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(60.0);
        $status = $fan->getStatus();
        
        expect($status)->toBeArray()
            ->toHaveKeys(['enabled', 'speed', 'lastSpeed', 'frequency', 'dutyCycle', 'devicePath'])
            ->and($status['speed'])->toBe(60.0)
            ->and($status['enabled'])->toBeBool()  // Can be true or false depending on hardware state
            ->and($status['devicePath'])->toBe('/sys/class/pwm/pwmchip3/pwm0');
    });
});

describe('PWMFan Ramping', function () {
    it('ramps up from current speed', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(25.0);
        $fan->rampUp(75.0, 100, 5); // 100ms, 5 steps
        
        expect($fan->getSpeed())->toBe(75.0);
    });

    it('ramps down to target speed', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(80.0);
        $fan->rampDown(30.0, 100, 5); // 100ms, 5 steps
        
        expect($fan->getSpeed())->toBe(30.0);
    });

    it('returns itself for chaining', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $result = $fan->rampUp(50.0, 100, 5);
        
        expect($result)->toBe($fan);
    });
});

describe('PWMFan Pulsing', function () {
    it('pulses between speeds', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->pulse(30.0, 70.0, 2, 100); // 2 cycles, 100ms each
        
        // After pulsing, speed should be at low end
        expect($fan->getSpeed())->toBe(30.0);
    });

    it('returns itself for chaining', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $result = $fan->pulse(40.0, 60.0, 1, 100);
        
        expect($result)->toBe($fan);
    });
});

describe('PWMFan Temperature Control', function () {
    it('turns off below minimum temperature', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->setSpeed(50.0);
        $fan->autoControl(35.0, 40.0, 80.0, 25.0);
        
        expect($fan->isRunning())->toBeFalse()
            ->and($fan->getSpeed())->toBe(0.0);
    });

    it('runs at 100% above maximum temperature', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->autoControl(85.0, 40.0, 80.0, 25.0);
        
        expect($fan->getSpeed())->toBe(100.0);
    });

    it('interpolates speed between min and max temp', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        // At midpoint (60°C between 40-80), should be around 62.5% 
        // (25% + (75% range / 2))
        $fan->autoControl(60.0, 40.0, 80.0, 25.0);
        
        expect($fan->getSpeed())->toBeGreaterThan(25.0)
            ->and($fan->getSpeed())->toBeLessThan(100.0);
    });

    it('returns itself for chaining', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $result = $fan->autoControl(50.0, 40.0, 80.0, 25.0);
        
        expect($result)->toBe($fan);
    });
});

describe('PWMFan Temperature Reading', function () {
    it('reads CPU temperature from thermal zone', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        // Skip if thermal zone doesn't exist
        if (!file_exists('/sys/class/thermal/thermal_zone0/temp')) {
            $this->markTestSkipped('Thermal zone 0 not available');
        }
        
        $temp = $fan->getCPUTemp(0);
        
        expect($temp)->toBeFloat()
            ->and($temp)->toBeGreaterThan(0.0)
            ->and($temp)->toBeLessThan(150.0); // Reasonable CPU temp range
    });

    it('throws exception for non-existent thermal zone', function () {
        $fan = new PWMFan('/sys/class/pwm/pwmchip3/pwm0');
        
        $fan->getCPUTemp(999);
    })->throws(RuntimeException::class);
});

