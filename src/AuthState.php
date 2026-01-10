<?php

declare(strict_types=1);

namespace SessionForge;

/**
 * The authoritative result of checking whether a session is usable.
 */
enum AuthState
{
    /** A valid, usable authenticated session exists right now. */
    case Authenticated;

    /** We were authenticated, but the session has expired / been invalidated. */
    case Expired;

    /** No session exists; a full login is required. */
    case Unauthenticated;

    /** State could not be determined — treat as transient, do not re-auth blindly. */
    case Unknown;
}
