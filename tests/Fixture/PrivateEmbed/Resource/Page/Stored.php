<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[Cacheable]
class Stored extends ResourceObject
{
    #[Embed(rel: 'user', src: 'app://self/user')]
    #[Embed(rel: 'wrap', src: 'app://self/wrap')]
    #[Embed(rel: 'shared', src: 'app://self/shared')]
    public function onGet(): static
    {
        return $this;
    }
}
