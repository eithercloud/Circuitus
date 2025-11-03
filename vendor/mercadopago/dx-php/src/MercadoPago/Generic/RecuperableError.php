<?php

namespace MercadoPago;

class RecuperableError {

    public $message = "";
    public $status = "";
    public $error = "";

    public $causes = [];

    function __construct($message, $error, $status) {
        $this->message = $message;
        $this->status = $status;
        $this->error = $error;

        $this->logError("Error creado: {$this->error} | Status: {$this->status} | Message: {$this->message}");
    }

    public function add_cause($code, $description) {
        $error_cause = new ErrorCause();
        $error_cause->code = $code;
        $error_cause->description = $description;
        array_push($this->causes, $error_cause);

        $this->logError("Causa agregada - Código: $code | Descripción: $description");
    }

    public function proccess_causes($causes){
        if(isset($causes['code']) && isset($causes['description'])){
            $this->add_cause($causes['code'], $causes['description']);
        } else {
            foreach ($causes as $cause){
                if (is_array($cause) && (!isset($cause['code']) && !isset($cause['description']))) {
                    $this->proccess_causes($cause);
                } else {
                    $this->add_cause($cause['code'], $cause['description']);
                }
            }
        }
    }

    public function __toString() {
        return $this->error . ": " . $this->message;
    }

    private function logError($mensaje) {
        $logFile = __DIR__ . '/mercadopago_errors.log';  // Guarda el log en el mismo directorio
        $fecha = date("Y-m-d H:i:s");
        $log = "[$fecha] $mensaje" . PHP_EOL;

        file_put_contents($logFile, $log, FILE_APPEND);
    }
}

class ErrorCause {
    public $code;
    public $description;
}
