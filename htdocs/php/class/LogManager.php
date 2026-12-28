<?php

require_once dirname($_SERVER['DOCUMENT_ROOT']) . "/lib/log/autoload.php";

$utility_folder = __DIR__ . "/../utility";
require_once $utility_folder . "/log_utilities.php";

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;

class LogManager{

    private const MAX_FIELD_LENGTH = 200;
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

    /**
     * Shortens every string in the context (also inside nested arrays)
     * and adds the client IP.
     * If $add_user_info is true, the info of the logged user is added too (values passed by the caller have priority).
     */
    private function prepareContext(array $context, bool $add_user_info = true): array
    {
        if($add_user_info)
            $context = array_merge(fill_user_info(), $context);

        // URL e metodo della richiesta (slide 58). La query string viene ricostruita
        // oscurando i valori dei parametri che terminano in "_token": così i token dei
        // link via email (?email_token=..., ?recovery_token=...) non finiscono nel log.
        if(isset($_SERVER["REQUEST_METHOD"]))
            $context["method"] ??= $_SERVER["REQUEST_METHOD"];
        if(isset($_SERVER["REQUEST_URI"])){
            $path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? $_SERVER["REQUEST_URI"];
            $safe_query = [];
            foreach($_GET as $key => $value)
                $safe_query[$key] = (is_string($key) && str_ends_with($key, "_token")) ? "__TOKEN__" : $value;
            $context["url"] ??= empty($safe_query) ? $path : $path . "?" . http_build_query($safe_query);
        }

        array_walk_recursive($context, function (&$value) {
            if (is_string($value) && mb_strlen($value) > self::MAX_FIELD_LENGTH) {
                $value = mb_substr($value, 0, self::MAX_FIELD_LENGTH) . "...[truncated]";
            }
        });

        $context["ip"] = $_SERVER["REMOTE_ADDR"];
        return $context;
    }

    public function info(string $message, array $context = []): void
    {
        $this->logger->info($message, $this->prepareContext($context));
    }

    public function warning(string $message, array $context = []): void
    {
        $this->logger->warning($message, $this->prepareContext($context));
    }

    public function error(string $message, array $context = []): void
    {
        $this->logger->error($message, $this->prepareContext($context));
    }

    /**
     * Logs an error of the database. The user info is NOT added: reading the role requires a query,
     * so if the database is failing it would cause an infinite recursion.
     */
    public function dbError(string $message, array $context = []): void
    {
        $this->logger->error($message, $this->prepareContext($context, false));
    }

    public function debug(string $message, array $context = []): void
    {
        $this->logger->debug($message, $this->prepareContext($context));
    }
}

?>