<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[Cacheable]
class PostOnly extends ResourceObject
{
    public function onGet(): static
    {
        return $this;
    }

    #[Embed(rel: 'user', src: 'app://self/user')]
    public function onPost(): static
    {
        return $this;
    }
}
