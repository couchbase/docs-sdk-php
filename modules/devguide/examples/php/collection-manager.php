<?php

require_once '../../../vendor/autoload.php';

use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use Couchbase\Exception\CollectionExistsException;
use Couchbase\Exception\ScopeExistsException;
use Couchbase\Management\Role;
use Couchbase\Management\User;

function main() {
    $connectionString = "couchbase://localhost";
    $options = new ClusterOptions();
    $options->credentials("Administrator", "password");
    $cluster = new Cluster($connectionString, $options);

    print "scopeAdmin\n";
    // tag::scopeAdmin[]
    $users = $cluster->users();

    $user = new User();
    $user->setUsername("scopeAdmin");
    $user->setDisplayName("Manage Scopes [travel-sample]");
    $user->setPassword("password");
    $user->setRoles([
        (new Role())->setName("scope_admin")->setBucket("travel-sample"),
        (new Role())->setName("data_reader")->setBucket("travel-sample")
    ]);

    $users->upsertUser($user);
    // end::scopeAdmin[]

    // Give the new user a moment to become available.
    sleep(2);

    print "create-collection-manager\n";
    // tag::create-collection-manager[]
    $options = new ClusterOptions();
    $options->credentials("scopeAdmin", "password");
    $cluster = new Cluster("couchbase://localhost", $options);
    $bucket = $cluster->bucket("travel-sample");

    $collections = $bucket->collections();
    // end::create-collection-manager[]

    print "create-scope\n";
    // tag::create-scope[]
    try {
        $collections->createScope("example-scope");
    } catch (ScopeExistsException $e) {
        print "The scope already exists\n";
    }
    // end::create-scope[]

    print "create-collection\n";
    // tag::create-collection[]
    try {
        $collections->createCollection("example-scope", "example-collection");
    } catch (CollectionExistsException $e) {
        print "The collection already exists\n";
    }
    // end::create-collection[]

    print "listing-scope-collection\n";
    // tag::listing-scope-collection[]
    $scopes = $collections->getAllScopes();
    foreach ($scopes as $scope) {
        print "Scope {$scope->name()}\n";

        foreach ($scope->collections() as $collection) {
            print " - {$collection->name()}\n";
        }
    }
    // end::listing-scope-collection[]

    print "drop-collection\n";
    // tag::drop-collection[]
    $collections->dropCollection("example-scope", "example-collection");
    // end::drop-collection[]

    print "drop-scope\n";
    // tag::drop-scope[]
    $collections->dropScope("example-scope");
    // end::drop-scope[]
}

main();
