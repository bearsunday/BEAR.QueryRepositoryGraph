<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Plain extends ResourceObject
{
    #[Embed(rel: 'user', src: 'app://self/user')]
    public function onGet(): static
    {
        return $this;
    }
}
