<?php

declare(strict_types=1);

namespace BEAR\QueryRepositoryGraph;

use Composer\InstalledVersions;
use RuntimeException;
use Throwable;

use function array_keys;
use function array_shift;
use function count;
use function explode;
use function fwrite;
use function getcwd;
use function implode;
use function in_array;
use function is_dir;
use function is_string;
use function json_encode;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strcasecmp;
use function strlen;
use function substr;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * `qr-graph` - the declared cache graph of a BEAR.Sunday application
 *
 * `dump`, `observe` and `impact --json` print JSONL on stdout, `impact`, `dot` and `snapshot` text, `html` a page; diagnostics
 * (skipped files, warnings, errors) are JSONL on stderr.
 *
 * @psalm-import-type Node from GraphBuilder
 * @psalm-import-type Warning from DependsOnWarnings
 * @psalm-type Options = array{dir: string, method: string|null, allowUnknown: bool, failOn: list<string>, cached: bool, json: bool, editor: string|null}
 */
final class Cli
{
    private const JSON = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
    private const FLAGS = ['--allow-unknown' => 'allowUnknown', '--cached' => 'cached', '--json' => 'json'];
    public const USAGE = <<<'USAGE'
Usage:
  qr-graph dump   [--dir=src/Resource]                      one JSONL line per resource
  qr-graph impact <uri> [--method=onPut] [--allow-unknown] [--json] [--dir=src/Resource]  what invalidating <uri> (or calling its write method) reaches, as a tree; --json prints one JSONL line per reached resource
  qr-graph dot    [--cached] [--dir=src/Resource]           Graphviz view; --cached keeps the cached resources, what they embed and depend on, and the writes that invalidate them
  qr-graph html   [--editor=phpstorm] [--dir=src/Resource]  the dot --cached picture as one HTML page (needs Graphviz dot), with the declarations that reach no cache listed below it; click a resource to light what invalidates it and what it invalidates; --editor=phpstorm links each file:line to the file on this machine; --cached is accepted and changes nothing
  qr-graph snapshot [--dir=src/Resource]                    every impact as an indented tree, to keep and review as a diff
  qr-graph observe <session.json|dir>... [--dir=src/Resource] [--fail-on=<verdict>[,<verdict>...]]  each embedded child the log saw, joined with its declaration; --fail-on is repeatable or comma-separated and exits 3 when a printed line carries a listed verdict (e.g. --fail-on=untagged-material)

Exit codes: 0 ok, 1 error, 2 usage, 3 observe printed a line matching --fail-on.
USAGE;

    private readonly NodeDeclarations $declarations;

    public function __construct(private readonly string|null $autoload = null)
    {
        $this->declarations = new NodeDeclarations();
    }

    /**
     * @param list<string> $argv   without the program name
     * @param resource     $stdout
     * @param resource     $stderr
     */
    public function __invoke(array $argv, $stdout, $stderr): int
    {
        $command = (string) array_shift($argv);
        $parsed = $this->parse($command, $argv);
        if (is_string($parsed)) {
            fwrite($stderr, $parsed . self::USAGE);

            return 2;
        }

        try {
            return $this->run($command, $parsed[0], $parsed[1], $stdout, $stderr);
        } catch (Throwable $e) {
            fwrite($stderr, json_encode(['error' => $e->getMessage(), 'exceptionClass' => $e::class], self::JSON) . "\n");

            return 1;
        }
    }

    /**
     * @param list<string> $argv
     *
     * @return array{Options, list<string>}|string the options and arguments, or the line to print before the usage
     */
    private function parse(string $command, array $argv): array|string
    {
        $options = ['dir' => 'src/Resource', 'method' => null, 'allowUnknown' => false, 'failOn' => [], 'cached' => false, 'json' => false, 'editor' => null];
        $args = [];
        foreach ($argv as $arg) {
            if (str_starts_with($arg, '--dir=')) {
                $options['dir'] = substr($arg, strlen('--dir='));
                continue;
            }

            if (str_starts_with($arg, '--method=')) {
                $options['method'] = substr($arg, strlen('--method='));
                continue;
            }

            if (str_starts_with($arg, '--fail-on=')) {
                foreach (explode(',', substr($arg, strlen('--fail-on='))) as $verdict) {
                    $options['failOn'][] = $verdict;
                }

                continue;
            }

            if ($arg === '--editor' || str_starts_with($arg, '--editor=')) {
                $options['editor'] = substr($arg, strlen('--editor='));
                continue;
            }

            $flag = self::FLAGS[$arg] ?? null;
            if ($flag !== null) {
                $options[$flag] = true;
                continue;
            }

            if (str_starts_with($arg, '--')) {
                return "Unknown option: {$arg}\n";
            }

            $args[] = $arg;
        }

        return $this->invalid($command, $options, $args) ?? [$options, $args];
    }

    /**
     * @param Options      $options
     * @param list<string> $args
     *
     * @return string|null the line to print before the usage; null when the command line is valid
     */
    private function invalid(string $command, array $options, array $args): string|null
    {
        foreach ($options['failOn'] as $verdict) {
            if (! in_array($verdict, Observe::ALL_VERDICTS, true)) {
                return "Unknown --fail-on verdict: {$verdict}\n";
            }
        }

        if ($options['editor'] !== null && ! isset(HtmlWarnings::EDITORS[$options['editor']])) {
            return sprintf("Unknown --editor: %s; accepted: %s\n", $options['editor'], implode(', ', array_keys(HtmlWarnings::EDITORS)));
        }

        if (! is_dir($options['dir'])) {
            return "No such directory: {$options['dir']}\n";
        }

        $isValid = in_array($command, ['dump', 'dot', 'html', 'impact', 'observe', 'snapshot'], true)
            && match ($command) {
                'impact' => count($args) === 1,
                'observe' => $args !== [],
                default => $args === [],
            }
            && ($command === 'impact' || ($options['method'] === null && ! $options['allowUnknown'] && ! $options['json']))
            && ($command === 'observe' || $options['failOn'] === [])
            && ($command === 'dot' || $command === 'html' || ! $options['cached'])
            && ($command === 'html' || $options['editor'] === null);

        return $isValid ? null : '';
    }

    /**
     * @param Options      $options
     * @param list<string> $args
     * @param resource     $stdout
     * @param resource     $stderr
     */
    private function run(string $command, array $options, array $args, $stdout, $stderr): int
    {
        $cwd = (string) getcwd();
        $graph = $this->graph($options['dir'], $cwd, $stderr);
        $skipped = $graph['skipped'];

        if ($command === 'impact') {
            $options['method'] = $this->assertTarget($graph['nodes'], $args[0], $options['method'], $options['allowUnknown']);
        }

        $text = $this->text($command, $options, $args, $graph['nodes'], $graph['warnings']);
        if ($text !== null) {
            fwrite($stdout, $text);

            return 0;
        }

        $lines = match ($command) {
            'dump' => [
                [
                    'meta' => [
                        'version' => 7,
                        'namespaces' => $graph['namespaces'],
                        'dir' => $options['dir'],
                        'counts' => $this->counts($graph['nodes'], $skipped),
                        'tool' => ['name' => 'qr-graph', 'version' => $this->version()],
                        'autoload' => $this->relativeAutoload($this->autoload, $cwd),
                    ],
                ],
                ...$graph['nodes'],
            ],
            'observe' => $this->observe($graph['nodes'], $args, $stderr),
            default => (new Impact($graph['nodes'], $this->declarations))($args[0], $options['method']),
        };
        foreach ($lines as $line) {
            fwrite($stdout, json_encode($line, self::JSON) . "\n");
        }

        return $command === 'observe' && $this->carries($lines, $options['failOn']) ? 3 : 0;
    }

    /**
     * @param Options       $options
     * @param list<string>  $args
     * @param list<Node>    $nodes
     * @param list<Warning> $warnings
     *
     * @return string|null what the command prints as text; null for a command that prints JSONL
     */
    private function text(string $command, array $options, array $args, array $nodes, array $warnings): string|null
    {
        $dot = new DotRenderer($this->declarations);

        return match (true) {
            $command === 'dot' => $options['cached'] ? $dot->cached($nodes) : $dot($nodes),
            $command === 'html' => (new HtmlRenderer($this->declarations))($nodes, $warnings, $options['editor']),
            $command === 'snapshot' => (new SnapshotRenderer($this->declarations))($nodes),
            $command === 'impact' && ! $options['json'] => (new SnapshotRenderer($this->declarations))->impact($nodes, $args[0], $options['method']),
            default => null,
        };
    }

    /**
     * Scans the directory, writing the skipped files and the warnings on stderr
     *
     * @param resource $stderr
     *
     * @return array{namespaces: array<string, string>, nodes: non-empty-list<Node>, skipped: int, warnings: list<Warning>}
     *
     * @throws RuntimeException when no resource class is found.
     */
    private function graph(string $dir, string $cwd, $stderr): array
    {
        $scanner = new ResourceScanner();
        $classes = $scanner->scan($dir);
        $graph = (new GraphBuilder(new UriConverter(), $cwd))->build($classes);
        $skipped = count($scanner->skipped);
        foreach ($scanner->skipped as $file) {
            fwrite($stderr, json_encode(['skipped' => $file['file'], 'reason' => $file['reason']], self::JSON) . "\n");
        }

        if ($graph['nodes'] === []) {
            throw new RuntimeException(sprintf(
                'No resource classes found in %s%s',
                $dir,
                $skipped === 0 ? '' : " ({$skipped} file(s) skipped)",
            ));
        }

        $warnings = [...(new DependsOnWarnings())($classes, $graph['nodes']), ...(new PrivateEmbedWarnings($this->declarations))($graph['nodes'])];
        foreach ($warnings as $warning) {
            fwrite($stderr, json_encode($warning, self::JSON) . "\n");
        }

        return $graph + ['skipped' => $skipped, 'warnings' => $warnings];
    }

    /**
     * @param list<array<string, mixed>> $lines
     * @param list<string>               $verdicts
     */
    private function carries(array $lines, array $verdicts): bool
    {
        foreach ($lines as $line) {
            if (in_array($line['verdict'] ?? null, $verdicts, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<Node>   $nodes
     * @param list<string> $paths
     * @param resource     $stderr
     *
     * @return list<array<string, mixed>>
     */
    private function observe(array $nodes, array $paths, $stderr): array
    {
        $observe = new Observe($nodes, $this->declarations);
        $lines = $observe($paths);
        if (! $observe->sawSkipped) {
            fwrite($stderr, json_encode(['warning' => 'No dependency_skipped in the sessions read. BEAR.QueryRepository before 1.19 does not record it, and then holes and untagged children read as unclassified.'], self::JSON) . "\n");
        }

        foreach ($lines as $line) {
            if ($line['verdict'] === 'untagged-material') {
                fwrite($stderr, json_encode([
                    'warning' => 'untagged-material',
                    'page' => $line['page'],
                    'child' => $line['child'],
                    'message' => 'The page read this child, but the child carries no ETag or Surrogate-Key, so a change to the child never reaches the page; make the child cacheable or render it as a hole.',
                ], self::JSON) . "\n");
            }
        }

        return $lines;
    }

    /**
     * @param list<Node> $nodes
     *
     * @return string|null the write method as the resource spells it; `$method` is matched in any letter case
     *
     * @throws RuntimeException when the target URI or its write method is not in the graph.
     */
    private function assertTarget(array $nodes, string $uri, string|null $method, bool $allowUnknown): string|null
    {
        $converter = new UriConverter();
        $uri = $converter->resolve($uri, $uri)['uri'];
        $key = $converter->key($uri);
        foreach ($nodes as $node) {
            if ($converter->key($node['uri']) !== $key) {
                continue;
            }

            if ($method === null) {
                return null;
            }

            foreach ($node['methods'] ?? [] as $name => $declared) {
                if (strcasecmp($name, $method) === 0 && (($declared['refresh'] ?? []) !== [] || ($declared['purge'] ?? []) !== [])) {
                    return $name;
                }
            }

            throw new RuntimeException("No write method {$method} on {$uri}");
        }

        if ($allowUnknown) {
            return $method;
        }

        throw new RuntimeException("No resource {$uri}");
    }

    /**
     * @param list<Node> $nodes
     *
     * @return array{nodes: int, edges: int, skipped: int}
     */
    private function counts(array $nodes, int $skipped): array
    {
        $edges = 0;
        foreach ($nodes as $node) {
            $edges += count($node['layout']['embed'] ?? []);
            foreach ($node['methods'] ?? [] as $method) {
                $edges += count($method['embed'] ?? []) + count($method['dependsOn'] ?? []) + count($method['refresh'] ?? []) + count($method['purge'] ?? []);
            }
        }

        return ['nodes' => count($nodes), 'edges' => $edges, 'skipped' => $skipped];
    }

    /** The autoloader as the application refers to it: relative to the working directory, never a machine path. */
    private function relativeAutoload(string|null $autoload, string $cwd): string|null
    {
        if ($autoload === null) {
            return null;
        }

        $path = str_replace('\\', '/', $autoload);
        $root = str_replace('\\', '/', $cwd);

        return str_starts_with($path, $root . '/') ? substr($path, strlen($root) + 1) : null;
    }

    /** The installed package version, or "unknown" when the autoloader in use does not list this package */
    private function version(): string
    {
        try {
            return InstalledVersions::getPrettyVersion('bear/query-repository-graph') ?? 'unknown';
        } catch (Throwable) { // @codeCoverageIgnore
            return 'unknown'; // @codeCoverageIgnore
        }
    }
}
