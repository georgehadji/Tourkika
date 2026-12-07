<?php
namespace Linchpin\Policies;

defined('ABSPATH') || exit;

/**
 * Linchpin policy contract
 */
abstract class BasePolicy {
    abstract public function validateInvariant(): bool;
}
