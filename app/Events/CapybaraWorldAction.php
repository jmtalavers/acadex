<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CapybaraWorldAction implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $petId,
        public readonly string $action,
        public readonly ?float $x = null,
        public readonly ?float $y = null,
    ) {}

    /** @return list<PresenceChannel> */
    public function broadcastOn(): array
    {
        return [new PresenceChannel('capybara-world')];
    }

    public function broadcastAs(): string
    {
        return 'capybara.world.action';
    }

    /** @return array{petId: int, action: string, x?: float, y?: float} */
    public function broadcastWith(): array
    {
        return array_filter([
            'petId' => $this->petId,
            'action' => $this->action,
            'x' => $this->x,
            'y' => $this->y,
        ], fn (mixed $value): bool => $value !== null);
    }
}
