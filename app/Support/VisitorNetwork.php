<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Who a per-visitor limit counts against.
 *
 * An IPv4 address is one visitor. An IPv6 connection gets billions of addresses (a whole /64
 * network), so those count as one; otherwise a script could use a new address for every request
 * and never reach a limit.
 */
class VisitorNetwork
{
    /** An IPv4 address written as IPv6 (::ffff:192.0.2.10) starts with these 12 bytes. */
    private const IPV4_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    public static function key(Request $request): string
    {
        $address = (string) $request->ip();
        $bytes = filter_var($address, FILTER_VALIDATE_IP) ? inet_pton($address) : '';

        if (strlen($bytes) !== 16) {
            return $address;
        }

        return str_starts_with($bytes, self::IPV4_PREFIX)
            ? inet_ntop(substr($bytes, 12))
            : inet_ntop(substr($bytes, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
