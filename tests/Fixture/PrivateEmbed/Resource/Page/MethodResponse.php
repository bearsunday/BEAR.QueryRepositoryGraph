<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\RepositoryModule\Annotation\CacheableResponse;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class MethodResponse extends ResourceObject
{
    #[CacheableResponse]
    #[Embed(rel: 'user', src: 'app://self/user')]
    public function onGet(): static
    {
        return $this;
    }
}
