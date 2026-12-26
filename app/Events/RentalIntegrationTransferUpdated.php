<?php

namespace App\\Events;

use Illuminate\\Broadcasting\\InteractsWithSockets;
use Illuminate\\Broadcasting\\PrivateChannel;
use Illuminate\\Contracts\\Broadcasting\\ShouldBroadcastNow;
use Illuminate\\Foundation\\Events\\Dispatchable;
use Illuminate\\Queue\\SerializesModels;

class RentalIntegrationTransferUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $transferId,
        public int $divisionId,
        public string $direction,
        public string $status
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('integration.division.'.$this->divisionId)];
    }

    public function broadcastAs(): string
    {
        return 'integration.transfer.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'transfer_id' => $this->transferId,
            'division_id' => $this->divisionId,
            'direction' => $this->direction,
            'status' => $this->status,
        ];
    }
}
