<?php

require_once '../../../vendor/autoload.php';

use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use Couchbase\Management\CreateQueryPrimaryIndexOptions;
use Couchbase\Management\CreateQueryIndexOptions;

function main()
{
    // tag::creating-index-mgr[]
    $options = new ClusterOptions();
    $options->credentials("Administrator", "password");
    $cluster = new Cluster("couchbase://localhost", $options);

    $collection = $cluster->bucket("travel-sample")->scope("tenant_agent_01")->collection("users");
    $queryIndexMgr = $collection->queryIndexes();
    // end::creating-index-mgr[]

    primaryIndex($queryIndexMgr);
    secondaryIndex($queryIndexMgr);
    deferAndWatchIndex($queryIndexMgr);
    dropPrimaryIndex($queryIndexMgr);
}

function primaryIndex($queryIndexMgr)
{
    print "Example - [primary]\n";
    // tag::primary[]
    $options = new CreateQueryPrimaryIndexOptions();
    // Set this if you wish to use a custom name
    // $options->indexName("custom_name");
    $options->ignoreIfExists(true);

    $queryIndexMgr->createPrimaryIndex($options);
    // end::primary[]
}

function secondaryIndex($queryIndexMgr)
{
    print "\nExample - [secondary]\n";
    try {
        // tag::secondary[]
        $queryIndexMgr->createIndex("tenant_agent_01_users_email", ["preferred_email"]);
        // end::secondary[]
    } catch (Couchbase\Exception\IndexExistsException) {
        print "Index already exists\n";
    }
}

function deferAndWatchIndex($queryIndexMgr)
{
    print "\nExample - [defer-indexes]\n";
    try {
        // tag::defer-indexes[]
        // Create a deferred index
        $createOpts = new CreateQueryIndexOptions();
        $createOpts->deferred(true);

        $queryIndexMgr->createIndex("tenant_agent_01_users_phone", ["preferred_phone"], $createOpts);

        // Build any deferred indexes within `travel-sample`.tenant_agent_01.users
        $queryIndexMgr->buildDeferredIndexes();

        // Wait for indexes to come online
        $queryIndexMgr->watchIndexes(["tenant_agent_01_users_phone"], 30000);
        // end::defer-indexes[]
    } catch (Couchbase\Exception\IndexExistsException) {
        print "Index already exists\n";
    }
}

function dropPrimaryIndex($queryIndexMgr)
{
    print "\nExample - [drop-primary-or-secondary-index]\n";
    // tag::drop-primary-or-secondary-index[]
    // Drop a primary index
    $queryIndexMgr->dropPrimaryIndex();

    // Drop a secondary index
    $queryIndexMgr->dropIndex("tenant_agent_01_users_email");
    // end::drop-primary-or-secondary-index[]
}

main();
