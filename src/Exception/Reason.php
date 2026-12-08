<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Exception;

enum Reason: string
{
    case Authentication = 'authentication';
    case AccessDenied = 'access_denied';
    case NotFound = 'not_found';
    case RateLimited = 'rate_limited';
    case Upstream = 'upstream';
    case Connection = 'connection';
    case Transport = 'transport';
    case InvalidResponse = 'invalid_response';
    case Graphql = 'graphql';
    case InvalidArgument = 'invalid_argument';
    case Configuration = 'configuration';
}
