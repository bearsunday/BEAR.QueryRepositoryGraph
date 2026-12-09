<?php

namespace BEAR\QueryRepositoryGraph\Fixture\PrivateEmbed\Attribute;

use Attribute;
use BEAR\Resource\Annotation\AbstractResourceLayout;

#[Attribute(Attribute::TARGET_CLASS)]
final class AccountPage extends AbstractResourceLayout
{
    /** @var array<string, string> */
    public const EMBED = ['account' => 'app://self/user'];
}
