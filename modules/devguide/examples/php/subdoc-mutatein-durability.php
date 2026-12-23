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

// #tag::mutateInDurableWrites[]
$options = new \Couchbase\MutateInOptions();
$options->durabilityLevel(\Couchbase\DurabilityLevel::MAJORITY);
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateUpsertSpec("name", "Enterkine House")
], $options);
// #end::mutateInDurableWrites[]
