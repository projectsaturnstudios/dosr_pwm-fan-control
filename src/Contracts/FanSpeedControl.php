<?php

namespace DeptOfScrapyardRobotics\PWM\Fans\Contracts;

interface FanSpeedControl
{
    /**
     * Turn the fan on at default or last known speed
     *
     * @return static
     */
    public function on(): static;

    /**
     * Turn the fan off (disable PWM output)
     *
     * @return static
     */
    public function off(): static;

    /**
     * Set the fan speed as a percentage
     *
     * @param float $percent Speed percentage (0.0 - 100.0)
     * @return static
     */
    public function setSpeed(float $percent): static;

    /**
     * Get the current fan speed percentage
     *
     * @return float Current speed (0.0 - 100.0)
     */
    public function getSpeed(): float;

    /**
     * Check if the fan is currently running
     *
     * @return bool True if fan is enabled
     */
    public function isRunning(): bool;

    /**
     * Get detailed fan status
     *
     * @return array Status information including enabled, speed, frequency
     */
    public function getStatus(): array;
}