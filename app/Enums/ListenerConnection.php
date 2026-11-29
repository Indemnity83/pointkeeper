<?php

namespace App\Enums;

/** Whether the listener holds its connection to the MQTT broker, as Settings shows it. */
enum ListenerConnection: string
{
    case Connected = 'connected';
    case Disconnected = 'disconnected';

    public static function of(bool $connected): self
    {
        return $connected ? self::Connected : self::Disconnected;
    }

    public function label(): string
    {
        return match ($this) {
            self::Connected => 'Connected',
            self::Disconnected => 'Not connected',
        };
    }
}
