<?php

use Illuminate\Support\Facades\Broadcast;

// Kanal privat per tenant: hanya user dengan tenant_id sama yang boleh subscribe.
Broadcast::channel('tenant.{tenantId}', fn ($user, $tenantId) => (int) $user->tenant_id === (int) $tenantId);
