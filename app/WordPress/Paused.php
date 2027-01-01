<?php

namespace App\WordPress;

use Exception;

/** Adımın süresi doldu; kayıt bir sonraki adımda baştan ele alınır. */
class Paused extends Exception {}
