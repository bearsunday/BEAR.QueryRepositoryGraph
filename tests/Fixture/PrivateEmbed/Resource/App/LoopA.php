<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\App;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class LoopA extends ResourceObject
{
    #[Embed(rel: 'loop-b', src: 'app://self/loop-b')]
    public function onGet(): static
    {
        return $this;
    }
}
