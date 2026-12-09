<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Resource\App;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class LoopB extends ResourceObject
{
    #[Embed(rel: 'loop-a', src: 'app://self/loop-a')]
    #[Embed(rel: 'secret', src: 'app://self/secret')]
    public function onGet(): static
    {
        return $this;
    }
}
