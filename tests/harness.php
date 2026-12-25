<?php
/**
 * Test harness: copies an app into a temporary folder, gives it an empty database
 * built from its schema.sql, serves it with PHP's built-in server and talks HTTP to it.
 *
 * Database settings come from TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASS and TEST_DB_SOCKET.
 * The user needs permission to create and drop databases.
 */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$failures = 0;
$passes = 0;

function check(string $name, callable $test): void
{
    global $failures, $passes;
    try {
        $test();
        $passes++;
        echo "  ok    $name\n";
    } catch (Throwable $e) {
        $failures++;
        echo "  FAIL  $name\n        " . $e->getMessage() . "\n";
    }
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function db_settings(): array
{
    return [
        'host' => getenv('TEST_DB_HOST') ?: 'localhost',
        'user' => getenv('TEST_DB_USER') ?: 'root',
        'pass' => getenv('TEST_DB_PASS') ?: '',
        'socket' => getenv('TEST_DB_SOCKET') ?: (ini_get('mysqli.default_socket') ?: ''),
    ];
}

function copy_tree(string $from, string $to): void
{
    mkdir($to);
    foreach (scandir($from) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        is_dir("$from/$item") ? copy_tree("$from/$item", "$to/$item") : copy("$from/$item", "$to/$item");
    }
}

function remove_tree(string $dir): void
{
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        is_dir("$dir/$item") ? remove_tree("$dir/$item") : unlink("$dir/$item");
    }
    rmdir($dir);
}

final class App
{
    public mysqli $db;
    public string $dir;
    private string $name;
    private string $url;
    private $server;

    public function __construct(string $source)
    {
        $settings = db_settings();
        $this->name = 'qr_test_' . bin2hex(random_bytes(4));
        $this->dir = sys_get_temp_dir() . '/' . $this->name;
        copy_tree($source, $this->dir);

        $this->db = new mysqli($settings['host'], $settings['user'], $settings['pass'], '', 3306, $settings['socket']);
        $this->db->query("CREATE DATABASE {$this->name}");
        $this->db->select_db($this->name);
        $this->db->multi_query(file_get_contents("$source/schema.sql"));
        while ($this->db->more_results()) {
            $this->db->next_result();
        }

        // The example config, pointed at the throwaway database.
        $config = file_get_contents("$source/config.php.example");
        $values = ['DB_SERVER' => $settings['host'], 'DB_USERNAME' => $settings['user'], 'DB_PASSWORD' => $settings['pass'], 'DB_NAME' => $this->name];
        foreach ($values as $key => $value) {
            $config = preg_replace_callback(
                "/define\('$key', '[^']*'\);/",
                fn () => "define('$key', " . var_export($value, true) . ');',
                $config
            );
        }
        file_put_contents("{$this->dir}/config.php", $config);

        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);

        $this->url = "http://127.0.0.1:$port";
        $this->server = proc_open(
            [PHP_BINARY, '-d', 'mysqli.default_socket=' . $settings['socket'], '-d', 'display_errors=1', '-S', "127.0.0.1:$port", '-t', $this->dir],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes
        );
        for ($i = 0; $i < 100; $i++) {
            if ($socket = @fsockopen('127.0.0.1', $port)) {
                fclose($socket);
                return;
            }
            usleep(50000);
        }
        throw new RuntimeException('The PHP server did not start');
    }

    public function close(): void
    {
        proc_terminate($this->server);
        proc_close($this->server);
        $this->db->query("DROP DATABASE {$this->name}");
        remove_tree($this->dir);
    }

    /** Runs one of the app's command-line scripts and returns [exit code, output]. */
    public function script(string $path, array $args = [], string $input = ''): array
    {
        $socket = db_settings()['socket'];
        $process = proc_open(
            [PHP_BINARY, '-d', "mysqli.default_socket=$socket", "{$this->dir}/$path", ...$args],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes
        );
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        return [proc_close($process), $output];
    }

    public function value(string $sql): mixed
    {
        $row = $this->db->query($sql)->fetch_row();
        return $row[0] ?? null;
    }

    public function client(): Client
    {
        return new Client($this->url);
    }
}

/** One browser session: keeps its own cookies and does not follow redirects. */
final class Client
{
    private CurlHandle $curl;

    public function __construct(private string $url)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => '']);
    }

    public function get(string $path): array
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($path);
    }

    public function post(string $path, array $fields): array
    {
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($fields));
        return $this->send($path);
    }

    private function send(string $path): array
    {
        curl_setopt($this->curl, CURLOPT_URL, "{$this->url}/$path");
        $response = curl_exec($this->curl);
        $size = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        preg_match('/^Location:\s*(.+?)\s*$/mi', substr($response, 0, $size), $match);
        return [
            'status' => curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'location' => $match[1] ?? '',
            'body' => substr($response, $size),
        ];
    }
}
