<?php

require_once __DIR__ . "/../../lib/log/autoload.php";

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;

class LogManager{

    private Logger $logger;
    
    public function __construct ($channel) {
        $log_dir = dirname($_SERVER['DOCUMENT_ROOT']) . "/logs/";
        
        $log_file = $log_dir . "logs.log"; // testiamo? come vi pare

        // 1. Creo il logger (il "canale")
        $this->logger = new Logger($channel);

        // 2. Creo l'handler: scrive sul file a partire dal livello minimo
        $handler = new StreamHandler($log_file);

        // 3. (opzionale) Personalizzo il formato della riga
        $formatter = new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            "Y-m-d H:i:s", // formato della data
            false,          // allowInlineLineBreaks
            true           // ignoreEmptyContextAndExtra
        );
        $handler->setFormatter($formatter);

        // 4. Aggancio l'handler al logger
        $this->logger->pushHandler($handler);
    }

    public function info(string $message, array $context = []): void
    {
        $context["ip"] = $_SERVER["REMOTE_ADDR"];
        $this->logger->info($message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $context["ip"] = $_SERVER["REMOTE_ADDR"];
        $this->logger->warning($message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $context["ip"] = $_SERVER["REMOTE_ADDR"];
        $this->logger->error($message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $context["ip"] = $_SERVER["REMOTE_ADDR"];
        $this->logger->debug($message, $context);
    }
}

?>


