<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[Cacheable]
class Loop extends ResourceObject
{
    #[Embed(rel: 'a', src: 'app://self/loop-a')]
    public function onGet(): static
    {
        return $this;
    }
}
