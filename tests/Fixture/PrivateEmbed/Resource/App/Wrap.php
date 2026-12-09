<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\App;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Wrap extends ResourceObject
{
    #[Embed(rel: 'secret', src: 'app://self/secret')]
    public function onGet(): static
    {
        return $this;
    }
}
