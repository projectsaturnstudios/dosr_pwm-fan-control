<?php

namespace DeptOfScrapyardRobotics\PWM\Fans;

use DeptOfScrapyardRobotics\PWM\Fans\Contracts\FanSpeedControl;
use Pwm\Pwm;
use Pwm\Exception as PwmException;

class PWMFan implements FanSpeedControl
{
    protected Pwm $pwm;
    protected float $currentSpeed = 0.0;
    protected float $lastSpeed = 50.0;
    protected int $frequency = 1000;

    public function __construct(
        protected readonly string $pwm_device_path,
        int $frequency = 1000
    ) {
        $this->frequency = $frequency;
        $this->pwm = new Pwm($this->pwm_device_path);
        $this->pwm->setFrequency($this->frequency);
    }

    /**
     * Turn the fan on at default or last known speed
     *
     * @return static
     */
    public function on(): static
    {
        return $this->setSpeed($this->lastSpeed);
    }

    /**
     * Turn the fan off (disable PWM output)
     *
     * @return static
     */
    public function off(): static
    {
        try {
            $this->pwm->disable();
            $this->currentSpeed = 0.0;
            return $this;
        } catch (PwmException $e) {
            throw new \RuntimeException("Failed to turn off fan: " . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Set the fan speed as a percentage
     *
     * @param float $percent Speed percentage (0.0 - 100.0)
     * @return static
     * @throws \InvalidArgumentException
     */
    public function setSpeed(float $percent): static
    {
        if ($percent < 0.0 || $percent > 100.0) {
            throw new \InvalidArgumentException("Speed must be between 0.0 and 100.0, got {$percent}");
        }

        try {
            if ($percent > 0.0) {
                $this->pwm->setDutyCycle($percent);
                $this->pwm->enable();
                $this->currentSpeed = $percent;
                $this->lastSpeed = $percent;
            } else {
                $this->off();
            }

            return $this;
        } catch (PwmException $e) {
            throw new \RuntimeException("Failed to set fan speed: " . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Get the current fan speed percentage
     *
     * @return float Current speed (0.0 - 100.0)
     */
    public function getSpeed(): float
    {
        return $this->currentSpeed;
    }

    /**
     * Check if the fan is currently running
     *
     * @return bool True if fan is enabled
     */
    public function isRunning(): bool
    {
        return $this->pwm->isEnabled();
    }

    /**
     * Get detailed fan status
     *
     * @return array Status information including enabled, speed, frequency
     */
    public function getStatus(): array
    {
        try {
            $pwmStatus = $this->pwm->getStatus();
            
            return [
                'enabled' => $pwmStatus['enabled'],
                'speed' => $this->currentSpeed,
                'lastSpeed' => $this->lastSpeed,
                'frequency' => $pwmStatus['frequencyHz'],
                'dutyCycle' => $pwmStatus['dutyPercent'],
                'devicePath' => $this->pwm_device_path,
            ];
        } catch (PwmException $e) {
            throw new \RuntimeException("Failed to get fan status: " . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Gradually ramp up the fan speed
     *
     * @param float $targetSpeed Target speed percentage (0.0 - 100.0)
     * @param int $duration_ms Duration in milliseconds
     * @param int $steps Number of steps for smooth ramping
     * @return static
     */
    public function rampUp(float $targetSpeed = 100.0, int $duration_ms = 2000, int $steps = 20): static
    {
        $startSpeed = $this->currentSpeed;
        $speedDiff = $targetSpeed - $startSpeed;
        $delay = (int)(($duration_ms * 1000) / $steps);

        for ($i = 1; $i <= $steps; $i++) {
            $speed = $startSpeed + ($speedDiff * ($i / $steps));
            $this->setSpeed($speed);
            usleep($delay);
        }

        return $this;
    }

    /**
     * Gradually ramp down the fan speed
     *
     * @param float $targetSpeed Target speed percentage (0.0 - 100.0)
     * @param int $duration_ms Duration in milliseconds
     * @param int $steps Number of steps for smooth ramping
     * @return static
     */
    public function rampDown(float $targetSpeed = 0.0, int $duration_ms = 2000, int $steps = 20): static
    {
        return $this->rampUp($targetSpeed, $duration_ms, $steps);
    }

    /**
     * Pulse the fan speed up and down
     *
     * @param float $lowSpeed Low speed percentage
     * @param float $highSpeed High speed percentage
     * @param int $cycles Number of pulse cycles
     * @param int $duration_ms Duration per cycle
     * @return static
     */
    public function pulse(float $lowSpeed = 30.0, float $highSpeed = 80.0, int $cycles = 3, int $duration_ms = 2000): static
    {
        $halfDuration = (int)($duration_ms / 2);

        for ($i = 0; $i < $cycles; $i++) {
            $this->rampUp($highSpeed, $halfDuration, 10);
            $this->rampDown($lowSpeed, $halfDuration, 10);
        }

        return $this;
    }

    /**
     * Temperature-based automatic fan control
     *
     * @param float $currentTemp Current temperature in Celsius
     * @param float $minTemp Minimum temperature (fan off below this)
     * @param float $maxTemp Maximum temperature (fan at 100% above this)
     * @param float $minSpeed Minimum fan speed when active
     * @return static
     */
    public function autoControl(float $currentTemp, float $minTemp = 40.0, float $maxTemp = 80.0, float $minSpeed = 25.0): static
    {
        if ($currentTemp <= $minTemp) {
            return $this->off();
        }

        if ($currentTemp >= $maxTemp) {
            return $this->setSpeed(100.0);
        }

        // Linear interpolation between minTemp and maxTemp
        $tempRange = $maxTemp - $minTemp;
        $tempDiff = $currentTemp - $minTemp;
        $speedRange = 100.0 - $minSpeed;
        $speed = $minSpeed + ($speedRange * ($tempDiff / $tempRange));

        return $this->setSpeed($speed);
    }

    /**
     * Get CPU temperature from thermal zone
     *
     * @param int $zone Thermal zone number
     * @return float Temperature in Celsius
     */
    public function getCPUTemp(int $zone = 0): float
    {
        $tempFile = "/sys/class/thermal/thermal_zone{$zone}/temp";
        
        if (!file_exists($tempFile)) {
            throw new \RuntimeException("Thermal zone {$zone} not found");
        }

        $temp = @file_get_contents($tempFile);
        
        if ($temp === false) {
            throw new \RuntimeException("Failed to read temperature from thermal zone {$zone}");
        }

        return (float)trim($temp) / 1000.0;
    }

    /**
     * Set a specific speed preset
     *
     * @param string $preset Preset name: 'off', 'low', 'medium', 'high', 'full'
     * @return static
     */
    public function setPreset(string $preset): static
    {
        $presets = [
            'off' => 0.0,
            'low' => 25.0,
            'medium' => 50.0,
            'high' => 75.0,
            'full' => 100.0,
        ];

        $preset = strtolower($preset);

        if (!isset($presets[$preset])) {
            throw new \InvalidArgumentException("Invalid preset '{$preset}'. Valid presets: " . implode(', ', array_keys($presets)));
        }

        return $this->setSpeed($presets[$preset]);
    }

    /**
     * Clean up - ensure fan is properly stopped on destruction
     */
    public function __destruct()
    {
        try {
            // Don't force off on destruct - let the user control fan state
            // Just ensure we clean up gracefully
        } catch (\Throwable $e) {
            // Silently ignore errors during cleanup
        }
    }
}