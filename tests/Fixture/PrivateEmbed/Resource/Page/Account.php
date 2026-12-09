<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Attribute\AccountPage;
use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\ResourceObject;

#[Cacheable]
#[AccountPage]
class Account extends ResourceObject
{
    public function onGet(): static
    {
        return $this;
    }
}
