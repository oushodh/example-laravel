<?php

namespace App\Exceptions;

use RuntimeException;

/** The API gave no usable answer. The message is safe to show to a visitor. */
class OushodhUnavailable extends RuntimeException {}
