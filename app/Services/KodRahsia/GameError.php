<?php

namespace App\Services\KodRahsia;

use RuntimeException;

/**
 * A rejected player action. The message is a short code the client translates (e.g. 'onBoard').
 */
class GameError extends RuntimeException {}
