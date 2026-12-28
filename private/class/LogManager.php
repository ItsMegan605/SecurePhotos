<?php

require_once dirname($_SERVER['DOCUMENT_ROOT']) . "/lib/log/autoload.php";

$utility_folder = __DIR__ . "/../utility";
require_once $utility_folder . "/log_utilities.php";

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;

// Wrapper around Monolog: everything goes to logs/logs.log, the channel says who wrote it
class LogManager{

    // longer strings get cut
    private const MAX_FIELD_LENGTH = 200;
    private Logger $logger;
    
    public function __construct ($channel) {
        $log_dir = dirname($_SERVER['DOCUMENT_ROOT']) . "/logs/";
        
        $log_file = $log_dir . "logs.log";

        $this->logger = new Logger($channel);

        // writes to the file
        $handler = new StreamHandler($log_file);

        // one line per event: [date] channel.LEVEL: message {context}
        $formatter = new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            "Y-m-d H:i:s",  
            false,          // no line breaks, malicious input can't fake a new log line
            true            // hide empty context
        );
        $handler->setFormatter($formatter);

        $this->logger->pushHandler($handler);
    }

    // Adds user, method, URL and IP to the context, then cuts long strings recursively
    private function prepareContext(array $context, bool $add_user_info = true): array
    {
        if($add_user_info)
            $context = array_merge(fill_user_info(), $context);

        // method and URL, with "*_token" values hidden so email link tokens stay out of the log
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

    // No user info here
    // prevents recursive log writes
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