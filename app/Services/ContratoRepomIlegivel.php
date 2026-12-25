<?php

namespace App\Services;

use RuntimeException;

/** O PDF enviado não é um contrato Repom legível; a mensagem é mostrada ao usuário. */
class ContratoRepomIlegivel extends RuntimeException {}
