<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\App;

use BEAR\RepositoryModule\Annotation\HttpCache;
use BEAR\Resource\ResourceObject;

#[HttpCache(maxAge: 60)]
class Shared extends ResourceObject
{
    public function onGet(): static
    {
        return $this;
    }
}
