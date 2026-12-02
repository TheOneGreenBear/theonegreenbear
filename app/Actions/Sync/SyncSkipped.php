<?php

namespace App\Actions\Sync;

use RuntimeException;

/**
 * Thrown by a sync action that deliberately didn't run, with the reason. SiteSync records it as
 * skipped (not failed) and keeps the message, so the admin page can say why.
 */
class SyncSkipped extends RuntimeException {}
