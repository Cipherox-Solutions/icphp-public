<?php

declare(strict_types=1);

namespace Icphp\Actions;

enum OutcomeKind: string
{
    /** The action ran and returned a value. */
    case Ok = 'ok';
    /** The action ran and returned an error from its Result. */
    case Failed = 'failed';
    /** The input did not map to the action's DTO. */
    case Invalid = 'invalid';
    /** The caller is not signed in and the action needs a permission. */
    case Unauthenticated = 'unauthenticated';
    /** The caller lacks the permission, or the action has no #[Permission] or #[PublicAccess]. */
    case Denied = 'denied';
    /** The surface could not read the request, for example broken JSON. */
    case Malformed = 'malformed';
    /** No action at this address, or the method does not fit it. */
    case NotFound = 'not_found';
}
