<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\App;

use BEAR\RepositoryModule\Annotation\NoHttpCache;
use BEAR\Resource\ResourceObject;

#[NoHttpCache]
class User extends ResourceObject
{
    public function onGet(): static
    {
        return $this;
    }
}
