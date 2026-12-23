<?php
use \Couchbase\ClusterOptions;
use \Couchbase\Cluster;

$opts = new ClusterOptions();
$opts->credentials("Administrator", "password");
$cluster = new Cluster("couchbase://localhost", $opts);

$collection = $cluster->bucket("travel-sample")->scope("tenant_agent_00")->collection("users");

printf("Creating hotel_1368 document\n");
$hotel1368 = json_decode(file_get_contents("hotel_1368.json"));
$collection->upsert("hotel_1368", $hotel1368);
printf("Created hotel_1368 document\n");

// #tag::lookupInGet[]
$result = $collection->lookupIn("hotel_1368", [
    new \Couchbase\LookupGetSpec("country")
]);
$country = $result->content(0);
printf("%s\n", $country);
// "United Kingdom"
// #end::lookupInGet[]

// #tag::lookupInExists[]
$result = $collection->lookupIn("hotel_1368", [
    new \Couchbase\LookupExistsSpec("geo.does_not_exist")
]);
printf("Path exists? %s\n", $result->exists(0) ? "true" : "false");
// Path exists? false
// #end::lookupInExists[]

// #tag::lookupInMulti[]
$result = $collection->lookupIn("hotel_1368", [
    new \Couchbase\LookupGetSpec("country"),
    new \Couchbase\LookupExistsSpec("geo.does_not_exist")
]);
printf("%s\n", $result->content(0));
printf("Path exists? %s\n", $result->exists(1) ? "true" : "false");
// United Kingdom
// Path exists? false
// #end::lookupInMulti[]
// #tag::lookupinanyreplica[]
$result = $collection->lookupInAnyReplica("hotel_1368", [
    new \Couchbase\LookupGetSpec("country")
]);
printf("%s\n", $result->content(0));
// United Kingdom
printf("Is replica? %s", $result->isReplica() ? "true" : "false");
// Is replica?: false|true
// #end::lookupinanyreplica[]
// #tag::lookupinallreplicas[]
$results = $collection->lookupInAllReplicas("hotel_1368", [
    new \Couchbase\LookupGetSpec("country")
]);
foreach ($results as $result) {
    printf("%s\n", $result->content(0));
    // United Kingdom
    printf("Is replica? %s\n", $result->isReplica() ? "true" : "false");
    // Is replica? false|true
}
// #end::lookupinallreplicas[]
