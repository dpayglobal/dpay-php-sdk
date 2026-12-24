<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectRequestor;

/**
 * Consents a new seller has to accept.
 */
final class ConsentService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Current consents for new sellers. Show them, then pass the accepted IDs in `consents` of onboarding->create().
     *
     * @param string|null $channel your channel key; needed only when your channels have different consents
     */
    public function list(?string $channel = null): ConsentList
    {
        return ConsentList::fromArray($this->api->get('/consents', ['channel' => $channel]));
    }
}
