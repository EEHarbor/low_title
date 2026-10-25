<?php

namespace Low\Title;

require_once __DIR__ . '/autoload.php';

// Retain the campaign helper entrypoint while storage callers load their adjacent member directly.
\class_alias(FluxCapacitor\Conduit\SerializedData::class, __NAMESPACE__ . '\\SerializedData');
