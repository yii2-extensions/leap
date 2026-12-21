<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

/**
 * Holds the component IDs and tables that the runtime diagnostic inspects.
 */
final readonly class Options
{
    /**
     * @param string $session ID of the `DbSession` component.
     * @param string|null $sessionTable Session table to inspect on the connection `$sessionDb` instead of the
     * component, for a console application that does not configure the session of the web application.
     * @param string $sessionDb ID of the connection of `$sessionTable`.
     * @param string $authManager ID of the `DbManager` component.
     */
    public function __construct(
        public string $session = 'session',
        public string|null $sessionTable = null,
        public string $sessionDb = 'db',
        public string $authManager = 'authManager',
    ) {}
}
