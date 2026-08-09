<?php

declare(strict_types=1);

namespace TheLuckyStrike\LinkFollowability;

/**
 * Where a directive was read from.
 *
 * The three sources are kept apart because they fail for different
 * operational causes. A rel token is what the publishing form did to your
 * anchor; a robots meta tag is the page author's policy for the whole page;
 * an X-Robots-Tag header is the host's policy, applied at the edge and often
 * invisible to anyone reading the HTML.
 */
enum Source: string
{
    case Rel = 'rel';
    case MetaRobots = 'meta-robots';
    case XRobotsTag = 'x-robots-tag';
}
