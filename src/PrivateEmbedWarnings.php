<?php

declare(strict_types=1);

namespace BEAR\QueryRepositoryGraph;

use function array_map;
use function array_shift;
use function implode;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strtolower;

/**
 * Stored resources that embed, directly or through what they embed, a resource declaring `private` or `no-store`
 *
 * #[Cacheable] and #[CacheableResponse] on the class store what the resource's onGet() embeds with its response, as
 * bear/query-repository's CacheableClassMatcher reads them; #[DonutCache], and #[CacheableResponse] on onGet(), render
 * what they embed on every request, so they are not warned.
 *
 * @psalm-import-type Node from GraphBuilder
 * @psalm-import-type EmbedTarget from GraphBuilder
 * @psalm-import-type Warning from DependsOnWarnings
 */
final class PrivateEmbedWarnings
{
    public const WARNING = 'stored-private-embed';

    private readonly UriConverter $converter;

    /** @var array<string, Node> by UriConverter::key() */
    private array $byKey = [];

    public function __construct(private readonly NodeDeclarationsInterface $declarations)
    {
        $this->converter = new UriConverter();
    }

    /**
     * @param list<Node> $nodes
     *
     * @return list<Warning>
     */
    public function __invoke(array $nodes): array
    {
        $this->byKey = [];
        foreach ($nodes as $node) {
            $this->byKey[$this->converter->key($node['uri'])] = $node;
        }

        $warnings = [];
        foreach ($nodes as $node) {
            if (! isset($node['cacheable']) && ! isset($node['cacheableResponse'])) {
                continue;
            }

            foreach ($this->privateEmbeds($node) as [$child, $source, $through]) {
                $warnings[] = [
                    'warning' => self::WARNING,
                    'resource' => $node['uri'],
                    'source' => $source,
                    'child' => $child['uri'],
                    'message' => sprintf(
                        "It is stored with what it embeds, and %s declares %s%s: one visitor's response would be served to the next. Embed it from a #[DonutCache] page, which renders what it embeds on every request, or do not store this resource.",
                        $child['uri'],
                        $child['httpCache'] ?? '',
                        $through === [] ? '' : ' (embedded through ' . implode(', ', $through) . ')',
                    ),
                ];
            }
        }

        return $warnings;
    }

    /**
     * Each private resource the stored one reaches through its embeds, nearest first; what a private resource embeds is part of it
     *
     * @param Node $node
     *
     * @return list<array{Node, string, list<string>}> the private resource, the file:line of the stored resource's own #[Embed] or layout the path starts at, and the URIs in between
     */
    private function privateEmbeds(array $node): array
    {
        $visited = [$this->converter->key($node['uri']) => true];
        $queue = array_map(static fn (array $embed): array => [$embed[0]['uri'], $embed[1], []], $this->embeds($node));
        $found = [];
        while ($queue !== []) {
            [$uri, $source, $through] = array_shift($queue);
            $key = $this->converter->key($uri);
            $child = $this->byKey[$key] ?? null;
            if ($child === null || isset($visited[$key])) {
                continue;
            }

            $visited[$key] = true;
            if ($this->forbidsSharing($child['httpCache'] ?? '')) {
                $found[] = [$child, $source, $through];

                continue;
            }

            foreach ($this->embeds($child) as [$embed]) {
                $queue[] = [$embed['uri'], $source, [...$through, $child['uri']]];
            }
        }

        return $found;
    }

    /**
     * What a GET renders: the layout's parts and the onGet() embeds; what a write method embeds is not in the stored response
     *
     * @param Node $node
     *
     * @return list<array{EmbedTarget, string}> each embed and the file:line of the method or layout declaring it
     */
    private function embeds(array $node): array
    {
        $embeds = [];
        foreach ($this->declarations->layoutEmbeds($node) as $embed) {
            $embeds[] = [$embed, $node['layout']['source'] ?? $node['source']];
        }

        foreach ($node['methods'] ?? [] as $name => $method) {
            if (! str_starts_with($name, 'onGet')) {
                continue;
            }

            foreach ($method['embed'] ?? [] as $embed) {
                $embeds[] = [$embed, $method['source']];
            }
        }

        return $embeds;
    }

    /** As bear/query-repository reads a Cache-Control value: either directive keeps a shared cache from storing it */
    private function forbidsSharing(string $cacheControl): bool
    {
        $lower = strtolower($cacheControl);

        return str_contains($lower, 'private') || str_contains($lower, 'no-store');
    }
}
