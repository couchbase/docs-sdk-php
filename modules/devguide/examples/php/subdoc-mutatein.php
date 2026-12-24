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

// #tag::mutateInUpsert[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateUpsertSpec("fax", "311-555-0151")
]);
// #end::mutateInUpsert[]

// #tag::xattrWrite[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateUpsertSpec("audit.reviewed_by", "jsmith", isXattr: true, createPath: true)
]);
// #end::xattrWrite[]

// #tag::xattrRead[]
$result = $collection->lookupIn("hotel_1368", [
    new \Couchbase\LookupGetSpec("audit.reviewed_by", isXattr: true)
]);
printf("Reviewed by: %s\n", $result->content(0));
// Reviewed by: jsmith
// #end::xattrRead[]

// #tag::mutateInInsert[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateInsertSpec("email", "hotel1368@example.com")
]);
// SubdocPathExistsError
// #end::mutateInInsert[]

// #tag::mutateInMulti[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateRemoveSpec("fax"),
    new \Couchbase\MutateReplaceSpec("email", "hotel1368@example.com")
]);
// #end::mutateInMulti[]

// #tag::mutateInCreatePath[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateUpsertSpec("level_0.level_1.foo.bar.phone",
                                    ["num" => "311-555-0101", "ext" => 16],
                                    false, true)
]);
// #end::mutateInCreatePath[]

// #tag::mutateInCas[]
$doc = $collection->get("hotel_1368");
$options = new \Couchbase\MutateInOptions();
$options->cas($doc->cas());

$res = $collection->mutatein("hotel_1368", [
    new \Couchbase\MutateArrayAppendSpec("public_likes", ["Ann Smith"])
], $options);
// #end::mutateInCas[]