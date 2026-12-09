<?php

declare(strict_types=1);

namespace BEAR\QueryRepositoryGraph;

use BEAR\Resource\ResourceObject;
use ReflectionClass;

/**
 * Every warning the declarations show, in the order the commands write them on stderr
 *
 * @internal
 * @psalm-import-type Node from GraphBuilder
 * @psalm-import-type Warning from DependsOnWarnings
 */
final class Warnings
{
    public function __construct(private readonly NodeDeclarationsInterface $declarations)
    {
    }

    /**
     * @param array<class-string<ResourceObject>, ReflectionClass<ResourceObject>> $classes
     * @param list<Node>                                                           $nodes
     *
     * @return list<Warning>
     */
    public function __invoke(array $classes, array $nodes): array
    {
        return [...(new DependsOnWarnings())($classes, $nodes), ...(new PrivateEmbedWarnings($this->declarations))($nodes)];
    }
}
