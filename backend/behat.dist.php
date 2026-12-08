<?php

declare(strict_types=1);

use App\Tests\Behat\ApiContext;
use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use FriendsOfBehat\SymfonyExtension\ServiceContainer\SymfonyExtension;

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withExtension(new Extension(SymfonyExtension::class, [
                'bootstrap' => 'tests/bootstrap.php',
                'kernel' => ['class' => 'App\Kernel', 'environment' => 'test'],
            ]))
            ->withSuite(
                (new Suite('api'))
                    ->withPaths('%paths.base%/features')
                    ->withContexts(ApiContext::class),
            ),
    );
