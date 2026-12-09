<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\App;

use BEAR\RepositoryModule\Annotation\HttpCache;
use BEAR\Resource\ResourceObject;

#[HttpCache(isPrivate: true, maxAge: 60)]
class Secret extends ResourceObject
{
    public function onGet(): static
    {
        return $this;
    }
}
