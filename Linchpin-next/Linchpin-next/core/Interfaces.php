<?php
namespace Linchpin\Core;

defined('ABSPATH') || exit;

// Linchpin core interfaces
interface DecisionEngineInterface {
    public function evaluate(array $evidence): bool;
}
