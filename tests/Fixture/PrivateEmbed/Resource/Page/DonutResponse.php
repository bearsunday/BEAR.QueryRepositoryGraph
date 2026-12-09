<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\RepositoryModule\Annotation\CacheableResponse;
use BEAR\RepositoryModule\Annotation\DonutCache;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

#[DonutCache]
#[CacheableResponse]
class DonutResponse extends ResourceObject
{
    #[Embed(rel: 'user', src: 'app://self/user')]
    public function onGet(): static
    {
        return $this;
    }
}
